<?php

declare(strict_types=1);

namespace App\Actions\Invoices;

use App\Models\State;
use App\Models\Company;
use App\Models\Consignee;
use App\Models\Dimension;
use Illuminate\Database\Eloquent\Builder;

/**
 * Turns the details read from an invoice PDF into the values the invoice
 * form is prefilled with. Nothing is written: the consignee and the sheet
 * sizes are only matched against existing records, and whatever cannot be
 * matched is left for the quality controller to pick or create.
 */
final class ResolveParsedInvoice
{
    /**
     * @param  array{
     *     invoice_no: string,
     *     date: string,
     *     consignee: array{name: string, address: string, state: string|null, pincode: string|null},
     *     quantity: int,
     *     square_meter: string,
     *     amount: string,
     *     tax: string,
     *     grand_total: string,
     *     items: list<array{thickness_mm: float|null, length_mm: int|null, width_mm: int|null, quantity: int, square_meter: string, rate: string, amount: string}>,
     * }  $parsed
     * @return array{
     *     invoice: array{consignee_id: int|null, date: string, invoice_no: string, amount: string, tax: string, items: list<array{dimension_id: int|null, quantity: int, square_meter: string, rate: string}>},
     *     consignee: array{name: string, address: string, country_id: int|null, state_id: int|null, pincode: string|null},
     * }
     */
    public function handle(Company $company, array $parsed): array
    {
        $state = $parsed['consignee']['state'] === null
            ? null
            : State::query()->whereLike('name', $parsed['consignee']['state'])->first();

        return [
            'invoice' => [
                'consignee_id' => $this->matchConsigneeId($company, $parsed['consignee']['name']),
                'date' => $parsed['date'],
                'invoice_no' => $parsed['invoice_no'],
                'amount' => $parsed['amount'],
                'tax' => $parsed['tax'],
                'items' => array_map(fn (array $item): array => [
                    'dimension_id' => $this->matchDimensionId($item),
                    'quantity' => $item['quantity'],
                    'square_meter' => $item['square_meter'],
                    'rate' => $item['rate'],
                ], $parsed['items']),
            ],
            // Kept whether or not the consignee matched, so an unmatched
            // one can be created from the invoice without retyping it.
            'consignee' => [
                'name' => $parsed['consignee']['name'],
                'address' => $parsed['consignee']['address'],
                'country_id' => $state?->country_id,
                'state_id' => $state?->id,
                'pincode' => $parsed['consignee']['pincode'],
            ],
        ];
    }

    /**
     * The id of the consignee named on the invoice, matched by name among
     * those belonging to the company or its organisation.
     */
    private function matchConsigneeId(Company $company, string $name): ?int
    {
        $organisation = $company->organisation()->firstOrFail();

        return Consignee::query()
            ->where(function (Builder $query) use ($company, $organisation): void {
                $query->whereMorphedTo('owner', $company)
                    ->orWhereMorphedTo('owner', $organisation);
            })
            ->whereLike('name', $name)
            ->first(['id'])?->id;
    }

    /**
     * The id of the dimension matching the sheet size printed on the line
     * item, or null when the size is unreadable or not on record yet.
     *
     * @param  array{thickness_mm: float|null, length_mm: int|null, width_mm: int|null, quantity: int, square_meter: string, rate: string, amount: string}  $item
     */
    private function matchDimensionId(array $item): ?int
    {
        if ($item['thickness_mm'] === null) {
            return null;
        }

        return Dimension::query()
            ->where([
                'length_mm' => $item['length_mm'],
                'width_mm' => $item['width_mm'],
                'thickness_mm' => number_format($item['thickness_mm'], 1, '.', ''),
            ])
            ->first(['id'])?->id;
    }
}
