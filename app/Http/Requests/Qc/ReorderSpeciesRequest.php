<?php

declare(strict_types=1);

namespace App\Http\Requests\Qc;

use App\Models\Company;
use App\Models\Species;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ReorderSpeciesRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $company = $this->route('company');

        return [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => [
                'integer',
                'distinct',
                Rule::exists(Species::class, 'id')
                    ->where('company_id', $company instanceof Company ? $company->id : null),
            ],
        ];
    }

    /**
     * The ordered species ids, cast to integers.
     *
     * @return list<int>
     */
    public function orderedIds(): array
    {
        /** @var array{ids: list<int|string>} $data */
        $data = $this->validated();

        return array_values(array_map(intval(...), $data['ids']));
    }
}
