<?php

declare(strict_types=1);

namespace App\Http\Controllers\Qc;

use App\Concerns\ManagesConsignees;
use App\Enums\SpeciesType;
use App\Enums\SupplierType;
use App\Models\Company;
use App\Models\Consignee;
use App\Models\Dimension;
use App\Models\Species;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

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
            ...$this->locationOptions(),
        ]);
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

    /**
     * The consignees selectable on the manual invoice form: the ones of
     * the company and of its organisation, sorted by name.
     *
     * @return list<array{id: int, name: string}>
     */
    private function consigneeOptions(Company $company): array
    {
        $organisation = $company->organisation()->firstOrFail();

        return array_values(
            $company->consignees()->get(['id', 'name'])
                ->concat($organisation->consignees()->get(['id', 'name']))
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                ->map(fn (Consignee $consignee): array => [
                    'id' => $consignee->id,
                    'name' => $consignee->name,
                ])
                ->all(),
        );
    }
}
