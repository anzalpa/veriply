<?php

declare(strict_types=1);

use App\Enums\Scale;
use App\Models\Company;
use App\Models\License;
use App\Enums\ChipColor;
use App\Models\Standard;
use App\Models\BendingClass;
use App\Models\Organisation;
use Database\Seeders\StandardSeeder;
use Inertia\Testing\AssertableInertia;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('lets organisation admins give their organisation a color', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->put(route('organisation.settings.update'), [
            'name' => $organisation->name,
            'color' => ChipColor::Purple->value,
        ])
        ->assertRedirect(route('organisation.settings.edit'));

    expect($organisation->refresh()->color)->toBe(ChipColor::Purple);
});

it('shows the organisation color on the settings page', function () {
    $organisation = Organisation::factory()->create(['color' => ChipColor::Teal]);

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('organisation.settings.edit'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('organisation/settings/General')
            ->where('organisation.color', ChipColor::Teal->value));
});

it('rejects a color outside the palette', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->put(route('organisation.settings.update'), ['name' => 'Renamed', 'color' => 'chartreuse'])
        ->assertSessionHasErrors('color');
});

it('shares the organisation color with every page', function () {
    $organisation = Organisation::factory()->create(['color' => ChipColor::Amber]);

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('organisation.companies.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('auth.organisation.color', ChipColor::Amber->value));
});

it('lets organisation admins give a company a color when creating it', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->post(route('organisation.companies.store'), [
            'name' => 'Coloured Company',
            'color' => ChipColor::Green->value,
        ])
        ->assertRedirect(route('organisation.companies.index'));

    expect(Company::where('name', 'Coloured Company')->firstOrFail()->color)->toBe(ChipColor::Green);
});

it('lets organisation admins change a company color', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create(['color' => ChipColor::Green]);

    $this->actingAs(createOrganisationAdmin($organisation))
        ->put(route('organisation.companies.update', $company), [
            'name' => $company->name,
            'color' => ChipColor::Pink->value,
        ])
        ->assertRedirect(route('organisation.companies.index'));

    expect($company->refresh()->color)->toBe(ChipColor::Pink);
});

it('lets organisation admins change a company color from company settings', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->put(route('company.settings.update', $company), [
            'name' => $company->name,
            'color' => ChipColor::Indigo->value,
            'working_days' => [1, 2, 3, 4, 5],
        ])
        ->assertRedirect(route('company.settings.edit', $company));

    expect($company->refresh()->color)->toBe(ChipColor::Indigo);
});

it('clears a company color when none is picked', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create(['color' => ChipColor::Red]);

    $this->actingAs(createOrganisationAdmin($organisation))
        ->put(route('company.settings.update', $company), [
            'name' => $company->name,
            'working_days' => [1, 2, 3, 4, 5],
        ])
        ->assertRedirect(route('company.settings.edit', $company));

    expect($company->refresh()->color)->toBeNull();
});

it('sends the company colors to the header switcher', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create(['color' => ChipColor::Slate]);

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('company.licenses.index', $company))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('company.color', ChipColor::Slate->value)
            ->where('companies.0.color', ChipColor::Slate->value));
});

it('lets organisation admins give a license a color', function () {
    $this->seed(StandardSeeder::class);

    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $standard = Standard::where('code', 'IS 710')->firstOrFail();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->post(route('company.licenses.store', $company), [
            'standard_id' => $standard->id,
            'cml_number' => '7654321',
            'granted_at' => '2026-01-15',
            'valid_till' => '2027-01-14',
            'scale' => Scale::Micro->value,
            'color' => ChipColor::Orange->value,
        ])
        ->assertRedirect(route('company.licenses.index', $company));

    expect(License::where('cml_number', '7654321')->firstOrFail()->color)->toBe(ChipColor::Orange);
});

it('sends the license colors to the license room', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $license = License::factory()->for($company)->create(['color' => ChipColor::Blue]);

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('company.licenses.show', ['company' => $company, 'license' => $license]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('license.color', ChipColor::Blue->value)
            ->where('licenses.0.color', ChipColor::Blue->value));
});

it('shows the license color on the edit page', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $license = License::factory()->for($company)->create(['color' => ChipColor::Blue]);

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('company.licenses.edit', ['company' => $company, 'license' => $license]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('license.color', ChipColor::Blue->value));
});

it('shares the quality controller license and company colors', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create(['color' => ChipColor::Purple]);
    $qualityController = createQualityController($organisation);
    $license = License::factory()
        ->for($company)
        ->assignedTo($qualityController)
        ->create(['color' => ChipColor::Red]);

    $this->actingAs($qualityController)
        ->get(route('qc.licenses.show', $license))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('license.color', ChipColor::Red->value)
            ->where('company.color', ChipColor::Purple->value)
            ->where('auth.qcContext.licenses.0.color', ChipColor::Red->value)
            ->where('auth.qcContext.companies.0.color', ChipColor::Purple->value));
});

it('lets quality controllers give their license a color', function () {
    $this->seed(StandardSeeder::class);

    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $license = License::factory()->for($company)->assignedTo($qualityController)->create();
    $standard = Standard::where('code', 'IS 710')->firstOrFail();
    $bendingClass = BendingClass::factory()->create();

    $this->actingAs($qualityController)
        ->put(route('qc.licenses.update', $license), [
            'standard_id' => $standard->id,
            'bending_class_id' => $bendingClass->id,
            'cml_number' => $license->cml_number,
            'granted_at' => '2026-01-15',
            'valid_till' => '2027-01-14',
            'scale' => Scale::Micro->value,
            'color' => ChipColor::Teal->value,
        ])
        ->assertRedirect(route('settings.general'));

    expect($license->refresh()->color)->toBe(ChipColor::Teal);
});

it('shows the license color on the quality controller settings page', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    License::factory()->for($company)->assignedTo($qualityController)->create(['color' => ChipColor::Pink]);

    $this->actingAs($qualityController)
        ->get(route('settings.general'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('license.color', ChipColor::Pink->value));
});
