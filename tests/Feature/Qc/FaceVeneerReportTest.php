<?php

declare(strict_types=1);

use App\Enums\SupplierType;
use App\Models\Company;
use App\Models\FaceVeneerReport;
use App\Models\Invoice;
use App\Models\License;
use App\Models\Organisation;
use App\Models\Species;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

/**
 * Create a quality controller with a company, a license and an invoice.
 *
 * @return array{0: User, 1: Company, 2: Invoice}
 */
function createFaceVeneerContext(): array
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
function faceVeneerPayload(Invoice $invoice, array $overrides = []): array
{
    return [
        'invoice_id' => $invoice->id,
        'supplier_id' => null,
        'species_id' => null,
        'date' => '2026-07-01',
        'thickness' => '0.30',
        'thickness_observed' => '0.30',
        'moisture_content' => '9.0',
        ...$overrides,
    ];
}

it('stores a passing face veneer report with its supplier and species', function () {
    [$qualityController, $company, $invoice] = createFaceVeneerContext();
    $supplier = Supplier::factory()->ownedBy($company)->create(['type' => SupplierType::FaceVeneer]);
    $species = Species::factory()->for($company)->faceVeneer()->create(['position' => 1]);

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.face-veneer-reports.store'), faceVeneerPayload($invoice, [
            'supplier_id' => $supplier->id,
            'species_id' => $species->id,
        ]))
        ->assertCreated()
        ->assertJson(['report' => ['passed' => true]]);

    $report = FaceVeneerReport::with(['invoice', 'supplier', 'species'])->firstOrFail();
    expect($report->invoice->id)->toBe($invoice->id)
        ->and($report->supplier->id)->toBe($supplier->id)
        ->and($report->species->id)->toBe($species->id)
        ->and($report->date->format('Y-m-d'))->toBe('2026-07-01')
        ->and($report->thickness)->toBe('0.30')
        ->and($report->thickness_observed)->toBe('0.30')
        ->and($report->moisture_content)->toBe('9.00')
        ->and($report->passed)->toBeTrue();
});

it('marks the report as failed when a value is out of range', function (array $overrides) {
    [$qualityController, , $invoice] = createFaceVeneerContext();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.face-veneer-reports.store'), faceVeneerPayload($invoice, $overrides))
        ->assertCreated()
        ->assertJson(['report' => ['passed' => false]]);

    expect(FaceVeneerReport::firstOrFail()->passed)->toBeFalse();
})->with([
    'thickness off spec' => [['thickness' => '0.40']],
    'observed too low' => [['thickness_observed' => '0.28']],
    'observed too high' => [['thickness_observed' => '0.32']],
    'moisture too low' => [['moisture_content' => '7.9']],
    'moisture too high' => [['moisture_content' => '10.1']],
]);

it('replaces the existing report for the same invoice', function () {
    [$qualityController, , $invoice] = createFaceVeneerContext();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.face-veneer-reports.store'), faceVeneerPayload($invoice))
        ->assertCreated();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.face-veneer-reports.store'), faceVeneerPayload($invoice, [
            'moisture_content' => '9.5',
        ]))
        ->assertCreated();

    expect(FaceVeneerReport::where('invoice_id', $invoice->id)->count())->toBe(1)
        ->and(FaceVeneerReport::firstOrFail()->moisture_content)->toBe('9.50');
});

it('rejects an invoice from another company', function () {
    [$qualityController] = createFaceVeneerContext();
    $foreignInvoice = Invoice::factory()->create();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.face-veneer-reports.store'), faceVeneerPayload($foreignInvoice))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('invoice_id');
});

it('rejects a core veneer species for a face veneer report', function () {
    [$qualityController, $company, $invoice] = createFaceVeneerContext();
    $coreSpecies = Species::factory()->for($company)->create(['position' => 1]);

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.face-veneer-reports.store'), faceVeneerPayload($invoice, [
            'species_id' => $coreSpecies->id,
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('species_id');
});

it('rejects a resin supplier for a face veneer report', function () {
    [$qualityController, $company, $invoice] = createFaceVeneerContext();
    $resinSupplier = Supplier::factory()->ownedBy($company)->create(['type' => SupplierType::Resin]);

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.face-veneer-reports.store'), faceVeneerPayload($invoice, [
            'supplier_id' => $resinSupplier->id,
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('supplier_id');
});

it('forbids quality controllers without a company', function () {
    $organisation = Organisation::factory()->create();
    $qualityController = createQualityController($organisation);
    $invoice = Invoice::factory()->create();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.face-veneer-reports.store'), faceVeneerPayload($invoice))
        ->assertForbidden();
});
