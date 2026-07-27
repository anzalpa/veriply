<?php

declare(strict_types=1);

namespace App\Http\Requests\Qc;

use App\Models\Invoice;
use App\Models\Dimension;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

final class StoreDimensionReportRequest extends FormRequest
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
        $companyId = $this->user()?->company?->id;

        return [
            'invoice_id' => [
                'required',
                'integer',
                Rule::exists(Invoice::class, 'id')->where('company_id', $companyId),
            ],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.dimension_id' => ['required', 'integer', Rule::exists(Dimension::class, 'id')],
            'rows.*.date' => ['required', 'date'],
            'rows.*.length_observed' => ['required', 'numeric', 'min:0', 'max:100000'],
            'rows.*.width_observed' => ['required', 'numeric', 'min:0', 'max:100000'],
            'rows.*.thickness_observed_min' => ['required', 'numeric', 'min:0', 'max:1000'],
            // The range has to read low to high, the way it is printed.
            'rows.*.thickness_observed_max' => ['required', 'numeric', 'min:0', 'max:1000', 'gte:rows.*.thickness_observed_min'],
            'rows.*.edge_straightness_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'rows.*.squareness_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'rows.*.workmanship' => ['required', 'string', 'max:255'],
            'rows.*.remark' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * The validated payload with its numeric fields cast for storage.
     *
     * @return array{
     *     invoice_id: int,
     *     rows: list<array{dimension_id: int, date: string, length_observed: float, width_observed: float, thickness_observed_min: float, thickness_observed_max: float, edge_straightness_percent: float, squareness_percent: float, workmanship: string, remark: string}>,
     * }
     */
    public function payload(): array
    {
        /** @var array{invoice_id: int|string, rows: list<array{dimension_id: int|string, date: string, length_observed: float|int|string, width_observed: float|int|string, thickness_observed_min: float|int|string, thickness_observed_max: float|int|string, edge_straightness_percent: float|int|string, squareness_percent: float|int|string, workmanship: string, remark: string}>} $data */
        $data = $this->validated();

        return [
            'invoice_id' => (int) $data['invoice_id'],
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
            ], $data['rows']),
        ];
    }

    /**
     * Get custom attribute names for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'invoice_id' => 'invoice',
            'rows' => 'sheet sizes',
            'rows.*.dimension_id' => 'size and thickness',
            'rows.*.length_observed' => 'length',
            'rows.*.width_observed' => 'width',
            'rows.*.thickness_observed_min' => 'minimum thickness',
            'rows.*.thickness_observed_max' => 'maximum thickness',
            'rows.*.edge_straightness_percent' => 'edge straightness',
            'rows.*.squareness_percent' => 'squareness',
        ];
    }
}
