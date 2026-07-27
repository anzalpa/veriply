<?php

declare(strict_types=1);

namespace App\Http\Requests\Qc;

use RuntimeException;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rules\File;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

final class ParseInvoiceRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'invoice' => ['required', File::types(['pdf'])->max(10 * 1024)],
        ];
    }

    /**
     * The validated invoice PDF.
     */
    public function invoiceFile(): UploadedFile
    {
        $file = $this->file('invoice');

        return $file instanceof UploadedFile ? $file : throw new RuntimeException('The invoice file is missing after validation.');
    }
}
