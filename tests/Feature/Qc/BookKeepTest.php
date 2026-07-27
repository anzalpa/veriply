<?php

declare(strict_types=1);

use App\Http\Controllers\Qc\InvoiceController;
use App\Models\BendingClass;
use App\Models\Company;
use App\Models\Consignee;
use App\Models\CoreVeneerReport;
use App\Models\Dimension;
use App\Models\DimensionReport;
use App\Models\FaceVeneerReport;
use App\Models\Invoice;
use App\Models\License;
use App\Models\Organisation;
use App\Models\ProductionReport;
use App\Models\Standard;
use App\Models\StaticBendingReport;
use Database\Seeders\BendingClassSeeder;
use Database\Seeders\DimensionToleranceSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StandardSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(BendingClassSeeder::class);
});

/**
 * Create a quality controller with a company and an assigned license.
 *
 * @return array{0: App\Models\User, 1: License}
 */
function createBookKeepQualityController(?string $pattern = null): array
{
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $qualityController->update(['company_id' => $company->id]);
    $license = License::factory()->for($company)->assignedTo($qualityController)->create([
        'invoice_number_pattern' => $pattern,
    ]);

    return [$qualityController, $license];
}

it('shows quality controllers the book keep page', function () {
    $organisation = Organisation::factory()->create();
    $qualityController = createQualityController($organisation);

    $this->actingAs($qualityController)
        ->get(route('qc.book-keep.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('qc/book-keep/Index')
            ->has('consignees', 0)
            ->has('dimensions')
            ->has('countries'));
});

it('shares the company and organisation consignees sorted by name', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $qualityController->update(['company_id' => $company->id]);

    Consignee::factory()->ownedBy($company)->create(['name' => 'Beta Traders']);
    Consignee::factory()->ownedBy($organisation)->create(['name' => 'alpha Mills']);
    Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);

    $this->actingAs($qualityController)
        ->get(route('qc.book-keep.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('qc/book-keep/Index')
            ->has('consignees', 2)
            ->where('consignees.0.name', 'alpha Mills')
            ->where('consignees.1.name', 'Beta Traders')
            ->where('dimensions.0.label', '2440 × 1220 × 6 mm'));
});

it('shares the company working days, species and suppliers for generating reports', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create(['working_days' => [1, 2, 3, 4, 5]]);
    $qualityController = createQualityController($organisation);
    $qualityController->update(['company_id' => $company->id]);

    App\Models\Species::factory()->for($company)->create(['name' => 'Gurjan', 'position' => 2]);
    App\Models\Species::factory()->for($company)->create(['name' => 'Rubberwood', 'position' => 1]);
    App\Models\Species::factory()->for($company)->faceVeneer()->create(['name' => 'Teak', 'position' => 1]);
    App\Models\Supplier::factory()->ownedBy($company)->create([
        'name' => 'Veneer Co',
        'type' => App\Enums\SupplierType::FaceVeneer,
    ]);
    App\Models\Supplier::factory()->ownedBy($company)->create([
        'name' => 'Resin Co',
        'type' => App\Enums\SupplierType::Resin,
    ]);

    $this->actingAs($qualityController)
        ->get(route('qc.book-keep.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('workingDays', [1, 2, 3, 4, 5])
            ->has('coreVeneerSpecies', 2)
            ->where('coreVeneerSpecies.0.name', 'Rubberwood')
            ->has('faceVeneerSpecies', 1)
            ->where('faceVeneerSpecies.0.name', 'Teak')
            ->has('faceVeneerSuppliers', 1)
            ->where('faceVeneerSuppliers.0.name', 'Veneer Co'));
});

it('shares the bending class of the license for the static bending step', function () {
    [$qualityController, $license] = createBookKeepQualityController();
    $bendingClass = BendingClass::query()->where('name', 'Bending Class 40')->firstOrFail();
    $license->update(['bending_class_id' => $bendingClass->id]);

    $this->actingAs($qualityController)
        ->get(route('qc.book-keep.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('licenseBendingClassId', $bendingClass->id)
            ->has('bendingClasses', 5));
});

it('shares no next invoice number when the license has no pattern', function () {
    [$qualityController] = createBookKeepQualityController();

    $this->actingAs($qualityController)
        ->get(route('qc.book-keep.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('nextInvoiceNumber', null));
});

it('suggests the first invoice number from the pattern when none exist', function () {
    [$qualityController] = createBookKeepQualityController('APB-X');

    $this->actingAs($qualityController)
        ->get(route('qc.book-keep.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('nextInvoiceNumber', 'APB-1'));
});

it('suggests the next invoice number after the highest one used', function () {
    [$qualityController, $license] = createBookKeepQualityController('APB-X');

    Invoice::factory()->for($license)->create(['invoice_no' => 'APB-3']);
    Invoice::factory()->for($license)->create(['invoice_no' => 'APB-11']);
    // A number from a different pattern is ignored.
    Invoice::factory()->for($license)->create(['invoice_no' => 'XYZ-99']);

    $this->actingAs($qualityController)
        ->get(route('qc.book-keep.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('nextInvoiceNumber', 'APB-12'));
});

it('only counts invoices of the current license for numbering', function () {
    [$qualityController, $license] = createBookKeepQualityController('APB-X');

    Invoice::factory()->for($license)->create(['invoice_no' => 'APB-2']);
    // Another license's invoice must not affect this one's next number.
    $otherLicense = License::factory()->create(['invoice_number_pattern' => 'APB-X']);
    Invoice::factory()->for($otherLicense)->create(['invoice_no' => 'APB-50']);

    $this->actingAs($qualityController)
        ->get(route('qc.book-keep.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('nextInvoiceNumber', 'APB-3'));
});

it('forbids other roles from the book keep page', function () {
    $organisation = Organisation::factory()->create();
    $organisationAdmin = createOrganisationAdmin($organisation);

    $this->actingAs($organisationAdmin)
        ->get(route('qc.book-keep.index'))
        ->assertForbidden();
});

it('redirects guests to the login page', function () {
    $this->get(route('qc.book-keep.index'))
        ->assertRedirect(route('login'));
});

/**
 * A whole book keep entry: the invoice and each report tied to it.
 *
 * @return array<string, mixed>
 */
function bookKeepPayload(Consignee $consignee, Dimension $dimension, array $overrides = []): array
{
    return [
        'invoice' => [
            'upload' => null,
            'consignee_id' => $consignee->id,
            'date' => '2026-07-08',
            'invoice_no' => 'APB-101',
            'tax' => '1800.00',
            'items' => [[
                'dimension_id' => $dimension->id,
                'quantity' => 100,
                'square_meter' => '297.6800',
                'rate' => '100.00',
            ]],
        ],
        'core_veneer' => [
            'species_id' => null,
            'date' => '2026-07-01',
            'thickness' => '1.60',
            'thickness_observed' => '1.62',
            'moisture_content' => '9.0',
        ],
        'face_veneer' => [
            'supplier_id' => null,
            'species_id' => null,
            'date' => '2026-07-01',
            'thickness' => '0.30',
            'thickness_observed' => '0.30',
            'moisture_content' => '9.0',
        ],
        'static_bending' => [
            'dimension_id' => $dimension->id,
            // Chosen on the step, prefilled from the license. The values
            // below sit just over what this class asks for.
            'bending_class_id' => BendingClass::query()->where('name', 'Bending Class 30')->value('id'),
            'moe_along_average' => '3300.00',
            'moe_along_minimum' => '2750.00',
            'moe_across_average' => '3250.00',
            'moe_across_minimum' => '2730.00',
            'mor_along_average' => '33.00',
            'mor_along_minimum' => '27.50',
            'mor_across_average' => '32.50',
            'mor_across_minimum' => '27.30',
        ],
        'production' => [
            'species_id' => null,
            'bending_class_id' => null,
            'date' => '2026-07-01',
            'moisture_content' => '9.0',
        ],
        'dimension_rows' => [[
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
        ]],
        ...$overrides,
    ];
}

it('saves the invoice and every report of a book keep entry together', function () {
    [$qualityController, $license] = createBookKeepQualityController();
    $company = $license->company;
    $consignee = Consignee::factory()->ownedBy($company)->create();
    $dimension = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);

    $this->actingAs($qualityController)
        ->post(route('qc.book-keep.store'), bookKeepPayload($consignee, $dimension))
        ->assertRedirect(route('qc.book-keep.index'))
        ->assertToast('Book keep entry saved.');

    $invoice = Invoice::firstOrFail();

    $coreVeneer = CoreVeneerReport::where('invoice_id', $invoice->id)->firstOrFail();
    $faceVeneer = FaceVeneerReport::where('invoice_id', $invoice->id)->firstOrFail();

    expect($invoice->invoice_no)->toBe('APB-101')
        ->and($invoice->items()->count())->toBe(1)
        ->and(DimensionReport::where('invoice_id', $invoice->id)->count())->toBe(1)
        // Passing values in, passing remarks out.
        ->and($coreVeneer->passed)->toBeTrue()
        ->and($faceVeneer->passed)->toBeTrue();

    $staticBending = StaticBendingReport::where('invoice_id', $invoice->id)->firstOrFail();

    expect($staticBending->dimension_id)->toBe($dimension->id)
        ->and($staticBending->license_id)->toBe($license->id)
        // The class chosen on the step, not one read off the values.
        ->and($staticBending->bendingClass->name)->toBe('Bending Class 30');
});

it('records the production report of an entry against its license', function () {
    [$qualityController, $license] = createBookKeepQualityController();
    $license->company()->update(['name' => 'Afnitha Ply Boards']);
    $license->update([
        'standard_id' => Standard::factory()->create(['code' => 'IS 303'])->id,
        'bending_class_id' => BendingClass::query()->firstOrFail()->id,
    ]);
    $consignee = Consignee::factory()->ownedBy($license->company)->create();
    $dimension = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);
    $species = App\Models\Species::factory()->for($license->company)->faceVeneer()->create(['name' => 'Teak']);

    $payload = bookKeepPayload($consignee, $dimension);
    $payload['production']['species_id'] = $species->id;
    // The class the report is graded at, prefilled from the license.
    $payload['production']['bending_class_id'] = $license->bending_class_id;

    $this->actingAs($qualityController)
        ->post(route('qc.book-keep.store'), $payload)
        ->assertRedirect(route('qc.book-keep.index'));

    $production = ProductionReport::firstOrFail();

    expect($production->control_unit)->toBe('APB/01')
        ->and($production->sequence)->toBe(1)
        ->and($production->license->id)->toBe($license->id)
        ->and($production->invoice->invoice_no)->toBe('APB-101')
        ->and($production->species->name)->toBe('Teak')
        ->and($production->bendingClass->id)->toBe($license->bending_class_id)
        ->and($production->construction)->toBe('As per IS 303')
        ->and($production->core_species)->toBe('Hardwood')
        ->and($production->adhesive_constituent)->toBe('MR Resin')
        ->and($production->date->toDateString())->toBe('2026-07-01')
        // Every plywood sold on the invoice is inspected, none rejected.
        ->and($production->inspected)->toBe(100)
        ->and($production->passed)->toBe(100)
        ->and($production->rejected)->toBe(0)
        ->and($production->glue_adhesion_passed)->toBeTrue()
        ->and($production->squareness_passed)->toBeTrue()
        ->and($production->bending_class_id)->toBe($license->bending_class_id);
});

it('hands out the next control unit number per license', function () {
    [$qualityController, $license] = createBookKeepQualityController();
    $license->company()->update(['name' => 'Afnitha Ply Boards']);
    $consignee = Consignee::factory()->ownedBy($license->company)->create();
    $dimension = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);

    ProductionReport::factory()->for($license)->create(['sequence' => 4]);
    // Another license's numbering must not affect this one.
    ProductionReport::factory()->for(License::factory())->create(['sequence' => 40]);

    $this->actingAs($qualityController)
        ->get(route('qc.book-keep.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('production.control_unit', 'APB/05')
            ->where('production.core_species', 'Hardwood')
            ->where('production.formaldehyde_content', 'E1'));

    $this->actingAs($qualityController)
        ->post(route('qc.book-keep.store'), bookKeepPayload($consignee, $dimension))
        ->assertRedirect(route('qc.book-keep.index'));

    expect(ProductionReport::where('license_id', $license->id)->latest('id')->firstOrFail()->control_unit)
        ->toBe('APB/05');
});

it('states the construction against IS 303 when the license names no standard', function () {
    [$qualityController, $license] = createBookKeepQualityController();
    $license->update(['standard_id' => null]);
    $consignee = Consignee::factory()->ownedBy($license->company)->create();
    $dimension = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);

    $this->actingAs($qualityController)
        ->post(route('qc.book-keep.store'), bookKeepPayload($consignee, $dimension))
        ->assertRedirect(route('qc.book-keep.index'));

    expect(ProductionReport::firstOrFail()->construction)->toBe('As per IS 303');
});

it('records a static bending report at the class chosen on its step', function () {
    [$qualityController, $license] = createBookKeepQualityController();
    $consignee = Consignee::factory()->ownedBy($license->company)->create();
    $dimension = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);

    $payload = bookKeepPayload($consignee, $dimension);
    // The values sit at Bending Class 30, but the step names class 50,
    // and the class named is the one recorded.
    $payload['static_bending']['bending_class_id'] = BendingClass::query()
        ->where('name', 'Bending Class 50')
        ->value('id');

    $this->actingAs($qualityController)
        ->post(route('qc.book-keep.store'), $payload)
        ->assertRedirect(route('qc.book-keep.index'));

    expect(StaticBendingReport::firstOrFail()->bendingClass->name)->toBe('Bending Class 50');
});

it('records a static bending report at its class even when the values fall short', function () {
    [$qualityController, $license] = createBookKeepQualityController();
    $consignee = Consignee::factory()->ownedBy($license->company)->create();
    $dimension = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);

    $payload = bookKeepPayload($consignee, $dimension);
    // Under even Bending Class 10, which no longer moves the class the
    // report is recorded at.
    $payload['static_bending'] = [
        ...$payload['static_bending'],
        'moe_along_average' => '100.00',
        'moe_along_minimum' => '90.00',
        'moe_across_average' => '100.00',
        'moe_across_minimum' => '90.00',
        'mor_along_average' => '1.00',
        'mor_along_minimum' => '0.90',
        'mor_across_average' => '1.00',
        'mor_across_minimum' => '0.90',
    ];

    $this->actingAs($qualityController)
        ->post(route('qc.book-keep.store'), $payload)
        ->assertRedirect(route('qc.book-keep.index'));

    expect(StaticBendingReport::firstOrFail()->bendingClass->name)->toBe('Bending Class 30');
});

it('ties the static bending report to the entry invoice and the size tested', function () {
    [$qualityController, $license] = createBookKeepQualityController();
    $consignee = Consignee::factory()->ownedBy($license->company)->create();
    $dimension = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);

    $this->actingAs($qualityController)
        ->post(route('qc.book-keep.store'), bookKeepPayload($consignee, $dimension))
        ->assertRedirect(route('qc.book-keep.index'));

    $report = StaticBendingReport::firstOrFail();

    expect($report->invoice->invoice_no)->toBe('APB-101')
        ->and($report->dimension->id)->toBe($dimension->id);
});

it('rejects a book keep entry whose static bending report names no bending class', function () {
    [$qualityController, $license] = createBookKeepQualityController();
    $consignee = Consignee::factory()->ownedBy($license->company)->create();
    $dimension = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);

    $payload = bookKeepPayload($consignee, $dimension);
    $payload['static_bending']['bending_class_id'] = '';

    $this->actingAs($qualityController)
        ->post(route('qc.book-keep.store'), $payload)
        ->assertSessionHasErrors('static_bending.bending_class_id');

    expect(Invoice::count())->toBe(0);
});

it('rejects a book keep entry whose static bending report names no size', function () {
    [$qualityController, $license] = createBookKeepQualityController();
    $consignee = Consignee::factory()->ownedBy($license->company)->create();
    $dimension = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);

    $payload = bookKeepPayload($consignee, $dimension);
    $payload['static_bending']['dimension_id'] = '';

    $this->actingAs($qualityController)
        ->post(route('qc.book-keep.store'), $payload)
        ->assertSessionHasErrors('static_bending.dimension_id');

    expect(Invoice::count())->toBe(0);
});

it('writes nothing when part of a book keep entry is rejected', function () {
    [$qualityController, $license] = createBookKeepQualityController();
    $consignee = Consignee::factory()->ownedBy($license->company)->create();
    $dimension = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);

    $payload = bookKeepPayload($consignee, $dimension);
    $payload['core_veneer']['date'] = '';

    $this->actingAs($qualityController)
        ->post(route('qc.book-keep.store'), $payload)
        ->assertSessionHasErrors('core_veneer.date');

    expect(Invoice::count())->toBe(0);
});

it('rejects a book keep entry with no line items', function () {
    [$qualityController, $license] = createBookKeepQualityController();
    $consignee = Consignee::factory()->ownedBy($license->company)->create();
    $dimension = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);

    $payload = bookKeepPayload($consignee, $dimension);
    $payload['invoice']['items'] = [];

    $this->actingAs($qualityController)
        ->post(route('qc.book-keep.store'), $payload)
        ->assertSessionHasErrors('invoice.items');

    expect(Invoice::count())->toBe(0);
});

it('forbids other roles from saving a book keep entry', function () {
    $organisation = Organisation::factory()->create();
    $admin = createOrganisationAdmin($organisation);

    $this->actingAs($admin)
        ->post(route('qc.book-keep.store'), [])
        ->assertForbidden();
});

it('keeps the uploaded PDF with the invoice when the entry is saved', function () {
    Storage::fake('local');

    [$qualityController, $license] = createBookKeepQualityController();
    $consignee = Consignee::factory()->ownedBy($license->company)->create();
    $dimension = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);

    Storage::put(InvoiceController::PENDING_DIRECTORY.'/pending123.pdf', '%PDF-1.4');

    $payload = bookKeepPayload($consignee, $dimension);
    $payload['invoice']['upload'] = 'pending123.pdf';

    $this->actingAs($qualityController)
        ->post(route('qc.book-keep.store'), $payload)
        ->assertRedirect(route('qc.book-keep.index'));

    expect(Invoice::firstOrFail()->path)->toBe('invoices/pending123.pdf');
    Storage::assertExists('invoices/pending123.pdf');
    Storage::assertMissing(InvoiceController::PENDING_DIRECTORY.'/pending123.pdf');
});

it('rejects a book keep entry naming an upload that is not waiting', function () {
    Storage::fake('local');

    [$qualityController, $license] = createBookKeepQualityController();
    $consignee = Consignee::factory()->ownedBy($license->company)->create();
    $dimension = Dimension::factory()->create(['length_mm' => 2440, 'width_mm' => 1220, 'thickness_mm' => 6]);

    $payload = bookKeepPayload($consignee, $dimension);
    $payload['invoice']['upload'] = 'nosuchfile.pdf';

    $this->actingAs($qualityController)
        ->post(route('qc.book-keep.store'), $payload)
        ->assertSessionHasErrors('invoice.upload');

    expect(Invoice::count())->toBe(0);
});

it('sends the tolerance table of the license standard to the book keep page', function () {
    $this->seed(StandardSeeder::class);
    $this->seed(DimensionToleranceSeeder::class);

    [$qualityController, $license] = createBookKeepQualityController();
    $license->update(['standard_id' => Standard::where('code', 'IS 303')->value('id')]);

    $this->actingAs($qualityController)
        ->get(route('qc.book-keep.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('dimensionTolerances', 6)
            ->where('dimensionTolerances.0.attribute', 'length')
            ->where('dimensionTolerances.0.lower', -3)
            ->where('dimensionTolerances.0.upper', 6)
            ->where('dimensionTolerances.0.unit', 'mm')
            ->etc());
});

it('sends no tolerances when the license has no standard', function () {
    $this->seed(StandardSeeder::class);
    $this->seed(DimensionToleranceSeeder::class);

    [$qualityController, $license] = createBookKeepQualityController();
    $license->update(['standard_id' => null]);

    $this->actingAs($qualityController)
        ->get(route('qc.book-keep.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->has('dimensionTolerances', 0));
});
