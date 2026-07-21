<?php

declare(strict_types=1);

use App\Models\Organisation;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('sends organisation admins from the dashboard to their company home', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('dashboard'))
        ->assertRedirect(route('organisation.companies.index'));
});

it('shows the generic dashboard to users without the organisation admin role', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Dashboard'));
});

it('shows the generic dashboard to admins visiting the dashboard directly', function () {
    $this->actingAs(createAdmin())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Dashboard'));
});

it('falls back to the generic dashboard for an organisation admin without an organisation', function () {
    $organisationAdmin = createOrganisationAdmin(Organisation::factory()->create());
    $organisationAdmin->update(['organisation_id' => null]);

    $this->actingAs($organisationAdmin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Dashboard'));
});
