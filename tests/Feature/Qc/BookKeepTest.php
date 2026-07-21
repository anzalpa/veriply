<?php

declare(strict_types=1);

use App\Models\Company;
use App\Models\Consignee;
use App\Models\Dimension;
use App\Models\Invoice;
use App\Models\License;
use App\Models\Organisation;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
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
