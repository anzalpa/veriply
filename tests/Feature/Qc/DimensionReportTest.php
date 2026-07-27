<?php

declare(strict_types=1);

use App\Models\Company;
use App\Models\Dimension;
use App\Models\DimensionReport;
use App\Models\Invoice;
use App\Models\License;
use App\Models\Organisation;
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
function createDimensionContext(): array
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
 * A valid generated row of measurements for the given sheet size.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function dimensionRow(Dimension $dimension, array $overrides = []): array
{
    return [
        'dimension_id' => $dimension->id,
        'date' => '2026-07-01',
        'length_observed' => '2441.00',
        'width_observed' => '1221.00',
        'thickness_observed_min' => '6.10',
        'thickness_observed_max' => '6.30',
        'edge_straightness_percent' => '0.08',
        'squareness_percent' => '0.06',
        'workmanship' => 'Confirm',
        'remark' => '10 samples tested',
        ...$overrides,
    ];
}

it('saves a row of measurements for every sheet size on the invoice', function () {
    [$qualityController, , $invoice] = createDimensionContext();

    $six = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);
    $nine = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 9]);

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.dimension-reports.store'), [
            'invoice_id' => $invoice->id,
            'rows' => [
                dimensionRow($six),
                dimensionRow($nine, ['thickness_observed_min' => '9.10', 'thickness_observed_max' => '9.30', 'remark' => '5 samples tested']),
            ],
        ])
        ->assertCreated()
        ->assertJsonCount(2, 'reports');

    expect(DimensionReport::count())->toBe(2);

    $report = DimensionReport::with(['invoice', 'dimension'])->firstOrFail();
    expect($report->invoice?->id)->toBe($invoice->id)
        ->and($report->dimension?->id)->toBe($six->id)
        ->and($report->date->format('Y-m-d'))->toBe('2026-07-01')
        ->and($report->length_observed)->toBe('2441.00')
        ->and($report->width_observed)->toBe('1221.00')
        ->and($report->thickness_observed_min)->toBe('6.10')
        ->and($report->thickness_observed_max)->toBe('6.30')
        ->and($report->edge_straightness_percent)->toBe('0.08')
        ->and($report->squareness_percent)->toBe('0.06')
        ->and($report->workmanship)->toBe('Confirm')
        ->and($report->remark)->toBe('10 samples tested');
});

it('replaces the previous report when it is saved again', function () {
    [$qualityController, , $invoice] = createDimensionContext();

    $six = Dimension::factory()->create(['thickness_mm' => 6]);
    $nine = Dimension::factory()->create(['thickness_mm' => 9]);

    $payload = fn (array $rows): array => ['invoice_id' => $invoice->id, 'rows' => $rows];

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.dimension-reports.store'), $payload([dimensionRow($six), dimensionRow($nine)]))
        ->assertCreated();

    // The second save drops one size and corrects the other.
    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.dimension-reports.store'), $payload([
            dimensionRow($six, ['squareness_percent' => '0.11']),
        ]))
        ->assertCreated();

    expect(DimensionReport::count())->toBe(1)
        ->and(DimensionReport::firstOrFail()->squareness_percent)->toBe('0.11')
        ->and(DimensionReport::where('dimension_id', $nine->id)->exists())->toBeFalse();
});

it('rejects a thickness range that reads high to low', function () {
    [$qualityController, , $invoice] = createDimensionContext();

    $dimension = Dimension::factory()->create();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.dimension-reports.store'), [
            'invoice_id' => $invoice->id,
            'rows' => [
                dimensionRow($dimension, ['thickness_observed_min' => '6.30', 'thickness_observed_max' => '6.10']),
            ],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('rows.0.thickness_observed_max');

    expect(DimensionReport::count())->toBe(0);
});

it('requires at least one sheet size', function () {
    [$qualityController, , $invoice] = createDimensionContext();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.dimension-reports.store'), [
            'invoice_id' => $invoice->id,
            'rows' => [],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('rows');
});

it('rejects an invoice belonging to another company', function () {
    [$qualityController] = createDimensionContext();

    $otherOrganisation = Organisation::factory()->create();
    $otherCompany = Company::factory()->for($otherOrganisation)->create();
    $otherLicense = License::factory()->for($otherCompany)->create();
    $foreignInvoice = Invoice::factory()->for($otherCompany)->for($otherLicense)->create();

    $dimension = Dimension::factory()->create();

    $this->actingAs($qualityController)
        ->postJson(route('qc.book-keep.dimension-reports.store'), [
            'invoice_id' => $foreignInvoice->id,
            'rows' => [dimensionRow($dimension)],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('invoice_id');

    expect(DimensionReport::count())->toBe(0);
});

it('forbids other roles from recording dimension reports', function () {
    [, , $invoice] = createDimensionContext();

    $organisation = Organisation::factory()->create();
    $organisationAdmin = createOrganisationAdmin($organisation);
    $dimension = Dimension::factory()->create();

    $this->actingAs($organisationAdmin)
        ->postJson(route('qc.book-keep.dimension-reports.store'), [
            'invoice_id' => $invoice->id,
            'rows' => [dimensionRow($dimension)],
        ])
        ->assertForbidden();
});
