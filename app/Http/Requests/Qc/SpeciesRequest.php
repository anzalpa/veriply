<?php

declare(strict_types=1);

namespace App\Http\Requests\Qc;

use App\Models\Company;
use App\Models\Species;
use App\Enums\SpeciesType;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

final class SpeciesRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $company = $this->route('company');
        $species = $this->route('species');

        // On rename the type comes from the existing species; on create it
        // comes from the request, so the name stays unique within its type.
        $requestedType = $this->input('type');
        $type = $species instanceof Species
            ? $species->type->value
            : (is_string($requestedType) ? $requestedType : null);

        $unique = Rule::unique(Species::class, 'name')
            ->where('company_id', $company instanceof Company ? $company->id : null)
            ->where('type', $type);

        if ($species instanceof Species) {
            $unique->ignore($species->id);
        }

        $rules = [
            'name' => ['required', 'string', 'max:255', $unique],
        ];

        if (! $species instanceof Species) {
            $rules['type'] = ['required', Rule::enum(SpeciesType::class)];
        }

        return $rules;
    }
}
