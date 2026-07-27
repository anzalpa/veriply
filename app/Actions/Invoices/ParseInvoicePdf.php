<?php

declare(strict_types=1);

namespace App\Actions\Invoices;

use Throwable;
use Smalot\PdfParser\Parser;
use Illuminate\Support\Carbon;
use App\Exceptions\InvoiceParseException;
use Carbon\Exceptions\InvalidFormatException;

/**
 * Extracts the invoice details from the first page (the "Tax Invoice,
 * original for recipient" copy) of an uploaded Tally-style invoice PDF.
 */
final class ParseInvoicePdf
{
    /**
     * @return array{
     *     invoice_no: string,
     *     date: string,
     *     consignee: array{name: string, address: string, state: string|null, pincode: string|null},
     *     quantity: int,
     *     square_meter: string,
     *     amount: string,
     *     tax: string,
     *     grand_total: string,
     *     items: list<array{thickness_mm: float|null, length_mm: int|null, width_mm: int|null, quantity: int, square_meter: string, rate: string, amount: string}>,
     * }
     *
     * @throws InvoiceParseException
     */
    public function handle(string $path): array
    {
        $text = $this->firstPageText($path);

        $invoiceNo = $this->match('/Invoice No\.[^\n]*\n(\S+)/', $text);
        $date = $this->parseDate($text);
        $consignee = $this->parseConsignee($text);
        $items = $this->parseItems($text);

        if ($invoiceNo === null || $date === null || $consignee === null || $items === []) {
            throw new InvoiceParseException(
                'The invoice number, date, consignee or line items could not be read from the first page of the PDF.',
            );
        }

        $totals = $this->parseTotals($text, $items);

        return [
            'invoice_no' => $invoiceNo,
            'date' => $date,
            'consignee' => $consignee,
            ...$totals,
            ...$this->parseTaxTotals($text, $totals['grand_total'], $items),
            'items' => $items,
        ];
    }

    /**
     * The text content of the first PDF page.
     *
     * @throws InvoiceParseException
     */
    private function firstPageText(string $path): string
    {
        try {
            $pages = (new Parser)->parseFile($path)->getPages();
        } catch (Throwable $exception) {
            throw new InvoiceParseException('The uploaded file could not be read as a PDF invoice.', $exception->getCode(), previous: $exception);
        }

        if ($pages === []) {
            throw new InvoiceParseException('The uploaded PDF has no pages.');
        }

        return $pages[0]->getText();
    }

    /**
     * The invoice date in Y-m-d format, taken from the "Dated" field.
     */
    private function parseDate(string $text): ?string
    {
        $raw = $this->match('/\bDated\b\s*(\d{1,2}-[A-Za-z]{3}-\d{2,4})/', $text);

        if ($raw === null) {
            return null;
        }

        try {
            return Carbon::parse($raw)->format('Y-m-d');
        } catch (InvalidFormatException) {
            return null;
        }
    }

    /**
     * The "Consignee (Ship to)" block: name on the first line, the address
     * on the following lines, and the state from the "State Name" field.
     *
     * @return array{name: string, address: string, state: string|null, pincode: string|null}|null
     */
    private function parseConsignee(string $text): ?array
    {
        if (preg_match('/Consignee \(Ship to\)\s*\n[ \t]*(\S[^\n]*)\n(.*?)Buyer \(Bill to\)/s', $text, $matches) !== 1) {
            return null;
        }

        $name = trim($matches[1]);
        $block = $matches[2];
        $address = [];

        foreach (array_filter(array_map(trim(...), explode("\n", $block))) as $line) {
            if (str_starts_with($line, 'GSTIN') || str_starts_with($line, 'State Name')) {
                break;
            }

            $address[] = $line;
        }

        $state = $this->match('/State Name\s*:\s*([^,\n]+)/', $block);

        return [
            'name' => $name,
            'address' => implode(', ', $address),
            'state' => $state === null ? null : trim($state),
            'pincode' => $this->match('/(\d{6})(?!\d)/', implode(' ', $address)),
        ];
    }

    /**
     * The line items of the goods table. Tally prints the serial number
     * joined onto the description ("1" + "6MM PLYWOOD..." renders as
     * "16MM PLYWOOD..."), so each line is matched with its expected
     * serial number prefix.
     *
     * @return list<array{thickness_mm: float|null, length_mm: int|null, width_mm: int|null, quantity: int, square_meter: string, rate: string, amount: string}>
     */
    private function parseItems(string $text): array
    {
        $items = [];
        $serial = 1;

        while (preg_match(
            '/^'.$serial.'([^\t\n]+)\t([\d,]+\.\d{2})SQM([\d,]+\.\d{2})([\d,]+\.\d{4}) SQM([\d,]+) Nos\d+[ ]*$/m',
            $text,
            $matches,
        ) === 1) {
            $dimension = $this->parseItemDimension($matches[1]);

            $items[] = [
                ...$dimension,
                'amount' => $this->decimal($matches[2]),
                'rate' => $this->decimal($matches[3]),
                'square_meter' => $this->decimal($matches[4]),
                'quantity' => (int) str_replace(',', '', $matches[5]),
            ];

            $serial++;
        }

        return $items;
    }

    /**
     * The sheet size hidden in an item description such as
     * "6MM PLYWOOD 2.44X1.22 IS 303:2024" (thickness in mm, length and
     * width in metres).
     *
     * @return array{thickness_mm: float|null, length_mm: int|null, width_mm: int|null}
     */
    private function parseItemDimension(string $description): array
    {
        if (preg_match('/(\d+(?:\.\d+)?)MM\b.*?(\d+(?:\.\d+)?)X(\d+(?:\.\d+)?)/i', $description, $matches) !== 1) {
            return ['thickness_mm' => null, 'length_mm' => null, 'width_mm' => null];
        }

        return [
            'thickness_mm' => (float) $matches[1],
            'length_mm' => (int) round((float) $matches[2] * 1000),
            'width_mm' => (int) round((float) $matches[3] * 1000),
        ];
    }

    /**
     * The payable total, square meters and quantity from the goods table
     * "Total" row, falling back to the sums of the parsed line items when
     * the row is not recognised.
     *
     * @param  list<array{thickness_mm: float|null, length_mm: int|null, width_mm: int|null, quantity: int, square_meter: string, rate: string, amount: string}>  $items
     * @return array{quantity: int, square_meter: string, grand_total: string}
     */
    private function parseTotals(string $text, array $items): array
    {
        if (preg_match('/^Total[^\d\n]*([\d,]+\.\d{2})([\d,]+\.\d{4}) SQM([\d,]+) Nos/m', $text, $matches) === 1) {
            return [
                'grand_total' => $this->decimal($matches[1]),
                'square_meter' => $this->decimal($matches[2]),
                'quantity' => (int) str_replace(',', '', $matches[3]),
            ];
        }

        return [
            'grand_total' => number_format(array_sum(array_map(floatval(...), array_column($items, 'amount'))), 2, '.', ''),
            'square_meter' => number_format(array_sum(array_map(floatval(...), array_column($items, 'square_meter'))), 4, '.', ''),
            'quantity' => array_sum(array_column($items, 'quantity')),
        ];
    }

    /**
     * The taxable value and total tax from the "Total" row of the HSN tax
     * summary table (tax amount, SGST, CGST, taxable value). When the row
     * is not recognised the item amounts are treated as the taxable value
     * and the remainder up to the payable total as the tax.
     *
     * @param  list<array{thickness_mm: float|null, length_mm: int|null, width_mm: int|null, quantity: int, square_meter: string, rate: string, amount: string}>  $items
     * @return array{amount: string, tax: string}
     */
    private function parseTaxTotals(string $text, string $grandTotal, array $items): array
    {
        if (preg_match('/^Total\t?([\d,]+\.\d{2})([\d,]+\.\d{2})([\d,]+\.\d{2})([\d,]+\.\d{2})[ ]*$/m', $text, $matches) === 1) {
            return [
                'amount' => $this->decimal($matches[4]),
                'tax' => $this->decimal($matches[1]),
            ];
        }

        $amount = array_sum(array_map(floatval(...), array_column($items, 'amount')));

        return [
            'amount' => number_format($amount, 2, '.', ''),
            'tax' => number_format(max(0, (float) $grandTotal - $amount), 2, '.', ''),
        ];
    }

    /**
     * A comma-grouped Indian number such as "1,18,727.00" as a plain
     * decimal string.
     */
    private function decimal(string $value): string
    {
        return str_replace(',', '', $value);
    }

    /**
     * The first capture group of the pattern, or null when it does not
     * match.
     */
    private function match(string $pattern, string $text): ?string
    {
        return preg_match($pattern, $text, $matches) === 1 ? $matches[1] : null;
    }
}
