<?php

declare(strict_types=1);

namespace App\Http\Controllers\Qc;

use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use App\Models\Invoice;
use App\Models\License;
use App\Models\Consignee;
use App\Models\InvoiceItem;
use Illuminate\Http\JsonResponse;
use App\Concerns\ManagesConsignees;
use App\Actions\Invoices\StoreInvoice;
use Illuminate\Support\Facades\Storage;
use App\Actions\Invoices\ParseInvoicePdf;
use App\Exceptions\InvoiceParseException;
use App\Actions\Invoices\BuildInvoiceSummary;
use App\Http\Requests\Qc\ParseInvoiceRequest;
use App\Http\Requests\Qc\StoreInvoiceRequest;
use App\Actions\Invoices\ResolveParsedInvoice;
use App\Http\Requests\Qc\FilterInvoiceRequest;
use Illuminate\Validation\ValidationException;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;

final class InvoiceController
{
    use ManagesConsignees;

    /**
     * Where a parsed PDF waits while its details are reviewed, before it
     * is kept with the invoice the quality controller saves.
     */
    public const string PENDING_DIRECTORY = 'invoices/pending';

    /**
     * How many invoices one page of the list holds.
     */
    private const int PER_PAGE = 15;

    /**
     * List the invoices recorded against the quality controller's license,
     * newest first, narrowed by the filters in the query string.
     */
    public function index(FilterInvoiceRequest $request): Response
    {
        $license = $request->user()?->assignedLicenses()->first();

        abort_if($license === null, 403);

        $filters = $request->filters();

        $invoices = $this->filtered($license, $filters)
            ->with('consignee:id,name')
            // Newest first, and the newest of a day is the one entered last.
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Invoice $invoice): array => [
                'id' => $invoice->id,
                'invoice_no' => $invoice->invoice_no,
                'date' => $invoice->date->format('Y-m-d'),
                'consignee' => $invoice->consignee?->name,
                'quantity' => $invoice->quantity,
                'grand_total' => $invoice->grand_total,
                // The filters travel with the invoice, so its page can step
                // to the next and previous of the same narrowed list.
                'url' => route('qc.invoices.show', [$invoice, ...$this->query($filters)]),
            ]);

        $company = $license->company()->firstOrFail();

        return Inertia::render('qc/invoices/Index', [
            'invoices' => $invoices,
            'filters' => $filters,
            'consignees' => $this->consigneeOptions($company),
        ]);
    }

    /**
     * Show one invoice with every report recorded against it, and the way
     * to the invoices either side of it in the list it was opened from.
     */
    public function show(
        FilterInvoiceRequest $request,
        Invoice $invoice,
        BuildInvoiceSummary $buildInvoiceSummary,
    ): Response {
        $license = $request->user()?->assignedLicenses()->first();

        abort_if($license === null || $invoice->license_id !== $license->id, 403);

        $filters = $request->filters();

        return Inertia::render('qc/invoices/Show', [
            'invoiceId' => $invoice->id,
            'filters' => $filters,
            // Worded for the reader, so the page can say what the invoices
            // either side of this one are being picked from.
            'filterSummary' => $this->filterSummary($filters),
            'listUrl' => route('qc.invoices.index', $this->query($filters)),
            'previous' => $this->neighbour($license, $filters, $invoice, previous: true),
            'next' => $this->neighbour($license, $filters, $invoice, previous: false),
            ...$buildInvoiceSummary->handle($invoice),
        ]);
    }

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
     * The invoices of the license that the given filters leave, in no
     * particular order.
     *
     * @param  array{invoice_no: string|null, consignee_id: int|null, date: string|null}  $filters
     * @return EloquentBuilder<Invoice>
     */
    private function filtered(License $license, array $filters): EloquentBuilder
    {
        return Invoice::query()
            ->where('license_id', $license->id)
            ->when(
                $filters['invoice_no'],
                fn (Builder $query, string $number): Builder => $query->where('invoice_no', 'like', '%'.$number.'%'),
            )
            ->when(
                $filters['consignee_id'],
                fn (Builder $query, int $consigneeId): Builder => $query->where('consignee_id', $consigneeId),
            )
            ->when(
                $filters['date'],
                fn (Builder $query, string $date): Builder => $query->whereDate('date', $date),
            );
    }

    /**
     * The invoice sitting next to the given one in the filtered list, or
     * null at either end of it.
     *
     * The list reads newest first, so the previous invoice is the newer one
     * and the next is the older. Invoices of the same date are separated by
     * the order they were entered in, which is the order of their ids.
     *
     * @param  array{invoice_no: string|null, consignee_id: int|null, date: string|null}  $filters
     * @return array{invoice_no: string, date: string, url: string}|null
     */
    private function neighbour(License $license, array $filters, Invoice $invoice, bool $previous): ?array
    {
        $comparison = $previous ? '>' : '<';
        $direction = $previous ? 'asc' : 'desc';
        $date = $invoice->date->format('Y-m-d');

        $neighbour = $this->filtered($license, $filters)
            ->where(function (Builder $query) use ($comparison, $date, $invoice): void {
                $query->whereDate('date', $comparison, $date)
                    ->orWhere(fn (Builder $sameDay): Builder => $sameDay
                        ->whereDate('date', $date)
                        ->where('id', $comparison, $invoice->id));
            })
            ->orderBy('date', $direction)
            ->orderBy('id', $direction)
            ->first();

        if ($neighbour === null) {
            return null;
        }

        return [
            'invoice_no' => $neighbour->invoice_no,
            'date' => $neighbour->date->format('Y-m-d'),
            'url' => route('qc.invoices.show', [$neighbour, ...$this->query($filters)]),
        ];
    }

    /**
     * The filters as query string parameters, leaving out the ones that are
     * not set so a link reads as what is actually being filtered on.
     *
     * @param  array{invoice_no: string|null, consignee_id: int|null, date: string|null}  $filters
     * @return array<string, int|string>
     */
    private function query(array $filters): array
    {
        return array_filter($filters, fn (int|string|null $value): bool => $value !== null);
    }

    /**
     * The filters in force, each worded as a phrase the reader can check.
     *
     * @param  array{invoice_no: string|null, consignee_id: int|null, date: string|null}  $filters
     * @return list<string>
     */
    private function filterSummary(array $filters): array
    {
        $summary = [];

        if ($filters['invoice_no'] !== null) {
            $summary[] = 'Number contains "'.$filters['invoice_no'].'"';
        }

        if ($filters['consignee_id'] !== null) {
            // Held to a consignee that exists by the request's own rules.
            $summary[] = 'Consignee is '.Consignee::query()->findOrFail($filters['consignee_id'])->name;
        }

        if ($filters['date'] !== null) {
            $summary[] = 'Dated '.$filters['date'];
        }

        return $summary;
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
