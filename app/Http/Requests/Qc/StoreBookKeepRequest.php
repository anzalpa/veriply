<?php

declare(strict_types=1);

namespace App\Http\Requests\Qc;

use App\Models\Species;
use App\Models\Supplier;
use App\Models\Consignee;
use App\Models\Dimension;
use App\Enums\SpeciesType;
use App\Enums\SupplierType;
use App\Models\BendingClass;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Http\FormRequest;
use App\Http\Controllers\Qc\InvoiceController;
use Illuminate\Validation\ValidationException;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The whole book keep entry, confirmed on the preview step: the invoice
 * and every test report tied to it, saved together in one request.
 */
final class StoreBookKeepRequest extends FormRequest
{
    /**
     * Only quality controllers attached to a company may record reports.
     */
    public function authorize(): bool
    {
        return $this->user()?->company !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $company = $this->user()?->company;
        $companyId = $company?->id;

        // The measured strengths, in N/mm².
        $bendingValue = ['required', 'numeric', 'min:0', 'max:999999'];

        return [
            // Present only when the details came from an uploaded PDF.
            // It names a file waiting in the pending directory, so it is
            // held to a bare random name and can never point elsewhere.
            'invoice.upload' => ['nullable', 'string', 'regex:/^[A-Za-z0-9]+\.pdf$/'],
            'invoice.consignee_id' => ['required', 'integer', Rule::exists(Consignee::class, 'id')],
            'invoice.date' => ['required', 'date'],
            'invoice.invoice_no' => ['required', 'string', 'max:255'],
            'invoice.tax' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'invoice.items' => ['required', 'array', 'min:1'],
            'invoice.items.*.dimension_id' => ['required', 'integer', Rule::exists(Dimension::class, 'id')],
            'invoice.items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'invoice.items.*.square_meter' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'invoice.items.*.rate' => ['required', 'numeric', 'min:0', 'max:9999999'],

            'core_veneer.species_id' => [
                'nullable',
                'integer',
                Rule::exists(Species::class, 'id')
                    ->where('company_id', $companyId)
                    ->where('type', SpeciesType::CoreVeneer->value),
            ],
            'core_veneer.date' => ['required', 'date'],
            'core_veneer.thickness' => ['required', 'numeric', 'min:0', 'max:100'],
            'core_veneer.thickness_observed' => ['required', 'numeric', 'min:0', 'max:100'],
            'core_veneer.moisture_content' => ['required', 'numeric', 'min:0', 'max:100'],

            'face_veneer.supplier_id' => [
                'nullable',
                'integer',
                Rule::exists(Supplier::class, 'id')
                    ->where('owner_type', $company?->getMorphClass())
                    ->where('owner_id', $companyId)
                    ->where('type', SupplierType::FaceVeneer->value),
            ],
            'face_veneer.species_id' => [
                'nullable',
                'integer',
                Rule::exists(Species::class, 'id')
                    ->where('company_id', $companyId)
                    ->where('type', SpeciesType::FaceVeneer->value),
            ],
            'face_veneer.date' => ['required', 'date'],
            'face_veneer.thickness' => ['required', 'numeric', 'min:0', 'max:100'],
            'face_veneer.thickness_observed' => ['required', 'numeric', 'min:0', 'max:100'],
            'face_veneer.moisture_content' => ['required', 'numeric', 'min:0', 'max:100'],

            // Only the tested values are entered: the control unit, the
            // counts inspected and the license's own details are derived
            // when the report is written.
            'production.species_id' => [
                'nullable',
                'integer',
                Rule::exists(Species::class, 'id')
                    ->where('company_id', $companyId)
                    ->where('type', SpeciesType::FaceVeneer->value),
            ],
            'production.bending_class_id' => ['nullable', 'integer', Rule::exists(BendingClass::class, 'id')],
            'production.date' => ['required', 'date'],
            'production.moisture_content' => ['required', 'numeric', 'min:0', 'max:100'],

            'static_bending.dimension_id' => ['required', 'integer', Rule::exists(Dimension::class, 'id')],
            // Taken from the license, changeable on the step itself, and
            // recorded as given rather than read off the values below.
            'static_bending.bending_class_id' => ['required', 'integer', Rule::exists(BendingClass::class, 'id')],
            'static_bending.moe_along_average' => $bendingValue,
            'static_bending.moe_along_minimum' => $bendingValue,
            'static_bending.moe_across_average' => $bendingValue,
            'static_bending.moe_across_minimum' => $bendingValue,
            'static_bending.mor_along_average' => $bendingValue,
            'static_bending.mor_along_minimum' => $bendingValue,
            'static_bending.mor_across_average' => $bendingValue,
            'static_bending.mor_across_minimum' => $bendingValue,

            'dimension_rows' => ['required', 'array', 'min:1'],
            'dimension_rows.*.dimension_id' => ['required', 'integer', Rule::exists(Dimension::class, 'id')],
            'dimension_rows.*.date' => ['required', 'date'],
            'dimension_rows.*.length_observed' => ['required', 'numeric', 'min:0', 'max:100000'],
            'dimension_rows.*.width_observed' => ['required', 'numeric', 'min:0', 'max:100000'],
            'dimension_rows.*.thickness_observed_min' => ['required', 'numeric', 'min:0', 'max:1000'],
            // The range has to read low to high, the way it is printed.
            'dimension_rows.*.thickness_observed_max' => ['required', 'numeric', 'min:0', 'max:1000', 'gte:dimension_rows.*.thickness_observed_min'],
            'dimension_rows.*.edge_straightness_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'dimension_rows.*.squareness_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'dimension_rows.*.workmanship' => ['required', 'string', 'max:255'],
            'dimension_rows.*.remark' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * The validated invoice with its numeric fields cast for storage.
     *
     * @return array{consignee_id: int, date: string, invoice_no: string, tax: string, items: list<array{dimension_id: int, quantity: int, square_meter: string, rate: string}>}
     */
    public function invoicePayload(): array
    {
        /** @var array{consignee_id: int|string, date: string, invoice_no: string, tax: float|int|string, items: list<array{dimension_id: int|string, quantity: int|string, square_meter: float|int|string, rate: float|int|string}>} $data */
        $data = $this->validated('invoice');

        return [
            'consignee_id' => (int) $data['consignee_id'],
            'date' => $data['date'],
            'invoice_no' => $data['invoice_no'],
            'tax' => number_format((float) $data['tax'], 2, '.', ''),
            'items' => array_map(fn (array $item): array => [
                'dimension_id' => (int) $item['dimension_id'],
                'quantity' => (int) $item['quantity'],
                'square_meter' => number_format((float) $item['square_meter'], 4, '.', ''),
                'rate' => number_format((float) $item['rate'], 2, '.', ''),
            ], $data['items']),
        ];
    }

    /**
     * The validated core veneer report for the given saved invoice.
     *
     * @return array{invoice_id: int, species_id: int|null, date: string, thickness: float, thickness_observed: float, moisture_content: float}
     */
    public function coreVeneerPayload(int $invoiceId): array
    {
        /** @var array{species_id: int|string|null, date: string, thickness: float|int|string, thickness_observed: float|int|string, moisture_content: float|int|string} $data */
        $data = $this->validated('core_veneer');

        return [
            'invoice_id' => $invoiceId,
            'species_id' => isset($data['species_id']) ? (int) $data['species_id'] : null,
            'date' => $data['date'],
            'thickness' => (float) $data['thickness'],
            'thickness_observed' => (float) $data['thickness_observed'],
            'moisture_content' => (float) $data['moisture_content'],
        ];
    }

    /**
     * The validated face veneer report for the given saved invoice.
     *
     * @return array{invoice_id: int, supplier_id: int|null, species_id: int|null, date: string, thickness: float, thickness_observed: float, moisture_content: float}
     */
    public function faceVeneerPayload(int $invoiceId): array
    {
        /** @var array{supplier_id: int|string|null, species_id: int|string|null, date: string, thickness: float|int|string, thickness_observed: float|int|string, moisture_content: float|int|string} $data */
        $data = $this->validated('face_veneer');

        return [
            'invoice_id' => $invoiceId,
            'supplier_id' => isset($data['supplier_id']) ? (int) $data['supplier_id'] : null,
            'species_id' => isset($data['species_id']) ? (int) $data['species_id'] : null,
            'date' => $data['date'],
            'thickness' => (float) $data['thickness'],
            'thickness_observed' => (float) $data['thickness_observed'],
            'moisture_content' => (float) $data['moisture_content'],
        ];
    }

    /**
     * The validated production report values.
     *
     * @return array{species_id: int|null, bending_class_id: int|null, date: string, moisture_content: float}
     */
    public function productionPayload(): array
    {
        /** @var array{species_id: int|string|null, bending_class_id: int|string|null, date: string, moisture_content: float|int|string} $data */
        $data = $this->validated('production');

        return [
            'species_id' => isset($data['species_id']) ? (int) $data['species_id'] : null,
            'bending_class_id' => isset($data['bending_class_id']) ? (int) $data['bending_class_id'] : null,
            'date' => $data['date'],
            'moisture_content' => (float) $data['moisture_content'],
        ];
    }

    /**
     * The validated static bending report for the given saved invoice.
     *
     * @return array{license_id: int, invoice_id: int, dimension_id: int, bending_class_id: int, moe_along_average: float, moe_along_minimum: float, moe_across_average: float, moe_across_minimum: float, mor_along_average: float, mor_along_minimum: float, mor_across_average: float, mor_across_minimum: float}
     */
    public function staticBendingPayload(int $licenseId, int $invoiceId): array
    {
        /** @var array{dimension_id: int|string, bending_class_id: int|string, moe_along_average: float|int|string, moe_along_minimum: float|int|string, moe_across_average: float|int|string, moe_across_minimum: float|int|string, mor_along_average: float|int|string, mor_along_minimum: float|int|string, mor_across_average: float|int|string, mor_across_minimum: float|int|string} $data */
        $data = $this->validated('static_bending');

        return [
            'license_id' => $licenseId,
            'invoice_id' => $invoiceId,
            'dimension_id' => (int) $data['dimension_id'],
            'bending_class_id' => (int) $data['bending_class_id'],
            'moe_along_average' => (float) $data['moe_along_average'],
            'moe_along_minimum' => (float) $data['moe_along_minimum'],
            'moe_across_average' => (float) $data['moe_across_average'],
            'moe_across_minimum' => (float) $data['moe_across_minimum'],
            'mor_along_average' => (float) $data['mor_along_average'],
            'mor_along_minimum' => (float) $data['mor_along_minimum'],
            'mor_across_average' => (float) $data['mor_across_average'],
            'mor_across_minimum' => (float) $data['mor_across_minimum'],
        ];
    }

    /**
     * The validated dimension rows for the given saved invoice.
     *
     * @return array{
     *     invoice_id: int,
     *     rows: list<array{dimension_id: int, date: string, length_observed: float, width_observed: float, thickness_observed_min: float, thickness_observed_max: float, edge_straightness_percent: float, squareness_percent: float, workmanship: string, remark: string}>,
     * }
     */
    public function dimensionPayload(int $invoiceId): array
    {
        /** @var list<array{dimension_id: int|string, date: string, length_observed: float|int|string, width_observed: float|int|string, thickness_observed_min: float|int|string, thickness_observed_max: float|int|string, edge_straightness_percent: float|int|string, squareness_percent: float|int|string, workmanship: string, remark: string}> $rows */
        $rows = $this->validated('dimension_rows');

        return [
            'invoice_id' => $invoiceId,
            'rows' => array_map(fn (array $row): array => [
                'dimension_id' => (int) $row['dimension_id'],
                'date' => $row['date'],
                'length_observed' => (float) $row['length_observed'],
                'width_observed' => (float) $row['width_observed'],
                'thickness_observed_min' => (float) $row['thickness_observed_min'],
                'thickness_observed_max' => (float) $row['thickness_observed_max'],
                'edge_straightness_percent' => (float) $row['edge_straightness_percent'],
                'squareness_percent' => (float) $row['squareness_percent'],
                'workmanship' => $row['workmanship'],
                'remark' => $row['remark'],
            ], $rows),
        ];
    }

    /**
     * Where the PDF the details were read from is waiting, or null when
     * the invoice was typed in by hand.
     *
     * @throws ValidationException
     */
    public function pendingUploadPath(): ?string
    {
        $upload = $this->validated('invoice.upload');

        if (! is_string($upload)) {
            return null;
        }

        $path = InvoiceController::PENDING_DIRECTORY.'/'.$upload;

        if (! Storage::exists($path)) {
            throw ValidationException::withMessages([
                'invoice.upload' => __('The uploaded invoice is no longer available. Upload it again.'),
            ]);
        }

        return $path;
    }

    /**
     * Get custom attribute names for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'invoice.consignee_id' => 'consignee',
            'invoice.date' => 'invoice date',
            'invoice.invoice_no' => 'invoice number',
            'invoice.tax' => 'tax',
            'invoice.items' => 'line items',
            'invoice.items.*.dimension_id' => 'dimension',
            'invoice.items.*.quantity' => 'quantity',
            'invoice.items.*.square_meter' => 'square meter',
            'invoice.items.*.rate' => 'rate',
            'core_veneer.species_id' => 'core veneer species',
            'core_veneer.date' => 'core veneer date',
            'core_veneer.thickness' => 'core veneer thickness',
            'core_veneer.thickness_observed' => 'core veneer observed thickness',
            'core_veneer.moisture_content' => 'core veneer moisture content',
            'face_veneer.supplier_id' => 'face veneer supplier',
            'face_veneer.species_id' => 'face veneer species',
            'face_veneer.date' => 'face veneer date',
            'face_veneer.thickness' => 'face veneer thickness',
            'face_veneer.thickness_observed' => 'face veneer observed thickness',
            'face_veneer.moisture_content' => 'face veneer moisture content',
            'production.species_id' => 'face veneer species',
            'production.bending_class_id' => 'bending class',
            'production.date' => 'production date',
            'production.moisture_content' => 'production moisture content',
            'static_bending.dimension_id' => 'static bending size and thickness',
            'static_bending.bending_class_id' => 'static bending class',
            'static_bending.moe_along_average' => 'MoE average along the grain',
            'static_bending.moe_along_minimum' => 'MoE minimum along the grain',
            'static_bending.moe_across_average' => 'MoE average across the grain',
            'static_bending.moe_across_minimum' => 'MoE minimum across the grain',
            'static_bending.mor_along_average' => 'MoR average along the grain',
            'static_bending.mor_along_minimum' => 'MoR minimum along the grain',
            'static_bending.mor_across_average' => 'MoR average across the grain',
            'static_bending.mor_across_minimum' => 'MoR minimum across the grain',
            'dimension_rows' => 'sheet sizes',
            'dimension_rows.*.dimension_id' => 'size and thickness',
            'dimension_rows.*.length_observed' => 'length',
            'dimension_rows.*.width_observed' => 'width',
            'dimension_rows.*.thickness_observed_min' => 'minimum thickness',
            'dimension_rows.*.thickness_observed_max' => 'maximum thickness',
            'dimension_rows.*.edge_straightness_percent' => 'edge straightness',
            'dimension_rows.*.squareness_percent' => 'squareness',
        ];
    }
}
