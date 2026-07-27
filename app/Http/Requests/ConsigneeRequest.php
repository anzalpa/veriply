<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\State;
use App\Models\Country;
use App\Models\District;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

final class ConsigneeRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * The state must belong to the chosen country and the district to the
     * chosen state, so the cascading selection cannot be tampered with.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'country_id' => ['required', 'integer', Rule::exists(Country::class, 'id')],
            'state_id' => [
                'required',
                'integer',
                Rule::exists(State::class, 'id')->where('country_id', $this->integer('country_id')),
            ],
            'district_id' => [
                'required',
                'integer',
                Rule::exists(District::class, 'id')->where('state_id', $this->integer('state_id')),
            ],
            'city' => ['required', 'string', 'max:255'],
            'pincode' => ['required', 'string', 'regex:/^\d{4,10}$/'],
            'telephone' => ['nullable', 'string', 'max:20'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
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
            'country_id' => 'country',
            'state_id' => 'state',
            'district_id' => 'district',
        ];
    }
}
