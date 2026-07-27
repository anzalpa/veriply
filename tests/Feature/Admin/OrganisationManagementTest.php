<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Models\User;
use App\Models\Company;
use App\Models\Organisation;
use Inertia\Testing\AssertableInertia;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('redirects admins to the organisations index after login', function () {
    $admin = createAdmin();

    $this->post(route('login'), [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertRedirect(route('admin.organisations.index'));
});

it('redirects non-admins to the dashboard after login', function () {
    $organisationAdmin = createOrganisationAdmin(Organisation::factory()->create());

    $this->post(route('login'), [
        'email' => $organisationAdmin->email,
        'password' => 'password',
    ])->assertRedirect(config('fortify.home'));
});

it('shows the organisations index to admins', function () {
    Organisation::factory()->count(2)->create();

    $this->actingAs(createAdmin())
        ->get(route('admin.organisations.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/organisations/Index')
            ->has('organisations', 2));
});

it('shows the create organisation page to admins', function () {
    $this->actingAs(createAdmin())
        ->get(route('admin.organisations.create'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/organisations/Create'));
});

it('lets admins create an organisation', function () {
    $this->actingAs(createAdmin())
        ->post(route('admin.organisations.store'), ['name' => 'Acme Group'])
        ->assertRedirect(route('admin.organisations.index'))
        ->assertToast('Organisation created.');

    expect(Organisation::where('name', 'Acme Group')->exists())->toBeTrue();
});

it('validates the organisation name when creating', function () {
    $this->actingAs(createAdmin())
        ->from(route('admin.organisations.create'))
        ->post(route('admin.organisations.store'), ['name' => ''])
        ->assertRedirect(route('admin.organisations.create'))
        ->assertSessionHasErrors('name');
});

it('shows the organisation detail page', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createAdmin())
        ->get(route('admin.organisations.show', $organisation))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/organisations/Show')
            ->where('organisation.name', $organisation->name));
});

it('shows the edit organisation page', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createAdmin())
        ->get(route('admin.organisations.edit', $organisation))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/organisations/Edit')
            ->where('organisation.name', $organisation->name));
});

it('lets admins update an organisation', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createAdmin())
        ->put(route('admin.organisations.update', $organisation), ['name' => 'Renamed Org'])
        ->assertRedirect(route('admin.organisations.index'))
        ->assertToast('Organisation updated.');

    expect($organisation->refresh()->name)->toBe('Renamed Org');
});

it('lets admins delete an organisation', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createAdmin())
        ->delete(route('admin.organisations.destroy', $organisation))
        ->assertRedirect(route('admin.organisations.index'))
        ->assertToast('Organisation deleted.');

    expect(Organisation::whereKey($organisation->id)->exists())->toBeFalse();
});

it('shows the companies of an organisation', function () {
    $organisation = Organisation::factory()->create();
    Company::factory()->count(2)->for($organisation)->create();
    Company::factory()->create();

    $this->actingAs(createAdmin())
        ->get(route('admin.organisations.companies.index', $organisation))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/organisations/companies/Index')
            ->has('companies', 2));
});

it('lets admins create a company under an organisation', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createAdmin())
        ->post(route('admin.organisations.companies.store', $organisation), [
            'name' => 'Acme Plastics',
        ])
        ->assertRedirect(route('admin.organisations.companies.index', $organisation))
        ->assertToast('Company created.');

    expect($organisation->companies()->where('name', 'Acme Plastics')->exists())->toBeTrue();
});

it('redirects back when a company is created with the stay flag', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createAdmin())
        ->from(route('admin.organisations.users.create', $organisation))
        ->post(route('admin.organisations.companies.store', $organisation), [
            'name' => 'Inline Company',
            'stay' => true,
        ])
        ->assertRedirect(route('admin.organisations.users.create', $organisation));

    expect($organisation->companies()->where('name', 'Inline Company')->exists())->toBeTrue();
});

it('shows organisation users with their role and company', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $qualityController->update(['company_id' => $company->id]);
    createOrganisationAdmin($organisation);

    $this->actingAs(createAdmin())
        ->get(route('admin.organisations.users.index', $organisation))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/organisations/users/Index')
            ->has('users', 2)
            ->where('users.0.role', Role::OrganisationAdmin->value)
            ->where('users.1.role', Role::QualityController->value)
            ->where('users.1.company', $company->name));
});

it('lets admins create an organisation admin without a company', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createAdmin())
        ->post(route('admin.organisations.users.store', $organisation), [
            'name' => 'New User',
            'email' => 'new-user@example.com',
            'password' => 'password',
            'role' => Role::OrganisationAdmin->value,
        ])
        ->assertRedirect(route('admin.organisations.users.index', $organisation));

    $user = User::where('email', 'new-user@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->organisation_id)->toBe($organisation->id)
        ->and($user->company_id)->toBeNull()
        ->and($user->hasRole(Role::OrganisationAdmin->value))->toBeTrue();
});

it('lets admins create a quality controller attached to a company', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();

    $this->actingAs(createAdmin())
        ->post(route('admin.organisations.users.store', $organisation), [
            'name' => 'New QC',
            'email' => 'new-qc@example.com',
            'password' => 'password',
            'role' => Role::QualityController->value,
            'company_id' => $company->id,
        ])
        ->assertRedirect(route('admin.organisations.users.index', $organisation))
        ->assertToast('User created.');

    $user = User::where('email', 'new-qc@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->company_id)->toBe($company->id)
        ->and($user->hasRole(Role::QualityController->value))->toBeTrue();
});

it('rejects a quality controller without a company', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createAdmin())
        ->post(route('admin.organisations.users.store', $organisation), [
            'name' => 'New QC',
            'email' => 'new-qc@example.com',
            'password' => 'password',
            'role' => Role::QualityController->value,
        ])
        ->assertSessionHasErrors('company_id');

    expect(User::where('email', 'new-qc@example.com')->exists())->toBeFalse();
});

it('rejects a quality controller with a company from another organisation', function () {
    $organisation = Organisation::factory()->create();
    $foreignCompany = Company::factory()->create();

    $this->actingAs(createAdmin())
        ->post(route('admin.organisations.users.store', $organisation), [
            'name' => 'New QC',
            'email' => 'new-qc@example.com',
            'password' => 'password',
            'role' => Role::QualityController->value,
            'company_id' => $foreignCompany->id,
        ])
        ->assertSessionHasErrors('company_id');
});

it('rejects an organisation user with a duplicate email', function () {
    $organisation = Organisation::factory()->create();
    $existingUser = User::factory()->create();

    $this->actingAs(createAdmin())
        ->post(route('admin.organisations.users.store', $organisation), [
            'name' => 'Org Admin',
            'email' => $existingUser->email,
            'password' => 'password',
            'role' => Role::OrganisationAdmin->value,
        ])
        ->assertSessionHasErrors('email');
});

it('rejects an organisation user with an invalid role', function (string $role) {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createAdmin())
        ->post(route('admin.organisations.users.store', $organisation), [
            'name' => 'Sneaky User',
            'email' => 'sneaky@example.com',
            'password' => 'password',
            'role' => $role,
        ])
        ->assertSessionHasErrors('role');

    expect(User::where('email', 'sneaky@example.com')->exists())->toBeFalse();
})->with([Role::Admin->value, 'nonexistent-role']);

it('forbids non-admins from the admin area', function (string $roleFactory) {
    $organisation = Organisation::factory()->create();

    $user = match ($roleFactory) {
        'organisation-admin' => createOrganisationAdmin($organisation),
        'quality-controller' => createQualityController($organisation),
        'no-role' => User::factory()->create(),
    };

    $this->actingAs($user)
        ->get(route('admin.organisations.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('admin.organisations.store'), ['name' => 'Intruder Org'])
        ->assertForbidden();
})->with(['organisation-admin', 'quality-controller', 'no-role']);

it('redirects guests to the login page', function () {
    $this->get(route('admin.organisations.index'))
        ->assertRedirect(route('login'));
});

it('shows the create company page for an organisation', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createAdmin())
        ->get(route('admin.organisations.companies.create', $organisation))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/organisations/companies/Create')
            ->where('organisation.id', $organisation->id));
});

it('shows the create user page for an organisation', function () {
    $organisation = Organisation::factory()->create();
    Company::factory()->count(2)->for($organisation)->create();

    $this->actingAs(createAdmin())
        ->get(route('admin.organisations.users.create', $organisation))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/organisations/users/Create')
            ->has('companies', 2));
});
