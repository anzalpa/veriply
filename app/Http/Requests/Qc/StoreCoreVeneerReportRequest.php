<?php

declare(strict_types=1);

namespace App\Http\Requests\Qc;

use App\Models\Invoice;
use App\Models\Species;
use App\Enums\SpeciesType;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

final class StoreCoreVeneerReportRequest extends FormRequest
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
            'species_id' => [
                'nullable',
                'integer',
                Rule::exists(Species::class, 'id')
                    ->where('company_id', $companyId)
                    ->where('type', SpeciesType::CoreVeneer->value),
            ],
            'date' => ['required', 'date'],
            'thickness' => ['required', 'numeric', 'min:0', 'max:100'],
            'thickness_observed' => ['required', 'numeric', 'min:0', 'max:100'],
            'moisture_content' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }

    /**
     * The validated payload with its numeric fields cast for storage and
     * pass evaluation.
     *
     * @return array{invoice_id: int, species_id: int|null, date: string, thickness: float, thickness_observed: float, moisture_content: float}
     */
    public function payload(): array
    {
        /** @var array{invoice_id: int|string, species_id: int|string|null, date: string, thickness: float|int|string, thickness_observed: float|int|string, moisture_content: float|int|string} $data */
        $data = $this->validated();

        return [
            'invoice_id' => (int) $data['invoice_id'],
            'species_id' => isset($data['species_id']) ? (int) $data['species_id'] : null,
            'date' => $data['date'],
            'thickness' => (float) $data['thickness'],
            'thickness_observed' => (float) $data['thickness_observed'],
            'moisture_content' => (float) $data['moisture_content'],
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
            'species_id' => 'species',
            'thickness_observed' => 'observed thickness',
            'moisture_content' => 'moisture content',
        ];
    }
}
