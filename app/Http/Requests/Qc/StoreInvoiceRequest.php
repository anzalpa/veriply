<?php

declare(strict_types=1);

namespace App\Http\Requests\Qc;

use App\Models\Consignee;
use App\Models\Dimension;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Http\FormRequest;
use App\Http\Controllers\Qc\InvoiceController;
use Illuminate\Validation\ValidationException;
use Illuminate\Contracts\Validation\ValidationRule;

final class StoreInvoiceRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Present only when the details came from an uploaded PDF.
            // It names a file waiting in the pending directory, so it is
            // held to a bare random name and can never point elsewhere.
            'upload' => ['nullable', 'string', 'regex:/^[A-Za-z0-9]+\.pdf$/'],
            'consignee_id' => ['required', 'integer', Rule::exists(Consignee::class, 'id')],
            'date' => ['required', 'date'],
            'invoice_no' => ['required', 'string', 'max:255'],
            'tax' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.dimension_id' => ['required', 'integer', Rule::exists(Dimension::class, 'id')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.square_meter' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'items.*.rate' => ['required', 'numeric', 'min:0', 'max:9999999'],
        ];
    }

    /**
     * The validated payload with its numeric fields cast for storage.
     *
     * @return array{consignee_id: int, date: string, invoice_no: string, tax: string, items: list<array{dimension_id: int, quantity: int, square_meter: string, rate: string}>}
     */
    public function payload(): array
    {
        /** @var array{consignee_id: int|string, date: string, invoice_no: string, tax: float|int|string, items: list<array{dimension_id: int|string, quantity: int|string, square_meter: float|int|string, rate: float|int|string}>} $data */
        $data = $this->validated();

        return [
            'consignee_id' => (int) $data['consignee_id'],
            'date' => $data['date'],
            'invoice_no' => $data['invoice_no'],
            'tax' => number_format((float) $data['tax'], 2, '.', ''),
            'items' => array_map(fn (array $item): array => [
                'dimension_id' => (int) $item['dimension_id'],
                'quantity' => (int) $item['quantity'],
                'square_meter' => number_format((float) $item['square_meter'], 4, '.', ''),
                'rate' => number_format((float) $item['rate'], 2, '.', ''),
            ], $data['items']),
        ];
    }

    /**
     * Where the PDF the details were read from is waiting, or null when
     * the invoice was typed in by hand.
     *
     * @throws ValidationException
     */
    public function pendingUploadPath(): ?string
    {
        $upload = $this->validated('upload');

        if (! is_string($upload)) {
            return null;
        }

        $path = InvoiceController::PENDING_DIRECTORY.'/'.$upload;

        if (! Storage::exists($path)) {
            throw ValidationException::withMessages([
                'upload' => __('The uploaded invoice is no longer available. Upload it again.'),
            ]);
        }

        return $path;
    }

    /**
     * Get custom attribute names for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'consignee_id' => 'consignee',
            'invoice_no' => 'invoice number',
            'items.*.dimension_id' => 'dimension',
            'items.*.quantity' => 'quantity',
            'items.*.square_meter' => 'square meter',
            'items.*.rate' => 'rate',
        ];
    }
}
