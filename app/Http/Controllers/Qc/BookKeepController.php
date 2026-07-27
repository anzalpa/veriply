<?php

declare(strict_types=1);

namespace App\Http\Controllers\Qc;

use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use App\Models\Company;
use App\Models\License;
use App\Models\Species;
use App\Models\Supplier;
use App\Models\Dimension;
use App\Enums\SpeciesType;
use App\Enums\SupplierType;
use App\Models\BendingClass;
use Illuminate\Http\Request;
use App\Models\DimensionTolerance;
use Illuminate\Support\Facades\DB;
use App\Concerns\ManagesConsignees;
use Illuminate\Http\RedirectResponse;
use App\Actions\Invoices\StoreInvoice;
use Illuminate\Support\Facades\Storage;
use App\Actions\Reports\StoreCoreVeneerReport;
use App\Actions\Reports\StoreDimensionReports;
use App\Actions\Reports\StoreFaceVeneerReport;
use App\Actions\Reports\StoreProductionReport;
use App\Http\Requests\Qc\StoreBookKeepRequest;
use App\Actions\Reports\StoreStaticBendingReport;

final class BookKeepController
{
    use ManagesConsignees;

    /**
     * Show the book keep page where the quality controller uploads or
     * manually enters an invoice and records the test reports tied to it.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $company = $user?->company;
        $license = $user?->assignedLicenses()->first();

        return Inertia::render('qc/book-keep/Index', [
            'nextInvoiceNumber' => $license?->nextInvoiceNumber(),
            'workingDays' => $company === null ? [] : $company->working_days,
            'coreVeneerSpecies' => $company === null ? [] : $this->speciesOptions($company, SpeciesType::CoreVeneer),
            'faceVeneerSpecies' => $company === null ? [] : $this->speciesOptions($company, SpeciesType::FaceVeneer),
            'faceVeneerSuppliers' => $company === null ? [] : $company->suppliers()
                ->where('type', SupplierType::FaceVeneer)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Supplier $supplier): array => [
                    'id' => $supplier->id,
                    'name' => $supplier->name,
                ])
                ->all(),
            'consignees' => $company === null ? [] : $this->consigneeOptions($company),
            // The details of the production report that are settled by the
            // license rather than entered, so the step can show what will
            // be recorded.
            'production' => $this->productionDefaults($license),
            // The class the license is held at, which the static bending
            // step records its report at unless it is changed there.
            'licenseBendingClassId' => $license?->bending_class_id,
            // The pass values of IS 303 Table 4, so the static bending step
            // can generate figures that clear the class it records.
            'bendingClasses' => BendingClass::query()
                ->orderBy('moe_min_average')
                ->get()
                ->map(fn (BendingClass $class): array => [
                    'id' => $class->id,
                    'name' => $class->name,
                    'moe_min_average' => (float) $class->moe_min_average,
                    'moe_min_individual' => (float) $class->moe_min_individual,
                    'mor_min_average' => (float) $class->mor_min_average,
                    'mor_min_individual' => (float) $class->mor_min_individual,
                ])
                ->all(),
            'dimensions' => Dimension::query()
                ->orderBy('length_mm')
                ->orderBy('width_mm')
                ->orderBy('thickness_mm')
                ->get()
                ->map(fn (Dimension $dimension): array => [
                    'id' => $dimension->id,
                    'label' => $dimension->label,
                    'length_mm' => $dimension->length_mm,
                    'width_mm' => $dimension->width_mm,
                    'thickness_mm' => $dimension->thickness_mm,
                ])
                ->all(),
            // The tolerances of IS 303 Table 3, so the dimension step can
            // work out the pass range of every size it measures.
            'dimensionTolerances' => $this->dimensionTolerances($license),
            ...$this->locationOptions(),
        ]);
    }

    /**
     * Save a whole book keep entry, confirmed on the preview step: the
     * invoice and every test report tied to it are written together, so
     * a rejected step leaves nothing behind.
     */
    public function store(
        StoreBookKeepRequest $request,
        StoreInvoice $storeInvoice,
        StoreCoreVeneerReport $storeCoreVeneerReport,
        StoreFaceVeneerReport $storeFaceVeneerReport,
        StoreDimensionReports $storeDimensionReports,
        StoreStaticBendingReport $storeStaticBendingReport,
        StoreProductionReport $storeProductionReport,
    ): RedirectResponse {
        $license = $request->user()?->assignedLicenses()->first();

        abort_if($license === null, 403);

        // Resolved before the transaction: it moves the uploaded PDF, and
        // reports a rejected upload as a validation error.
        $path = $this->storeUpload($request);

        DB::transaction(function () use (
            $request,
            $license,
            $path,
            $storeInvoice,
            $storeCoreVeneerReport,
            $storeFaceVeneerReport,
            $storeDimensionReports,
            $storeStaticBendingReport,
            $storeProductionReport,
        ): void {
            $invoice = $storeInvoice->handle($license, $request->invoicePayload(), $path);

            $storeCoreVeneerReport->handle($request->coreVeneerPayload($invoice->id));
            $storeFaceVeneerReport->handle($request->faceVeneerPayload($invoice->id));
            $storeDimensionReports->handle($request->dimensionPayload($invoice->id));
            $storeStaticBendingReport->handle(
                $request->staticBendingPayload($license->id, $invoice->id),
            );
            $storeProductionReport->handle($license, $invoice, $request->productionPayload());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Book keep entry saved.')]);

        return to_route('qc.book-keep.index');
    }

    /**
     * The dimension tolerances of the license's standard, flattened for the
     * dimension step. Empty when the license has no standard, or when the
     * standard has no tolerance table recorded yet.
     *
     * @return list<array{attribute: string, lower: float|null, upper: float, unit: string, min_thickness_mm: float, max_thickness_mm: float|null}>
     */
    private function dimensionTolerances(?License $license): array
    {
        if ($license?->standard_id === null) {
            return [];
        }

        return array_values(DimensionTolerance::query()
            ->where('standard_id', $license->standard_id)
            // Seeded in the order the standard prints them, so the payload
            // reads the same way as the tolerance table.
            ->orderBy('id')
            ->get()
            ->map(fn (DimensionTolerance $tolerance): array => [
                'attribute' => $tolerance->attribute->value,
                'lower' => $tolerance->lower_tolerance,
                'upper' => $tolerance->upper_tolerance,
                'unit' => $tolerance->unit->value,
                'min_thickness_mm' => $tolerance->min_thickness_mm,
                'max_thickness_mm' => $tolerance->max_thickness_mm,
            ])
            ->all());
    }

    /**
     * Move the PDF the details were read from out of the pending
     * directory and return where it now lives, or null when the invoice
     * was entered by hand.
     */
    private function storeUpload(StoreBookKeepRequest $request): ?string
    {
        $pending = $request->pendingUploadPath();

        if ($pending === null) {
            return null;
        }

        $path = 'invoices/'.basename($pending);

        throw_unless(Storage::move($pending, $path), new RuntimeException('The invoice PDF could not be stored.'));

        return $path;
    }

    /**
     * The production report details that come from the license: the
     * control unit the next report will take, and the fixed values it is
     * recorded with.
     *
     * @return array{control_unit: string|null, adhesive_constituent: string, core_species: string, construction: string|null, type_grade: string, formaldehyde_content: string, bending_class_id: int|null, moisture_min: float, moisture_max: float}
     */
    private function productionDefaults(?License $license): array
    {
        return [
            'control_unit' => $license?->nextControlUnit(),
            'adhesive_constituent' => StoreProductionReport::ADHESIVE_CONSTITUENT,
            'core_species' => StoreProductionReport::CORE_SPECIES,
            'construction' => $license instanceof License ? StoreProductionReport::constructionFor($license) : null,
            'type_grade' => StoreProductionReport::TYPE_GRADE,
            'formaldehyde_content' => StoreProductionReport::FORMALDEHYDE_CONTENT,
            'bending_class_id' => $license?->bending_class_id,
            'moisture_min' => StoreProductionReport::MOISTURE_MIN,
            'moisture_max' => StoreProductionReport::MOISTURE_MAX,
        ];
    }

    /**
     * The company's species of the given type as id/name rows in usage
     * order, for the report species pickers.
     *
     * @return list<array{id: int, name: string}>
     */
    private function speciesOptions(Company $company, SpeciesType $type): array
    {
        return array_values(
            $company->species()->where('type', $type)->get(['id', 'name'])
                ->map(fn (Species $species): array => [
                    'id' => $species->id,
                    'name' => $species->name,
                ])
                ->all(),
        );
    }
}
