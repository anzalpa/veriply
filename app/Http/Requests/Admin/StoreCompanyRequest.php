<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\ChipColor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreCompanyRequest extends FormRequest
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
            'stay' => ['nullable', 'boolean'],
        ];
    }
}
