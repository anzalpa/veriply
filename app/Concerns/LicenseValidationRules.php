<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Enums\Scale;
use App\Models\License;
use App\Enums\ChipColor;
use App\Models\Standard;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Contracts\Validation\ValidationRule;

trait LicenseValidationRules
{
    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'invoice_number_pattern.regex' => 'The :attribute must contain a single X where the sequential number goes, e.g. APB-X.',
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
            'standard_id' => 'standard',
            'bending_class_id' => 'bending class',
            'cml_number' => 'CML number',
            'invoice_number_pattern' => 'invoice number pattern',
            'granted_at' => 'granted date',
            'valid_till' => 'validity date',
            'brands.*' => 'brand name',
        ];
    }

    /**
     * Get the validation rules used to validate licenses.
     *
     * @return array<string, array<int, ValidationRule|Enum|Exists|Unique|array<mixed>|string>>
     */
    protected function licenseRules(?int $ignoreLicenseId = null): array
    {
        return [
            'standard_id' => ['required', 'integer', Rule::exists(Standard::class, 'id')],
            'cml_number' => [
                'required',
                'string',
                'max:255',
                $ignoreLicenseId === null
                    ? Rule::unique(License::class, 'cml_number')
                    : Rule::unique(License::class, 'cml_number')->ignore($ignoreLicenseId),
            ],
            // Empty, or a template with a single "X" where the sequential
            // number goes (e.g. "APB-X"). The "X" may not appear elsewhere.
            'invoice_number_pattern' => ['nullable', 'string', 'max:255', 'regex:/\A([^X]*X[^X]*)?\z/'],
            'granted_at' => ['required', 'date_format:Y-m-d'],
            'valid_till' => ['required', 'date_format:Y-m-d', 'after_or_equal:granted_at'],
            'scale' => ['required', Rule::enum(Scale::class)],
            'color' => ['nullable', Rule::enum(ChipColor::class)],
            'brands' => ['nullable', 'array'],
            'brands.*' => ['required', 'string', 'max:255'],
        ];
    }
}
