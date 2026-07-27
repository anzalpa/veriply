<?php

declare(strict_types=1);

namespace App\Http\Requests\Company;

use App\Concerns\LicenseValidationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

final class StoreLicenseRequest extends FormRequest
{
    use LicenseValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->licenseRules();
    }
}
