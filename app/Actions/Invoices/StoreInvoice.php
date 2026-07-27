<?php

declare(strict_types=1);

namespace App\Actions\Invoices;

use App\Models\Invoice;
use App\Models\License;
use App\Models\Consignee;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class StoreInvoice
{
    /**
     * Save a confirmed invoice against the given license, whether its
     * details were typed in or read from an uploaded PDF. Each line's
     * amount is computed from its square meter and rate, so the stored
     * totals always add up.
     *
     * @param  array{
     *     consignee_id: int,
     *     date: string,
     *     invoice_no: string,
     *     tax: string,
     *     items: list<array{dimension_id: int, quantity: int, square_meter: string, rate: string}>,
     * }  $data
     * @param  string|null  $path  The stored PDF the details came from, if any.
     */
    public function handle(License $license, array $data, ?string $path = null): Invoice
    {
        $company = $license->company()->firstOrFail();
        $organisation = $company->organisation()->firstOrFail();

        $consignee = Consignee::query()->findOrFail($data['consignee_id']);

        $ownedByCompany = $consignee->owner_type === $company->getMorphClass()
            && $consignee->owner_id === $company->id;
        $ownedByOrganisation = $consignee->owner_type === $organisation->getMorphClass()
            && $consignee->owner_id === $organisation->id;

        if (! $ownedByCompany && ! $ownedByOrganisation) {
            throw ValidationException::withMessages([
                'consignee_id' => __('The selected consignee is invalid.'),
            ]);
        }

        $items = $this->buildItems($data['items']);

        $amount = array_sum(array_map(floatval(...), array_column($items, 'amount')));
        // Rounded off to the nearest rupee, as printed on invoices.
        $grandTotal = round($amount + (float) $data['tax']);

        return DB::transaction(function () use ($company, $license, $consignee, $data, $items, $amount, $grandTotal, $path): Invoice {
            $invoice = Invoice::query()->create([
                'company_id' => $company->id,
                'license_id' => $license->id,
                'consignee_id' => $consignee->id,
                'date' => $data['date'],
                'invoice_no' => $data['invoice_no'],
                'quantity' => array_sum(array_column($items, 'quantity')),
                'square_meter' => number_format(array_sum(array_map(floatval(...), array_column($items, 'square_meter'))), 4, '.', ''),
                'amount' => number_format($amount, 2, '.', ''),
                'tax' => $data['tax'],
                'grand_total' => number_format($grandTotal, 2, '.', ''),
                'path' => $path,
            ]);

            $invoice->items()->createMany($items);

            return $invoice;
        });
    }

    /**
     * The line items with their amounts computed from the entered square
     * meter and rate.
     *
     * @param  list<array{dimension_id: int, quantity: int, square_meter: string, rate: string}>  $items
     * @return list<array{dimension_id: int, quantity: int, square_meter: string, rate: string, amount: string}>
     */
    private function buildItems(array $items): array
    {
        return array_map(fn (array $item): array => [
            ...$item,
            'amount' => number_format(round((float) $item['square_meter'] * (float) $item['rate'], 2), 2, '.', ''),
        ], $items);
    }
}
