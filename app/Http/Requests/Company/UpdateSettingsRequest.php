<?php

declare(strict_types=1);

namespace App\Http\Requests\Company;

use App\Enums\ChipColor;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

final class UpdateSettingsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'color' => ['nullable', Rule::enum(ChipColor::class)],
            // ISO-8601 weekday numbers (1 = Monday … 7 = Sunday).
            'working_days' => ['required', 'array', 'min:1'],
            'working_days.*' => ['integer', 'between:1,7', 'distinct'],
        ];
    }

    /**
     * Get the validated payload with its weekday numbers cast to integers.
     *
     * @return array{name: string, color: string|null, working_days: list<int>}
     */
    public function payload(): array
    {
        /** @var array{name: string, color?: string|null, working_days: list<int|string>} $data */
        $data = $this->validated();

        return [
            'name' => $data['name'],
            'color' => $data['color'] ?? null,
            'working_days' => array_values(array_map(intval(...), $data['working_days'])),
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
            'working_days' => 'working days',
        ];
    }
}
