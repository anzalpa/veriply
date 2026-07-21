<?php

declare(strict_types=1);

use App\Enums\Scale;
use App\Models\Company;
use App\Models\License;
use App\Models\Organisation;
use App\Models\Standard;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\StandardSeeder;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(StandardSeeder::class);
});

it('shows organisation admins the create license page', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('company.licenses.create', $company))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('company/licenses/Create')
            ->where('company.name', $company->name)
            ->has('standards', 2)
            ->where('standards.0.code', 'IS 303')
            ->has('scales', count(Scale::cases()))
            ->where('scales.0.label', 'Micro'));
});

it('lets organisation admins create a license', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $standard = Standard::where('code', 'IS 710')->firstOrFail();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->post(route('company.licenses.store', $company), [
            'standard_id' => $standard->id,
            'cml_number' => '1234567',
            'granted_at' => '2026-01-15',
            'valid_till' => '2027-01-14',
            'scale' => Scale::Micro->value,
            'brands' => ['Aqua Ply', 'Marine Gold'],
        ])
        ->assertRedirect(route('company.licenses.index', $company))
        ->assertToast('License created.');

    $license = License::where('cml_number', '1234567')->first();

    expect($license)->not->toBeNull()
        ->and($license->company_id)->toBe($company->id)
        ->and($license->standard_id)->toBe($standard->id)
        ->and($license->granted_at->format('Y-m-d'))->toBe('2026-01-15')
        ->and($license->expires_at->format('Y-m-d'))->toBe('2027-01-14')
        ->and($license->scale)->toBe(Scale::Micro)
        ->and($license->brands->pluck('name')->all())->toBe(['Aqua Ply', 'Marine Gold']);
});

it('lets organisation admins set the invoice number pattern on a license', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $standard = Standard::where('code', 'IS 710')->firstOrFail();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->post(route('company.licenses.store', $company), [
            'standard_id' => $standard->id,
            'cml_number' => '1234567',
            'invoice_number_pattern' => 'APB-X',
            'granted_at' => '2026-01-15',
            'valid_till' => '2027-01-14',
            'scale' => Scale::Micro->value,
        ])
        ->assertRedirect(route('company.licenses.index', $company));

    expect(License::where('cml_number', '1234567')->firstOrFail()->invoice_number_pattern)->toBe('APB-X');
});

it('lets organisation admins create a license without brands', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $standard = Standard::where('code', 'IS 303')->firstOrFail();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->post(route('company.licenses.store', $company), [
            'standard_id' => $standard->id,
            'cml_number' => '7654321',
            'granted_at' => '2026-01-15',
            'valid_till' => '2027-01-14',
            'scale' => Scale::LargeScale->value,
        ])
        ->assertRedirect(route('company.licenses.index', $company));

    expect(License::where('cml_number', '7654321')->firstOrFail()->brands()->pluck('name')->all())->toBe([]);
});

it('relates a brand back to its license', function () {
    $company = Company::factory()->create();
    $license = License::factory()->for($company)->withBrands(['Aqua Ply'])->create();

    $brand = $license->brands()->firstOrFail();

    expect($brand->name)->toBe('Aqua Ply')
        ->and($brand->license->is($license))->toBeTrue();
});

it('rejects invalid license input', function (array $overrides, string $errorField) {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $standard = Standard::where('code', 'IS 303')->firstOrFail();

    $valid = [
        'standard_id' => $standard->id,
        'cml_number' => '1234567',
        'granted_at' => '2026-01-15',
        'valid_till' => '2027-01-14',
        'scale' => Scale::Micro->value,
    ];

    $this->actingAs(createOrganisationAdmin($organisation))
        ->post(route('company.licenses.store', $company), [...$valid, ...$overrides])
        ->assertSessionHasErrors($errorField);

    expect(License::count())->toBe(0);
})->with([
    'missing standard' => [['standard_id' => null], 'standard_id'],
    'unknown standard' => [['standard_id' => 999], 'standard_id'],
    'missing cml number' => [['cml_number' => null], 'cml_number'],
    'missing granted date' => [['granted_at' => null], 'granted_at'],
    'invalid granted date format' => [['granted_at' => '15-01-2026'], 'granted_at'],
    'validity before granted date' => [['valid_till' => '2025-12-31'], 'valid_till'],
    'invalid scale' => [['scale' => 'gigantic'], 'scale'],
    'empty brand name' => [['brands' => ['']], 'brands.0'],
    'invoice pattern with multiple placeholders' => [['invoice_number_pattern' => 'APB-XX'], 'invoice_number_pattern'],
]);

it('rejects a duplicate CML number', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $standard = Standard::where('code', 'IS 303')->firstOrFail();
    License::factory()->for($company)->create(['cml_number' => '1234567']);

    $this->actingAs(createOrganisationAdmin($organisation))
        ->post(route('company.licenses.store', $company), [
            'standard_id' => $standard->id,
            'cml_number' => '1234567',
            'granted_at' => '2026-01-15',
            'valid_till' => '2027-01-14',
            'scale' => Scale::Micro->value,
        ])
        ->assertSessionHasErrors('cml_number');
});

it('forbids creating a license for a company of another organisation', function () {
    $organisation = Organisation::factory()->create();
    $foreignCompany = Company::factory()->create();
    $standard = Standard::where('code', 'IS 303')->firstOrFail();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('company.licenses.create', $foreignCompany))
        ->assertForbidden();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->post(route('company.licenses.store', $foreignCompany), [
            'standard_id' => $standard->id,
            'cml_number' => '1234567',
            'granted_at' => '2026-01-15',
            'valid_till' => '2027-01-14',
            'scale' => Scale::Micro->value,
        ])
        ->assertForbidden();
});

it('forbids quality controllers from creating licenses', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();

    $this->actingAs(createQualityController($organisation))
        ->get(route('company.licenses.create', $company))
        ->assertForbidden();
});

it('shows organisation admins the edit license page with the license prefilled', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $standard = Standard::where('code', 'IS 303')->firstOrFail();
    $license = License::factory()->for($company)->withBrands(['Aqua Ply'])->create([
        'standard_id' => $standard->id,
        'cml_number' => '1234567',
        'granted_at' => '2026-01-15',
        'expires_at' => '2027-01-14',
        'scale' => Scale::Small,
    ]);

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('company.licenses.edit', [$company, $license]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('company/licenses/Edit')
            ->where('license.id', $license->id)
            ->where('license.standard_id', $standard->id)
            ->where('license.cml_number', '1234567')
            ->where('license.granted_at', '2026-01-15')
            ->where('license.valid_till', '2027-01-14')
            ->where('license.scale', Scale::Small->value)
            ->where('license.brands', ['Aqua Ply'])
            ->has('standards', 2)
            ->has('scales', count(Scale::cases())));
});

it('lets organisation admins update a license', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $standard = Standard::where('code', 'IS 710')->firstOrFail();
    $license = License::factory()->for($company)->withBrands(['Old Brand'])->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->put(route('company.licenses.update', [$company, $license]), [
            'standard_id' => $standard->id,
            'cml_number' => '7654321',
            'granted_at' => '2026-02-01',
            'valid_till' => '2028-01-31',
            'scale' => Scale::Medium->value,
            'brands' => ['New Brand'],
        ])
        ->assertRedirect(route('company.licenses.index', $company))
        ->assertToast('License updated.');

    $license->refresh();

    expect($license->standard_id)->toBe($standard->id)
        ->and($license->cml_number)->toBe('7654321')
        ->and($license->granted_at->format('Y-m-d'))->toBe('2026-02-01')
        ->and($license->expires_at->format('Y-m-d'))->toBe('2028-01-31')
        ->and($license->scale)->toBe(Scale::Medium)
        ->and($license->brands()->pluck('name')->all())->toBe(['New Brand']);
});

it('lets a license keep its own CML number on update', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $standard = Standard::where('code', 'IS 303')->firstOrFail();
    $license = License::factory()->for($company)->create(['cml_number' => '1234567']);

    $this->actingAs(createOrganisationAdmin($organisation))
        ->put(route('company.licenses.update', [$company, $license]), [
            'standard_id' => $standard->id,
            'cml_number' => '1234567',
            'granted_at' => '2026-02-01',
            'valid_till' => '2028-01-31',
            'scale' => Scale::Micro->value,
        ])
        ->assertRedirect(route('company.licenses.index', $company))
        ->assertSessionHasNoErrors();
});

it('rejects updating a license to the CML number of another license', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $standard = Standard::where('code', 'IS 303')->firstOrFail();
    License::factory()->for($company)->create(['cml_number' => '1111111']);
    $license = License::factory()->for($company)->create(['cml_number' => '2222222']);

    $this->actingAs(createOrganisationAdmin($organisation))
        ->put(route('company.licenses.update', [$company, $license]), [
            'standard_id' => $standard->id,
            'cml_number' => '1111111',
            'granted_at' => '2026-02-01',
            'valid_till' => '2028-01-31',
            'scale' => Scale::Micro->value,
        ])
        ->assertSessionHasErrors('cml_number');
});

it('forbids updating a license of another organisation', function () {
    $organisation = Organisation::factory()->create();
    $foreignCompany = Company::factory()->create();
    $foreignLicense = License::factory()->for($foreignCompany)->create();
    $standard = Standard::where('code', 'IS 303')->firstOrFail();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('company.licenses.edit', [$foreignCompany, $foreignLicense]))
        ->assertForbidden();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->put(route('company.licenses.update', [$foreignCompany, $foreignLicense]), [
            'standard_id' => $standard->id,
            'cml_number' => '7654321',
            'granted_at' => '2026-02-01',
            'valid_till' => '2028-01-31',
            'scale' => Scale::Micro->value,
        ])
        ->assertForbidden();
});

it('returns not found when the license belongs to another company', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $otherCompany = Company::factory()->for($organisation)->create();
    $license = License::factory()->for($otherCompany)->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('company.licenses.edit', [$company, $license]))
        ->assertNotFound();
});

it('lists licenses with their CML number and standard code', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $standard = Standard::where('code', 'IS 710')->firstOrFail();
    License::factory()->for($company)->create([
        'standard_id' => $standard->id,
        'cml_number' => '9999999',
    ]);

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('company.licenses.index', $company))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('company/licenses/Index')
            ->where('licenses.0.cml_number', '9999999')
            ->where('licenses.0.standard', 'IS 710'));
});

it('shows the license room with the standard as the switcher context', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $standard = Standard::where('code', 'IS 710')->firstOrFail();
    $license = License::factory()->for($company)->create([
        'standard_id' => $standard->id,
        'cml_number' => '9999999',
    ]);
    License::factory()->for($company)->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('company.licenses.show', [$company, $license]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('company/licenses/Show')
            ->where('license.id', $license->id)
            ->where('license.standard', 'IS 710')
            ->where('license.standard_name', 'Marine Plywood')
            ->where('license.cml_number', '9999999')
            ->has('licenses', 2)
            ->has('companies', 1));
});

it('returns not found when showing a license of another company', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $otherCompany = Company::factory()->for($organisation)->create();
    $license = License::factory()->for($otherCompany)->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('company.licenses.show', [$company, $license]))
        ->assertNotFound();
});

it('forbids showing a license of another organisation', function () {
    $organisation = Organisation::factory()->create();
    $foreignCompany = Company::factory()->create();
    $foreignLicense = License::factory()->for($foreignCompany)->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('company.licenses.show', [$foreignCompany, $foreignLicense]))
        ->assertForbidden();
});

it('renders license-scoped reports within the license room', function (string $routeName, string $component) {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $standard = Standard::where('code', 'IS 710')->firstOrFail();
    $license = License::factory()->for($company)->create(['standard_id' => $standard->id]);

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route($routeName, [$company, $license]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component($component)
            ->where('license.id', $license->id)
            ->where('license.standard', 'IS 710')
            ->where('company.id', $company->id)
            ->has('licenses', 1)
            ->has('companies', 1));
})->with([
    'resin' => ['company.licenses.reports.resin', 'reports/Resin'],
    'quality' => ['company.licenses.reports.quality', 'reports/Quality'],
    'product' => ['company.licenses.reports.product', 'reports/Product'],
]);

it('returns not found for a license-scoped report of another company', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $otherCompany = Company::factory()->for($organisation)->create();
    $license = License::factory()->for($otherCompany)->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('company.licenses.reports.resin', [$company, $license]))
        ->assertNotFound();
});

it('forbids a license-scoped report of another organisation', function () {
    $organisation = Organisation::factory()->create();
    $foreignCompany = Company::factory()->create();
    $foreignLicense = License::factory()->for($foreignCompany)->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('company.licenses.reports.resin', [$foreignCompany, $foreignLicense]))
        ->assertForbidden();
});
