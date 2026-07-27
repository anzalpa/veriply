<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\User;
use App\Models\Company;
use App\Models\Organisation;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

final class StoreOrganisationUserRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $organisation = $this->route('organisation');

        $organisationId = $organisation instanceof Organisation
            ? $organisation->id
            : $this->user()?->organisation_id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', Password::defaults()],
            'role' => ['required', 'string', Rule::in([
                Role::OrganisationAdmin->value,
                Role::QualityController->value,
            ])],
            'company_id' => [
                'nullable',
                'required_if:role,'.Role::QualityController->value,
                'integer',
                Rule::exists(Company::class, 'id')->where('organisation_id', $organisationId),
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'company_id.required_if' => __('Select a company for the quality controller.'),
        ];
    }
}
