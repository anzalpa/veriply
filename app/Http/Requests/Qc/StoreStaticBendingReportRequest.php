<?php

declare(strict_types=1);

namespace App\Http\Requests\Qc;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class StoreStaticBendingReportRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $valueRules = ['required', 'numeric', 'min:0', 'max:999999'];

        return [
            'moe_along_average' => $valueRules,
            'moe_along_minimum' => $valueRules,
            'moe_across_average' => $valueRules,
            'moe_across_minimum' => $valueRules,
            'mor_along_average' => $valueRules,
            'mor_along_minimum' => $valueRules,
            'mor_across_average' => $valueRules,
            'mor_across_minimum' => $valueRules,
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
            'moe_along_average' => 'MoE average along the grain',
            'moe_along_minimum' => 'MoE minimum along the grain',
            'moe_across_average' => 'MoE average across the grain',
            'moe_across_minimum' => 'MoE minimum across the grain',
            'mor_along_average' => 'MoR average along the grain',
            'mor_along_minimum' => 'MoR minimum along the grain',
            'mor_across_average' => 'MoR average across the grain',
            'mor_across_minimum' => 'MoR minimum across the grain',
        ];
    }
}
