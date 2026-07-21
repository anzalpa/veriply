<?php

declare(strict_types=1);

use App\Models\Company;
use App\Models\Consignee;
use App\Models\Country;
use App\Models\Dimension;
use App\Models\District;
use App\Models\Invoice;
use App\Models\License;
use App\Models\Organisation;
use App\Models\State;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

/**
 * Create a quality controller attached to a company with an assigned
 * license.
 *
 * @return array{0: User, 1: Company, 2: Organisation, 3: License}
 */
function createManualInvoiceQualityController(): array
{
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $qualityController->update(['company_id' => $company->id]);
    $license = License::factory()->for($company)->assignedTo($qualityController)->create();

    return [$qualityController, $company, $organisation, $license];
}

it('saves a manual invoice with computed square meters and amounts', function () {
    [$qualityController, $company, , $license] = createManualInvoiceQualityController();

    $consignee = Consignee::factory()->ownedBy($company)->create();
    $large = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);
    $small = Dimension::factory()->create(['length_mm' => 1840, 'width_mm' => 920, 'thickness_mm' => 12]);

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.store'), [
            'consignee_id' => $consignee->id,
            'date' => '2026-07-18',
            'invoice_no' => 'APB-55',
            'tax' => '1000',
            'items' => [
                ['dimension_id' => $large->id, 'quantity' => 100, 'square_meter' => '297.68', 'rate' => '90'],
                ['dimension_id' => $small->id, 'quantity' => 10, 'square_meter' => '16.928', 'rate' => '50'],
            ],
        ])
        ->assertCreated()
        ->assertJson(['invoice' => ['invoice_no' => 'APB-55']]);

    $invoice = Invoice::with('items')->firstOrFail();
    expect($invoice->license_id)->toBe($license->id)
        ->and($invoice->company_id)->toBe($company->id)
        ->and($invoice->consignee_id)->toBe($consignee->id)
        ->and($invoice->date->format('Y-m-d'))->toBe('2026-07-18')
        ->and($invoice->quantity)->toBe(110)
        ->and($invoice->square_meter)->toBe('314.6080')
        ->and($invoice->amount)->toBe('27637.60')
        ->and($invoice->tax)->toBe('1000.00')
        ->and($invoice->grand_total)->toBe('28638.00')
        ->and($invoice->path)->toBeNull()
        ->and($invoice->items)->toHaveCount(2)
        ->and($invoice->items[0]->square_meter)->toBe('297.6800')
        ->and($invoice->items[0]->amount)->toBe('26791.20')
        ->and($invoice->items[1]->square_meter)->toBe('16.9280')
        ->and($invoice->items[1]->amount)->toBe('846.40');
});

it('accepts a consignee owned by the organisation', function () {
    [$qualityController, , $organisation] = createManualInvoiceQualityController();

    $consignee = Consignee::factory()->ownedBy($organisation)->create();
    $dimension = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.store'), [
            'consignee_id' => $consignee->id,
            'date' => '2026-07-18',
            'invoice_no' => 'APB-56',
            'tax' => '0',
            'items' => [
                ['dimension_id' => $dimension->id, 'quantity' => 5, 'square_meter' => '14.884', 'rate' => '100'],
            ],
        ])
        ->assertCreated();

    expect(Invoice::firstOrFail()->consignee_id)->toBe($consignee->id);
});

it('rejects a consignee that belongs to another company', function () {
    [$qualityController] = createManualInvoiceQualityController();

    $foreignConsignee = Consignee::factory()->create();
    $dimension = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.store'), [
            'consignee_id' => $foreignConsignee->id,
            'date' => '2026-07-18',
            'invoice_no' => 'APB-57',
            'tax' => '0',
            'items' => [
                ['dimension_id' => $dimension->id, 'quantity' => 5, 'square_meter' => '14.884', 'rate' => '100'],
            ],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('consignee_id');

    expect(Invoice::count())->toBe(0);
});

it('requires at least one line item', function () {
    [$qualityController, $company] = createManualInvoiceQualityController();

    $consignee = Consignee::factory()->ownedBy($company)->create();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.store'), [
            'consignee_id' => $consignee->id,
            'date' => '2026-07-18',
            'invoice_no' => 'APB-58',
            'tax' => '0',
            'items' => [],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('items');
});

it('forbids manual entry for quality controllers without a license', function () {
    $organisation = Organisation::factory()->create();
    $qualityController = createQualityController($organisation);

    $consignee = Consignee::factory()->create();
    $dimension = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.invoices.store'), [
            'consignee_id' => $consignee->id,
            'date' => '2026-07-18',
            'invoice_no' => 'APB-59',
            'tax' => '0',
            'items' => [['dimension_id' => $dimension->id, 'quantity' => 1, 'square_meter' => '2.9768', 'rate' => '1']],
        ])
        ->assertForbidden();
});

it('creates a company consignee from the book keep modal', function () {
    [$qualityController, $company] = createManualInvoiceQualityController();

    $country = Country::factory()->create();
    $state = State::factory()->for($country)->create();
    $district = District::factory()->for($state)->create();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.consignees.store'), [
            'name' => 'FRESH TRADERS',
            'address' => '12 Mill Road',
            'country_id' => $country->id,
            'state_id' => $state->id,
            'district_id' => $district->id,
            'city' => 'Perumbavoor',
            'pincode' => '683542',
            'telephone' => null,
            'mobile' => '9800000000',
            'email' => 'fresh@example.com',
        ])
        ->assertCreated()
        ->assertJson(['consignee' => ['name' => 'FRESH TRADERS']]);

    $consignee = Consignee::firstOrFail();
    expect($consignee->owner_type)->toBe($company->getMorphClass())
        ->and($consignee->owner_id)->toBe($company->id)
        ->and($consignee->city)->toBe('Perumbavoor');
});

it('validates the consignee created from the book keep modal', function () {
    [$qualityController] = createManualInvoiceQualityController();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.consignees.store'), ['name' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'address', 'country_id']);
});

it('forbids consignee creation for quality controllers without a company', function () {
    $organisation = Organisation::factory()->create();
    $qualityController = createQualityController($organisation);

    $country = Country::factory()->create();
    $state = State::factory()->for($country)->create();
    $district = District::factory()->for($state)->create();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.consignees.store'), [
            'name' => 'FRESH TRADERS',
            'address' => '12 Mill Road',
            'country_id' => $country->id,
            'state_id' => $state->id,
            'district_id' => $district->id,
            'city' => 'Perumbavoor',
            'pincode' => '683542',
        ])
        ->assertForbidden();
});
