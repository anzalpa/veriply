<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\State;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\License;
use App\Models\Consignee;
use App\Models\Dimension;
use App\Models\Organisation;
use Illuminate\Http\UploadedFile;
use Database\Seeders\LocationSeeder;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Qc\InvoiceController;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(LocationSeeder::class);

    Storage::fake('local');
});

/**
 * Create a quality controller attached to a company with an assigned
 * license.
 *
 * @return array{0: User, 1: Company, 2: Organisation, 3: License}
 */
function createInvoiceQualityController(): array
{
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $qualityController->update(['company_id' => $company->id]);
    $license = License::factory()->for($company)->assignedTo($qualityController)->create();

    return [$qualityController, $company, $organisation, $license];
}

/**
 * The sample Tally invoice PDF as an upload.
 */
function sampleInvoiceUpload(): UploadedFile
{
    return UploadedFile::fake()->createWithContent(
        'tax-invoice.pdf',
        (string) file_get_contents(base_path('tests/Fixtures/tax-invoice.pdf')),
    );
}

/**
 * A minimal one-page PDF built from the given lines of text, laying out
 * tab-separated chunks as separately positioned text blocks exactly like
 * the Tally invoice renderer does.
 *
 * @param  list<string>  $lines
 */
function craftInvoicePdf(array $lines): UploadedFile
{
    $escape = fn (string $value): string => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);

    $content = '';
    $y = 780;

    foreach ($lines as $line) {
        $x = 50;

        foreach (explode("\t", $line) as $chunk) {
            $content .= "BT /F1 10 Tf {$x} {$y} Td ({$escape($chunk)}) Tj ET\n";
            $x += 250;
        }

        $y -= 12;
    }

    return UploadedFile::fake()->createWithContent('invoice.pdf', assembleInvoicePdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
        '<< /Length '.mb_strlen($content)." >>\nstream\n".$content.'endstream',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    ]));
}

/**
 * A structurally valid PDF that contains no pages at all.
 */
function craftPagelessPdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('invoice.pdf', assembleInvoicePdf([
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [] /Count 0 >>',
    ]));
}

/**
 * Assemble numbered PDF objects into a complete document.
 *
 * @param  list<string>  $objects
 */
function assembleInvoicePdf(array $objects): string
{
    $pdf = "%PDF-1.4\n";
    $offsets = [];

    foreach ($objects as $index => $body) {
        $offsets[] = mb_strlen($pdf);
        $pdf .= ($index + 1)." 0 obj\n".$body."\nendobj\n";
    }

    $xref = mb_strlen($pdf);
    $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

    foreach ($offsets as $offset) {
        $pdf .= sprintf("%010d 00000 n \n", $offset);
    }

    return $pdf."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF";
}

it('reads the uploaded invoice into the values the form is prefilled with', function () {
    [$qualityController] = createInvoiceQualityController();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.parse'), ['invoice' => sampleInvoiceUpload()])
        ->assertOk()
        ->assertJson([
            'invoice' => [
                'consignee_id' => null,
                'invoice_no' => 'APB-1',
                'date' => '2026-07-07',
                'amount' => '100615.84',
                'tax' => '18110.86',
                'items' => [
                    ['dimension_id' => null, 'quantity' => 100, 'square_meter' => '297.6800', 'rate' => '90.00'],
                    ['dimension_id' => null, 'quantity' => 100, 'square_meter' => '297.6800', 'rate' => '105.00'],
                    ['dimension_id' => null, 'quantity' => 130, 'square_meter' => '386.9840', 'rate' => '110.00'],
                ],
            ],
            'consignee' => [
                'name' => 'COCHIN STEEL INDUSTRIES',
                'address' => 'V11/2D,2E,KOODALAPPADU KOOVAPPADY-683544',
                'pincode' => '683544',
                'state_id' => State::whereLike('name', 'Kerala')->firstOrFail()->id,
            ],
        ])
        ->assertJsonCount(3, 'invoice.items');
});

it('saves nothing while reading an invoice', function () {
    [$qualityController] = createInvoiceQualityController();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.parse'), ['invoice' => sampleInvoiceUpload()])
        ->assertOk();

    expect(Invoice::count())->toBe(0)
        ->and(Consignee::count())->toBe(0)
        ->and(Dimension::count())->toBe(0);
});

it('matches the line items against the sheet sizes already on record', function () {
    [$qualityController] = createInvoiceQualityController();

    $six = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);
    $nine = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 9]);

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.parse'), ['invoice' => sampleInvoiceUpload()])
        ->assertOk()
        ->assertJson([
            'invoice' => [
                'items' => [
                    ['dimension_id' => $six->id],
                    // The 8 mm size is not on record, so its line is left
                    // for the quality controller to fill in.
                    ['dimension_id' => null],
                    ['dimension_id' => $nine->id],
                ],
            ],
        ]);

    expect(Dimension::count())->toBe(2);
});

it('matches a company consignee by name case-insensitively', function () {
    [$qualityController, $company] = createInvoiceQualityController();

    $consignee = Consignee::factory()->ownedBy($company)->create(['name' => 'Cochin Steel Industries']);

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.parse'), ['invoice' => sampleInvoiceUpload()])
        ->assertOk()
        ->assertJson(['invoice' => ['consignee_id' => $consignee->id]]);

    expect(Consignee::count())->toBe(1);
});

it('matches a consignee owned by the organisation', function () {
    [$qualityController, , $organisation] = createInvoiceQualityController();

    $consignee = Consignee::factory()->ownedBy($organisation)->create(['name' => 'COCHIN STEEL INDUSTRIES']);

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.parse'), ['invoice' => sampleInvoiceUpload()])
        ->assertOk()
        ->assertJson(['invoice' => ['consignee_id' => $consignee->id]]);

    expect(Consignee::count())->toBe(1);
});

it('leaves the state unmatched for an unknown state, size and totals row', function () {
    [$qualityController] = createInvoiceQualityController();

    $upload = craftInvoicePdf([
        'Invoice No.e-Way Bill No.',
        'APB-77 999',
        'Dated',
        '7-Jul-26',
        'Consignee (Ship to)',
        'NEW TRADER',
        'SOME STREET',
        'State Name :Atlantis, Code : 99',
        'Buyer (Bill to)',
        "1SPECIAL BOARD\t1,000.00SQM10.00100.0000 SQM10 Nos44123190",
    ]);

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.parse'), ['invoice' => $upload])
        ->assertOk()
        ->assertJson([
            'invoice' => [
                'consignee_id' => null,
                'invoice_no' => 'APB-77',
                'amount' => '1000.00',
                'tax' => '0.00',
                'items' => [
                    ['dimension_id' => null, 'quantity' => 10, 'square_meter' => '100.0000', 'rate' => '10.00'],
                ],
            ],
            'consignee' => [
                'name' => 'NEW TRADER',
                'country_id' => null,
                'state_id' => null,
                'pincode' => null,
            ],
        ]);
});

it('reads a consignee block with no state line', function () {
    [$qualityController] = createInvoiceQualityController();

    $upload = craftInvoicePdf([
        'Invoice No.e-Way Bill No.',
        'APB-88 999',
        'Dated',
        '7-Jul-26',
        'Consignee (Ship to)',
        'PLAIN TRADER',
        'MAIN ROAD-683549',
        'Buyer (Bill to)',
        "1SPECIAL BOARD\t1,000.00SQM10.00100.0000 SQM10 Nos44123190",
        "Total\t+ 1,000.00100.0000 SQM10 Nos",
    ]);

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.parse'), ['invoice' => $upload])
        ->assertOk()
        ->assertJson([
            'consignee' => [
                'name' => 'PLAIN TRADER',
                'state_id' => null,
                'pincode' => '683549',
            ],
        ]);
});

it('keeps the uploaded pdf with the invoice saved from the form', function () {
    [$qualityController, $company] = createInvoiceQualityController();

    $consignee = Consignee::factory()->ownedBy($company)->create();
    $dimension = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);

    $upload = $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.parse'), ['invoice' => sampleInvoiceUpload()])
        ->assertOk()
        ->json('upload');

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.store'), [
            'upload' => $upload,
            'consignee_id' => $consignee->id,
            'date' => '2026-07-07',
            'invoice_no' => 'APB-1',
            'tax' => '18110.86',
            'items' => [
                ['dimension_id' => $dimension->id, 'quantity' => 100, 'square_meter' => '297.68', 'rate' => '90'],
            ],
        ])
        ->assertCreated();

    $invoice = Invoice::with(['consignee', 'items.dimension'])->firstOrFail();
    expect($invoice->invoice_no)->toBe('APB-1')
        ->and($invoice->path)->not->toBeNull()
        ->and($invoice->consignee?->id)->toBe($consignee->id)
        ->and($invoice->items[0]->dimension?->id)->toBe($dimension->id)
        ->and($invoice->items[0]->invoice?->id)->toBe($invoice->id);

    Storage::disk('local')->assertExists($invoice->path);
    // The PDF no longer waits to be claimed once it is kept.
    Storage::disk('local')->assertMissing(InvoiceController::PENDING_DIRECTORY.'/'.$upload);
});

it('rejects a file that is not a pdf', function () {
    [$qualityController] = createInvoiceQualityController();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.parse'), [
            'invoice' => UploadedFile::fake()->create('invoice.jpg', 100, 'image/jpeg'),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('invoice');

    expect(Invoice::count())->toBe(0);
});

it('rejects a file that cannot be read as a pdf', function () {
    [$qualityController] = createInvoiceQualityController();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.parse'), [
            'invoice' => UploadedFile::fake()->createWithContent('invoice.pdf', '%PDF-1.4 garbage'),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('invoice');
});

it('rejects a pdf without any pages', function () {
    [$qualityController] = createInvoiceQualityController();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.parse'), ['invoice' => craftPagelessPdf()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('invoice');
});

it('rejects a pdf without invoice details', function () {
    [$qualityController] = createInvoiceQualityController();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.parse'), [
            'invoice' => craftInvoicePdf(['Just some unrelated document']),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('invoice');

    expect(Invoice::count())->toBe(0);
});

it('rejects a pdf whose invoice date cannot be understood', function () {
    [$qualityController] = createInvoiceQualityController();

    $upload = craftInvoicePdf([
        'Invoice No.e-Way Bill No.',
        'APB-2 123',
        'Dated',
        '7-Jux-26',
        'Consignee (Ship to)',
        'SOME TRADER',
        'Buyer (Bill to)',
        "1SPECIAL BOARD\t1,000.00SQM10.00100.0000 SQM10 Nos44123190",
    ]);

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.parse'), ['invoice' => $upload])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('invoice');
});

it('rejects a pdf with an empty consignee block', function () {
    [$qualityController] = createInvoiceQualityController();

    $upload = craftInvoicePdf([
        'Invoice No.e-Way Bill No.',
        'APB-3 123',
        'Dated',
        '7-Jul-26',
        'Consignee (Ship to)',
        ' ',
        'Buyer (Bill to)',
        "1SPECIAL BOARD\t1,000.00SQM10.00100.0000 SQM10 Nos44123190",
    ]);

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.parse'), ['invoice' => $upload])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('invoice');
});

it('forbids quality controllers without an assigned license', function () {
    $organisation = Organisation::factory()->create();
    $qualityController = createQualityController($organisation);

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.parse'), ['invoice' => sampleInvoiceUpload()])
        ->assertForbidden();
});

it('forbids other roles from uploading invoices', function () {
    $organisation = Organisation::factory()->create();
    $organisationAdmin = createOrganisationAdmin($organisation);

    $this->actingAs($organisationAdmin)
        ->postJson(route('qc.book-keep.invoices.parse'), ['invoice' => sampleInvoiceUpload()])
        ->assertForbidden();
});

it('rejects a save naming an upload that is not waiting', function () {
    [$qualityController, $company] = createInvoiceQualityController();

    $consignee = Consignee::factory()->ownedBy($company)->create();
    $dimension = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.store'), [
            'upload' => 'nosuchfile.pdf',
            'consignee_id' => $consignee->id,
            'date' => '2026-07-07',
            'invoice_no' => 'APB-9',
            'tax' => '0',
            'items' => [
                ['dimension_id' => $dimension->id, 'quantity' => 5, 'square_meter' => '14.884', 'rate' => '100'],
            ],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('upload');

    expect(Invoice::count())->toBe(0);
});

it('rejects a save whose upload name points outside the pending directory', function () {
    [$qualityController, $company] = createInvoiceQualityController();

    $consignee = Consignee::factory()->ownedBy($company)->create();
    $dimension = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.store'), [
            'upload' => '../../../.env.pdf',
            'consignee_id' => $consignee->id,
            'date' => '2026-07-07',
            'invoice_no' => 'APB-10',
            'tax' => '0',
            'items' => [
                ['dimension_id' => $dimension->id, 'quantity' => 5, 'square_meter' => '14.884', 'rate' => '100'],
            ],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('upload');

    expect(Invoice::count())->toBe(0);
});
