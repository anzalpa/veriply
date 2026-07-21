<?php

declare(strict_types=1);

namespace App\Http\Requests\Company;

use App\Concerns\LicenseValidationRules;
use App\Models\License;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateLicenseRequest extends FormRequest
{
    use LicenseValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $license = $this->route('license');

        return $this->licenseRules($license instanceof License ? $license->id : null);
    }
}
