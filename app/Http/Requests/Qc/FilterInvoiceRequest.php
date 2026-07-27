<?php

declare(strict_types=1);

namespace App\Http\Requests\Qc;

use App\Models\Consignee;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The filters the invoice list is narrowed by, read from the query string.
 */
final class FilterInvoiceRequest extends FormRequest
{
    /**
     * Only quality controllers attached to a company keep invoices.
     */
    public function authorize(): bool
    {
        return $this->user()?->company !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'invoice_no' => ['nullable', 'string', 'max:255'],
            'consignee_id' => ['nullable', 'integer', Rule::exists(Consignee::class, 'id')],
            // The date printed on the invoice, matched exactly.
            'date' => ['nullable', 'date'],
        ];
    }

    /**
     * The filters as the list applies them, and as the form reads them back.
     *
     * @return array{invoice_no: string|null, consignee_id: int|null, date: string|null}
     */
    public function filters(): array
    {
        /** @var array{invoice_no?: string|null, consignee_id?: int|string|null, date?: string|null} $data */
        $data = $this->validated();

        $number = trim((string) ($data['invoice_no'] ?? ''));

        return [
            'invoice_no' => $number === '' ? null : $number,
            'consignee_id' => isset($data['consignee_id']) ? (int) $data['consignee_id'] : null,
            'date' => $data['date'] ?? null,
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
            'invoice_no' => 'invoice number',
            'consignee_id' => 'consignee',
            'date' => 'invoice date',
        ];
    }

    /**
     * A filter cleared in the form arrives as an empty string, which means
     * the same thing as not being there at all.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(
            array_map(
                fn (mixed $value): mixed => $value === '' ? null : $value,
                $this->only(['invoice_no', 'consignee_id', 'date']),
            ),
        );
    }
}
