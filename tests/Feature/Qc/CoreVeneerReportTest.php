<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\License;
use App\Models\Species;
use App\Models\Organisation;
use App\Models\CoreVeneerReport;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

/**
 * Create a quality controller with a company, a license and an invoice.
 *
 * @return array{0: User, 1: Company, 2: Invoice}
 */
function createCoreVeneerContext(): array
{
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $qualityController->update(['company_id' => $company->id]);
    $license = License::factory()->for($company)->assignedTo($qualityController)->create();
    $invoice = Invoice::factory()->for($company)->for($license)->create();

    return [$qualityController, $company, $invoice];
}

/**
 * A valid generated payload for the given invoice.
 *
 * @return array<string, mixed>
 */
function coreVeneerPayload(Invoice $invoice, array $overrides = []): array
{
    return [
        'invoice_id' => $invoice->id,
        'species_id' => null,
        'date' => '2026-07-01',
        'thickness' => '1.60',
        'thickness_observed' => '1.62',
        'moisture_content' => '9.0',
        ...$overrides,
    ];
}

it('stores a passing core veneer report', function () {
    [$qualityController, $company, $invoice] = createCoreVeneerContext();
    $species = Species::factory()->for($company)->create(['position' => 1]);

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.core-veneer-reports.store'), coreVeneerPayload($invoice, [
            'species_id' => $species->id,
        ]))
        ->assertCreated()
        ->assertJson(['report' => ['passed' => true]]);

    $report = CoreVeneerReport::with(['invoice', 'species'])->firstOrFail();
    expect($report->invoice_id)->toBe($invoice->id)
        ->and($report->invoice->id)->toBe($invoice->id)
        ->and($report->species->id)->toBe($species->id)
        ->and($report->date->format('Y-m-d'))->toBe('2026-07-01')
        ->and($report->thickness)->toBe('1.60')
        ->and($report->thickness_observed)->toBe('1.62')
        ->and($report->moisture_content)->toBe('9.00')
        ->and($report->passed)->toBeTrue();
});

it('marks the report as failed when a value is out of range', function (array $overrides) {
    [$qualityController, , $invoice] = createCoreVeneerContext();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.core-veneer-reports.store'), coreVeneerPayload($invoice, $overrides))
        ->assertCreated()
        ->assertJson(['report' => ['passed' => false]]);

    expect(CoreVeneerReport::firstOrFail()->passed)->toBeFalse();
})->with([
    'thickness off spec' => [['thickness' => '1.70']],
    'observed too low' => [['thickness_observed' => '1.60']],
    'observed too high' => [['thickness_observed' => '1.64']],
    'moisture too low' => [['moisture_content' => '7.9']],
    'moisture too high' => [['moisture_content' => '10.1']],
]);

it('replaces the existing report for the same invoice', function () {
    [$qualityController, , $invoice] = createCoreVeneerContext();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.core-veneer-reports.store'), coreVeneerPayload($invoice))
        ->assertCreated();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.core-veneer-reports.store'), coreVeneerPayload($invoice, [
            'moisture_content' => '9.5',
        ]))
        ->assertCreated();

    expect(CoreVeneerReport::where('invoice_id', $invoice->id)->count())->toBe(1)
        ->and(CoreVeneerReport::firstOrFail()->moisture_content)->toBe('9.50');
});

it('rejects an invoice from another company', function () {
    [$qualityController] = createCoreVeneerContext();
    $foreignInvoice = Invoice::factory()->create();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.core-veneer-reports.store'), coreVeneerPayload($foreignInvoice))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('invoice_id');
});

it('rejects a species from another company', function () {
    [$qualityController, , $invoice] = createCoreVeneerContext();
    $foreignSpecies = Species::factory()->create(['position' => 1]);

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.core-veneer-reports.store'), coreVeneerPayload($invoice, [
            'species_id' => $foreignSpecies->id,
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('species_id');
});

it('forbids quality controllers without a company', function () {
    $organisation = Organisation::factory()->create();
    $qualityController = createQualityController($organisation);
    $invoice = Invoice::factory()->create();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.core-veneer-reports.store'), coreVeneerPayload($invoice))
        ->assertForbidden();
});
