<?php

declare(strict_types=1);

namespace App\Http\Requests\Qc;

use App\Models\License;
use App\Models\BendingClass;
use Illuminate\Validation\Rule;
use App\Concerns\LicenseValidationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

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

        return [
            ...$this->licenseRules($license instanceof License ? $license->id : null),
            'bending_class_id' => ['required', 'integer', Rule::exists(BendingClass::class, 'id')],
        ];
    }
}
