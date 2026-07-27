<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\ChipColor;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

final class StoreOrganisationRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'min:3'],
            'color' => ['nullable', Rule::enum(ChipColor::class)],
        ];
    }
}
