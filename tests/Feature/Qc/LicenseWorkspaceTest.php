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

it('shows quality controllers their license and company as one workspace', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $standard = Standard::where('code', 'IS 710')->firstOrFail();
    $qualityController = createQualityController($organisation);
    $license = License::factory()->for($company)->assignedTo($qualityController)->withBrands(['Aqua Ply'])->create([
        'standard_id' => $standard->id,
        'cml_number' => '1234567',
        'granted_at' => '2026-01-15',
        'expires_at' => '2027-01-14',
        'scale' => Scale::Micro,
    ]);

    $this->actingAs($qualityController)
        ->get(route('qc.licenses.show', $license))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('qc/licenses/Show')
            ->where('license.standard', 'IS 710')
            ->where('license.cml_number', '1234567')
            ->where('license.granted_at', '2026-01-15')
            ->where('license.expires_at', '2027-01-14')
            ->where('license.scale', 'Micro')
            ->where('license.brands', ['Aqua Ply'])
            ->where('company.name', $company->name));
});

it('shares the assigned licenses and companies on every page for quality controllers', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $standard = Standard::where('code', 'IS 303')->firstOrFail();
    $qualityController = createQualityController($organisation);
    License::factory()->for($company)->assignedTo($qualityController)->create([
        'standard_id' => $standard->id,
    ]);

    $this->actingAs($qualityController)
        ->get(route('reports.resin'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('auth.qcContext.licenses.0.standard', 'IS 303')
            ->where('auth.qcContext.licenses.0.company.name', $company->name)
            ->where('auth.qcContext.companies.0.name', $company->name));
});

it('does not share a quality controller context with other roles', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('organisation.companies.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('auth.qcContext', null));
});

it('forbids quality controllers from viewing a license not assigned to them', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $unassignedLicense = License::factory()->for($company)->create();

    $this->actingAs($qualityController)
        ->get(route('qc.licenses.show', $unassignedLicense))
        ->assertForbidden();
});

it('forbids other roles from the quality controller workspace', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $license = License::factory()->for($company)->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('qc.licenses.show', $license))
        ->assertForbidden();
});

it('redirects guests from the quality controller workspace to the login page', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $license = License::factory()->for($company)->create();

    $this->get(route('qc.licenses.show', $license))
        ->assertRedirect(route('login'));
});
