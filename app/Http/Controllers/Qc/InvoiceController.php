<?php

declare(strict_types=1);

namespace App\Http\Controllers\Qc;

use App\Actions\Invoices\ParseInvoicePdf;
use App\Actions\Invoices\ResolveParsedInvoice;
use App\Actions\Invoices\StoreInvoice;
use App\Exceptions\InvoiceParseException;
use App\Http\Requests\Qc\ParseInvoiceRequest;
use App\Http\Requests\Qc\StoreInvoiceRequest;
use App\Models\InvoiceItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class InvoiceController
{
    /**
     * Where a parsed PDF waits while its details are reviewed, before it
     * is kept with the invoice the quality controller saves.
     */
    public const PENDING_DIRECTORY = 'invoices/pending';

    /**
     * Read an uploaded invoice PDF and return its details as the values
     * the invoice form is prefilled with. No invoice is written here: the
     * quality controller reviews and corrects the details in the form,
     * and the invoice is created only when they submit it.
     *
     * The PDF is held aside under a random name and referenced by that
     * name when the form is submitted, so the form can be saved as a
     * plain JSON payload rather than a file upload.
     */
    public function parse(
        ParseInvoiceRequest $request,
        ParseInvoicePdf $parseInvoicePdf,
        ResolveParsedInvoice $resolveParsedInvoice,
    ): JsonResponse {
        $license = $request->user()?->assignedLicenses()->first();

        abort_if($license === null, 403);

        $file = $request->invoiceFile();

        try {
            $parsed = $parseInvoicePdf->handle($file->getPathname());
        } catch (InvoiceParseException $exception) {
            throw ValidationException::withMessages(['invoice' => $exception->getMessage()]);
        }

        $path = $file->store(self::PENDING_DIRECTORY);

        throw_if($path === false, new RuntimeException('The invoice PDF could not be stored.'));

        return response()->json([
            ...$resolveParsedInvoice->handle($license->company()->firstOrFail(), $parsed),
            'upload' => basename($path),
        ]);
    }

    /**
     * Save an invoice with its line items, keeping the uploaded PDF when
     * the details were read from one.
     */
    public function store(
        StoreInvoiceRequest $request,
        StoreInvoice $storeInvoice,
    ): JsonResponse {
        $license = $request->user()?->assignedLicenses()->first();

        abort_if($license === null, 403);

        $invoice = $storeInvoice->handle($license, $request->payload(), $this->storeUpload($request));

        return response()->json([
            'invoice' => [
                'id' => $invoice->id,
                'invoice_no' => $invoice->invoice_no,
                'date' => $invoice->date->format('Y-m-d'),
                // The sheet sizes sold, which the test report steps that
                // follow measure one by one.
                'items' => $invoice->items()->with('dimension')->get()
                    ->map(fn (InvoiceItem $item): array => [
                        'dimension_id' => $item->dimension_id,
                        'dimension' => $item->dimension?->label,
                        'length_mm' => $item->dimension?->length_mm,
                        'width_mm' => $item->dimension?->width_mm,
                        'thickness_mm' => $item->dimension?->thickness_mm,
                        'quantity' => $item->quantity,
                    ])->all(),
            ],
        ], 201);
    }

    /**
     * Move the PDF the details were read from out of the pending
     * directory and return where it now lives, or null when the invoice
     * was entered by hand.
     */
    private function storeUpload(StoreInvoiceRequest $request): ?string
    {
        $pending = $request->pendingUploadPath();

        if ($pending === null) {
            return null;
        }

        $path = 'invoices/'.basename($pending);

        throw_unless(Storage::move($pending, $path), new RuntimeException('The invoice PDF could not be stored.'));

        return $path;
    }
}
