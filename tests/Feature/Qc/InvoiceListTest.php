<?php

declare(strict_types=1);

use App\Models\BendingClass;
use App\Models\Company;
use App\Models\Consignee;
use App\Models\CoreVeneerReport;
use App\Models\Dimension;
use App\Models\DimensionReport;
use App\Models\FaceVeneerReport;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\License;
use App\Models\Organisation;
use App\Models\ProductionReport;
use App\Models\Species;
use App\Models\StaticBendingReport;
use App\Models\Supplier;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

/**
 * Create a quality controller attached to a company with an assigned
 * license, which every invoice below is recorded against.
 *
 * @return array{0: App\Models\User, 1: Company, 2: License}
 */
function createInvoiceListQualityController(): array
{
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $qualityController->update(['company_id' => $company->id]);
    $license = License::factory()->for($company)->assignedTo($qualityController)->create();

    return [$qualityController, $company, $license];
}

it('lists the invoices of the license newest first', function () {
    [$qualityController, $company, $license] = createInvoiceListQualityController();
    $consignee = Consignee::factory()->ownedBy($company)->create(['name' => 'Beta Traders']);

    Invoice::factory()->for($license)->for($company)->for($consignee)->create([
        'invoice_no' => 'APB-1',
        'date' => '2026-07-01',
    ]);
    Invoice::factory()->for($license)->for($company)->for($consignee)->create([
        'invoice_no' => 'APB-2',
        'date' => '2026-07-20',
    ]);

    $this->actingAs($qualityController)
        ->get(route('qc.invoices.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('qc/invoices/Index')
            ->has('invoices.data', 2)
            ->where('invoices.data.0.invoice_no', 'APB-2')
            ->where('invoices.data.1.invoice_no', 'APB-1')
            ->where('invoices.data.0.consignee', 'Beta Traders')
            ->where('invoices.total', 2));
});

it('leaves out the invoices of another license', function () {
    [$qualityController, $company, $license] = createInvoiceListQualityController();

    Invoice::factory()->for($license)->for($company)->create(['invoice_no' => 'MINE-1']);
    Invoice::factory()->create(['invoice_no' => 'THEIRS-1']);

    $this->actingAs($qualityController)
        ->get(route('qc.invoices.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('invoices.data', 1)
            ->where('invoices.data.0.invoice_no', 'MINE-1'));
});

it('narrows the invoice list to part of an invoice number', function () {
    [$qualityController, $company, $license] = createInvoiceListQualityController();

    Invoice::factory()->for($license)->for($company)->create(['invoice_no' => 'APB-101']);
    Invoice::factory()->for($license)->for($company)->create(['invoice_no' => 'XYZ-900']);

    $this->actingAs($qualityController)
        ->get(route('qc.invoices.index', ['invoice_no' => 'apb']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('invoices.data', 1)
            ->where('invoices.data.0.invoice_no', 'APB-101')
            ->where('filters.invoice_no', 'apb'));
});

it('narrows the invoice list to one consignee', function () {
    [$qualityController, $company, $license] = createInvoiceListQualityController();
    $wanted = Consignee::factory()->ownedBy($company)->create(['name' => 'Alpha Mills']);
    $other = Consignee::factory()->ownedBy($company)->create(['name' => 'Beta Traders']);

    Invoice::factory()->for($license)->for($company)->for($wanted)->create(['invoice_no' => 'ALPHA-1']);
    Invoice::factory()->for($license)->for($company)->for($other)->create(['invoice_no' => 'BETA-1']);

    $this->actingAs($qualityController)
        ->get(route('qc.invoices.index', ['consignee_id' => $wanted->id]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('invoices.data', 1)
            ->where('invoices.data.0.invoice_no', 'ALPHA-1')
            ->where('filters.consignee_id', $wanted->id));
});

it('narrows the invoice list to one invoice date', function () {
    [$qualityController, $company, $license] = createInvoiceListQualityController();

    Invoice::factory()->for($license)->for($company)->create(['invoice_no' => 'EARLY', 'date' => '2026-07-09']);
    Invoice::factory()->for($license)->for($company)->create(['invoice_no' => 'WANTED', 'date' => '2026-07-10']);
    Invoice::factory()->for($license)->for($company)->create(['invoice_no' => 'LATE', 'date' => '2026-07-11']);

    $this->actingAs($qualityController)
        ->get(route('qc.invoices.index', ['date' => '2026-07-10']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('invoices.data', 1)
            ->where('invoices.data.0.invoice_no', 'WANTED')
            ->where('filters.date', '2026-07-10'));
});

it('reads a cleared filter as no filter at all', function () {
    [$qualityController, $company, $license] = createInvoiceListQualityController();

    Invoice::factory()->for($license)->for($company)->create(['invoice_no' => 'APB-1']);

    $this->actingAs($qualityController)
        ->get(route('qc.invoices.index', ['invoice_no' => '', 'consignee_id' => '', 'date' => '']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('invoices.data', 1)
            ->where('filters.invoice_no', null)
            ->where('filters.consignee_id', null)
            ->where('filters.date', null));
});

it('rejects an invoice date filter that is not a date', function () {
    [$qualityController] = createInvoiceListQualityController();

    $this->actingAs($qualityController)
        ->get(route('qc.invoices.index', ['date' => 'not-a-date']))
        ->assertSessionHasErrors('date');
});

it('offers every consignee of the company and its organisation', function () {
    [$qualityController, $company, $license] = createInvoiceListQualityController();
    $organisation = $company->organisation()->firstOrFail();
    $invoiced = Consignee::factory()->ownedBy($company)->create(['name' => 'Alpha Mills']);
    Consignee::factory()->ownedBy($company)->create(['name' => 'Never Invoiced']);
    Consignee::factory()->ownedBy($organisation)->create(['name' => 'Beta Traders']);

    Invoice::factory()->for($license)->for($company)->for($invoiced)->create();

    $this->actingAs($qualityController)
        ->get(route('qc.invoices.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('consignees', 3)
            ->where('consignees.0.name', 'Alpha Mills')
            ->where('consignees.1.name', 'Beta Traders')
            ->where('consignees.2.name', 'Never Invoiced'));
});

it('splits the invoice list into pages of fifteen', function () {
    [$qualityController, $company, $license] = createInvoiceListQualityController();

    Invoice::factory()->count(16)->for($license)->for($company)->create();

    $this->actingAs($qualityController)
        ->get(route('qc.invoices.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('invoices.data', 15)
            ->where('invoices.last_page', 2));

    $this->actingAs($qualityController)
        ->get(route('qc.invoices.index', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('invoices.data', 1)
            ->where('invoices.current_page', 2));
});

it('forbids the invoice list to a quality controller with no license', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $qualityController->update(['company_id' => $company->id]);

    $this->actingAs($qualityController)
        ->get(route('qc.invoices.index'))
        ->assertForbidden();
});

it('forbids the invoice list to other roles', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('qc.invoices.index'))
        ->assertForbidden();
});

it('shows an invoice with every report recorded against it', function () {
    [$qualityController, $company, $license] = createInvoiceListQualityController();
    $consignee = Consignee::factory()->ownedBy($company)->create(['name' => 'Alpha Mills']);
    $dimension = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);
    $bendingClass = BendingClass::factory()->create(['name' => 'Bending Class 30']);
    $coreSpecies = Species::factory()->for($company)->create(['name' => 'Gurjan']);
    $faceSpecies = Species::factory()->for($company)->faceVeneer()->create(['name' => 'Teak']);
    $supplier = Supplier::factory()->ownedBy($company)->create(['name' => 'Veneer Co']);

    $invoice = Invoice::factory()->for($license)->for($company)->for($consignee)->create([
        'invoice_no' => 'APB-101',
        'date' => '2026-07-10',
    ]);

    InvoiceItem::factory()->for($invoice)->for($dimension)->create(['quantity' => 100]);
    ProductionReport::factory()->for($invoice)->for($license)->for($bendingClass)->for($faceSpecies, 'species')->create();
    CoreVeneerReport::factory()->for($invoice)->for($coreSpecies, 'species')->create();
    FaceVeneerReport::factory()->for($invoice)->for($faceSpecies, 'species')->for($supplier)->create();
    DimensionReport::factory()->for($invoice)->for($dimension)->create();
    StaticBendingReport::factory()->for($invoice)->for($license)->for($bendingClass)->for($dimension)->create();

    $this->actingAs($qualityController)
        ->get(route('qc.invoices.show', $invoice))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('qc/invoices/Show')
            ->where('invoice.invoice_no', 'APB-101')
            ->where('invoice.date', '2026-07-10')
            ->where('invoice.consignee_id', $consignee->id)
            ->has('invoice.items', 1)
            ->has('dimensionRows', 1)
            ->where('staticBending.bending_class_id', $bendingClass->id)
            ->where('recorded.production', true)
            ->where('recorded.coreVeneer', true)
            ->where('recorded.faceVeneer', true)
            ->where('recorded.dimension', true)
            ->where('recorded.staticBending', true)
            // The lookup lists carry only what the invoice refers to.
            ->where('consignees.0.name', 'Alpha Mills')
            ->where('dimensions.0.label', '2440 × 1220 × 6 mm')
            ->where('bendingClasses.0.name', 'Bending Class 30')
            ->where('coreVeneerSpecies.0.name', 'Gurjan')
            ->where('faceVeneerSuppliers.0.name', 'Veneer Co'));
});

it('says which reports an invoice does not carry yet', function () {
    [$qualityController, $company, $license] = createInvoiceListQualityController();

    $invoice = Invoice::factory()->for($license)->for($company)->create(['invoice_no' => 'APB-102']);

    $this->actingAs($qualityController)
        ->get(route('qc.invoices.show', $invoice))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('recorded.production', false)
            ->where('recorded.coreVeneer', false)
            ->where('recorded.faceVeneer', false)
            ->where('recorded.dimension', false)
            ->where('recorded.staticBending', false)
            ->where('production.date', '')
            ->has('dimensionRows', 0)
            ->has('bendingClasses', 0));
});

it('steps from an invoice to the ones either side of it', function () {
    [$qualityController, $company, $license] = createInvoiceListQualityController();

    $newer = Invoice::factory()->for($license)->for($company)->create(['invoice_no' => 'NEWER', 'date' => '2026-07-20']);
    $middle = Invoice::factory()->for($license)->for($company)->create(['invoice_no' => 'MIDDLE', 'date' => '2026-07-10']);
    $older = Invoice::factory()->for($license)->for($company)->create(['invoice_no' => 'OLDER', 'date' => '2026-07-01']);

    // The list reads newest first, so previous is the newer invoice.
    $this->actingAs($qualityController)
        ->get(route('qc.invoices.show', $middle))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('previous.invoice_no', 'NEWER')
            ->where('previous.url', route('qc.invoices.show', $newer))
            ->where('next.invoice_no', 'OLDER')
            ->where('next.url', route('qc.invoices.show', $older))
            ->where('filterSummary', []));
});

it('offers no step beyond either end of the invoice list', function () {
    [$qualityController, $company, $license] = createInvoiceListQualityController();

    $newest = Invoice::factory()->for($license)->for($company)->create(['date' => '2026-07-20']);
    $oldest = Invoice::factory()->for($license)->for($company)->create(['date' => '2026-07-01']);

    $this->actingAs($qualityController)
        ->get(route('qc.invoices.show', $newest))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('previous', null)
            ->where('next.invoice_no', $oldest->invoice_no));

    $this->actingAs($qualityController)
        ->get(route('qc.invoices.show', $oldest))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('previous.invoice_no', $newest->invoice_no)
            ->where('next', null));
});

it('separates invoices of the same date by the order they were entered', function () {
    [$qualityController, $company, $license] = createInvoiceListQualityController();

    $first = Invoice::factory()->for($license)->for($company)->create(['invoice_no' => 'FIRST', 'date' => '2026-07-10']);
    $second = Invoice::factory()->for($license)->for($company)->create(['invoice_no' => 'SECOND', 'date' => '2026-07-10']);

    // The one entered last sits at the top, so it has no previous.
    $this->actingAs($qualityController)
        ->get(route('qc.invoices.show', $second))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('previous', null)
            ->where('next.invoice_no', 'FIRST'));

    $this->actingAs($qualityController)
        ->get(route('qc.invoices.show', $first))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('previous.invoice_no', 'SECOND')
            ->where('next', null));
});

it('steps only through the invoices the filters leave', function () {
    [$qualityController, $company, $license] = createInvoiceListQualityController();
    $wanted = Consignee::factory()->ownedBy($company)->create(['name' => 'Alpha Mills']);
    $other = Consignee::factory()->ownedBy($company)->create(['name' => 'Beta Traders']);

    Invoice::factory()->for($license)->for($company)->for($wanted)->create(['invoice_no' => 'ALPHA-1', 'date' => '2026-07-20']);
    $middle = Invoice::factory()->for($license)->for($company)->for($wanted)->create(['invoice_no' => 'ALPHA-2', 'date' => '2026-07-10']);
    // Sits between the two above by date, but a different consignee.
    Invoice::factory()->for($license)->for($company)->for($other)->create(['invoice_no' => 'BETA-1', 'date' => '2026-07-15']);
    Invoice::factory()->for($license)->for($company)->for($wanted)->create(['invoice_no' => 'ALPHA-3', 'date' => '2026-07-01']);

    $this->actingAs($qualityController)
        ->get(route('qc.invoices.show', [$middle, 'consignee_id' => $wanted->id]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            // Not BETA-1, which the filter leaves out.
            ->where('previous.invoice_no', 'ALPHA-1')
            ->where('next.invoice_no', 'ALPHA-3')
            // The filter travels on, so the stepping keeps working.
            ->where('previous.url', fn (string $url): bool => str_contains($url, 'consignee_id='.$wanted->id))
            ->where('filterSummary', ['Consignee is Alpha Mills'])
            ->where('listUrl', fn (string $url): bool => str_contains($url, 'consignee_id='.$wanted->id)));
});

it('words every filter in force on the invoice page', function () {
    [$qualityController, $company, $license] = createInvoiceListQualityController();
    $consignee = Consignee::factory()->ownedBy($company)->create(['name' => 'Alpha Mills']);

    $invoice = Invoice::factory()->for($license)->for($company)->for($consignee)->create([
        'invoice_no' => 'APB-101',
        'date' => '2026-07-10',
    ]);

    $this->actingAs($qualityController)
        ->get(route('qc.invoices.show', [
            $invoice,
            'invoice_no' => 'APB',
            'consignee_id' => $consignee->id,
            'date' => '2026-07-10',
        ]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('filterSummary', [
                'Number contains "APB"',
                'Consignee is Alpha Mills',
                'Dated 2026-07-10',
            ]));
});

it('carries the filters from the list into every invoice link', function () {
    [$qualityController, $company, $license] = createInvoiceListQualityController();

    Invoice::factory()->for($license)->for($company)->create(['invoice_no' => 'APB-101']);

    $this->actingAs($qualityController)
        ->get(route('qc.invoices.index', ['invoice_no' => 'APB']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('invoices.data.0.url', fn (string $url): bool => str_contains($url, 'invoice_no=APB')));
});

it('forbids opening an invoice of another license', function () {
    [$qualityController] = createInvoiceListQualityController();

    $invoice = Invoice::factory()->create();

    $this->actingAs($qualityController)
        ->get(route('qc.invoices.show', $invoice))
        ->assertForbidden();
});
