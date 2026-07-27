<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Models\User;
use App\Models\Company;
use App\Models\License;
use App\Models\Organisation;
use Inertia\Testing\AssertableInertia;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('shows organisation admins their general settings page', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('organisation.settings.edit'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('organisation/settings/General')
            ->where('organisation.name', $organisation->name));
});

it('lets organisation admins update their organisation name', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->put(route('organisation.settings.update'), ['name' => 'Renamed Organisation'])
        ->assertRedirect(route('organisation.settings.edit'))
        ->assertToast('Organisation updated.');

    expect($organisation->refresh()->name)->toBe('Renamed Organisation');
});

it('shows organisation admins only their own companies', function () {
    $organisation = Organisation::factory()->create();
    Company::factory()->count(2)->for($organisation)->create();
    Company::factory()->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('organisation.companies.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('organisation/companies/Index')
            ->has('companies', 2));
});

it('shows organisation admins a company licenses page', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    License::factory()->for($company)->count(2)->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('company.licenses.index', $company))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('company/licenses/Index')
            ->where('company.name', $company->name)
            ->has('companies', 1)
            ->has('licenses', 2));
});

it('forbids organisation admins from viewing a company of another organisation', function () {
    $organisation = Organisation::factory()->create();
    $foreignCompany = Company::factory()->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('company.licenses.index', $foreignCompany))
        ->assertForbidden();
});

it('shows organisation admins the company settings page', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('company.settings.edit', $company))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('company/settings/General')
            ->where('company.name', $company->name));
});

it('lets organisation admins update a company name from company settings', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->put(route('company.settings.update', $company), [
            'name' => 'Renamed Company',
            'working_days' => [1, 2, 3, 4, 5, 6],
        ])
        ->assertRedirect(route('company.settings.edit', $company))
        ->assertToast('Company updated.');

    expect($company->refresh()->name)->toBe('Renamed Company');
});

it('forbids updating a company of another organisation from company settings', function () {
    $organisation = Organisation::factory()->create();
    $foreignCompany = Company::factory()->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->put(route('company.settings.update', $foreignCompany), [
            'name' => 'Hijacked',
            'working_days' => [1, 2, 3, 4, 5, 6],
        ])
        ->assertForbidden();

    expect($foreignCompany->refresh()->name)->not->toBe('Hijacked');
});

it('lets organisation admins create a company', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->post(route('organisation.companies.store'), ['name' => 'My Company'])
        ->assertRedirect(route('organisation.companies.index'))
        ->assertToast('Company created.');

    expect($organisation->companies()->where('name', 'My Company')->exists())->toBeTrue();
});

it('redirects back when an organisation admin creates a company with the stay flag', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->from(route('organisation.users.create'))
        ->post(route('organisation.companies.store'), [
            'name' => 'Inline Company',
            'stay' => true,
        ])
        ->assertRedirect(route('organisation.users.create'));

    expect($organisation->companies()->where('name', 'Inline Company')->exists())->toBeTrue();
});

it('shows organisation admins the edit company page', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('organisation.companies.edit', $company))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('organisation/companies/Edit')
            ->where('company.name', $company->name));
});

it('lets organisation admins update a company', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->put(route('organisation.companies.update', $company), ['name' => 'Renamed Company'])
        ->assertRedirect(route('organisation.companies.index'))
        ->assertToast('Company updated.');

    expect($company->refresh()->name)->toBe('Renamed Company');
});

it('forbids editing a company of another organisation', function () {
    $organisation = Organisation::factory()->create();
    $foreignCompany = Company::factory()->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('organisation.companies.edit', $foreignCompany))
        ->assertForbidden();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->put(route('organisation.companies.update', $foreignCompany), ['name' => 'Hijacked'])
        ->assertForbidden();

    expect($foreignCompany->refresh()->name)->not->toBe('Hijacked');
});

it('shows organisation admins the users of their organisation', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $qualityController->update(['company_id' => $company->id]);

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('organisation.users.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('organisation/users/Index')
            ->has('users', 2)
            ->where('users.1.company', $company->name));
});

it('lets organisation admins create a quality controller for their own company', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->post(route('organisation.users.store'), [
            'name' => 'New QC',
            'email' => 'org-new-qc@example.com',
            'password' => 'password',
            'role' => Role::QualityController->value,
            'company_id' => $company->id,
        ])
        ->assertRedirect(route('organisation.users.index'))
        ->assertToast('User created.');

    $user = User::where('email', 'org-new-qc@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->organisation_id)->toBe($organisation->id)
        ->and($user->company_id)->toBe($company->id)
        ->and($user->hasRole(Role::QualityController->value))->toBeTrue();
});

it('rejects a quality controller with a company from another organisation', function () {
    $organisation = Organisation::factory()->create();
    $foreignCompany = Company::factory()->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->post(route('organisation.users.store'), [
            'name' => 'New QC',
            'email' => 'org-new-qc@example.com',
            'password' => 'password',
            'role' => Role::QualityController->value,
            'company_id' => $foreignCompany->id,
        ])
        ->assertSessionHasErrors('company_id');
});

it('forbids non organisation admins from the organisation area', function (string $userType) {
    $organisation = Organisation::factory()->create();

    $user = match ($userType) {
        'admin' => createAdmin(),
        'quality-controller' => createQualityController($organisation),
        'no-role' => User::factory()->create(),
    };

    $this->actingAs($user)
        ->get(route('organisation.settings.edit'))
        ->assertForbidden();
})->with(['admin', 'quality-controller', 'no-role']);

it('returns not found for an organisation admin without an organisation', function () {
    $organisationAdmin = createOrganisationAdmin(Organisation::factory()->create());
    $organisationAdmin->update(['organisation_id' => null]);

    $this->actingAs($organisationAdmin)
        ->get(route('organisation.settings.edit'))
        ->assertNotFound();
});

it('shows organisation admins the create company page', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('organisation.companies.create'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('organisation/companies/Create')
            ->where('organisation.id', $organisation->id));
});

it('shows organisation admins the create user page', function () {
    $organisation = Organisation::factory()->create();
    Company::factory()->count(2)->for($organisation)->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('organisation.users.create'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('organisation/users/Create')
            ->has('companies', 2));
});
