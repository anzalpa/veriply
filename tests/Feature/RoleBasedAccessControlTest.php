<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Models\User;
use App\Models\Company;
use App\Models\License;
use App\Models\Organisation;
use Spatie\Permission\Models\Permission;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Role as RoleModel;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('seeds all roles and permissions', function () {
    foreach (Role::cases() as $role) {
        expect(RoleModel::where('name', $role->value)->exists())->toBeTrue("Role [{$role->value}] was not seeded.");
    }

    expect(Permission::where('name', 'licenses.view')->exists())->toBeTrue()
        ->and(RoleModel::findByName(Role::QualityController->value)->hasPermissionTo('licenses.view'))->toBeTrue();
});

it('grants admins every ability', function () {
    $admin = User::factory()->create()->assignRole(Role::Admin->value);
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $license = License::factory()->for($company)->create();

    expect($admin->can('view', $organisation))->toBeTrue()
        ->and($admin->can('update', $organisation))->toBeTrue()
        ->and($admin->can('delete', $organisation))->toBeTrue()
        ->and($admin->can('create', Organisation::class))->toBeTrue()
        ->and($admin->can('update', $company))->toBeTrue()
        ->and($admin->can('delete', $company))->toBeTrue()
        ->and($admin->can('update', $license))->toBeTrue()
        ->and($admin->can('delete', $license))->toBeTrue();
});

it('lets organisation admins manage only their own organisation', function () {
    $organisation = Organisation::factory()->create();
    $otherOrganisation = Organisation::factory()->create();
    $organisationAdmin = createOrganisationAdmin($organisation);

    expect($organisationAdmin->can('view', $organisation))->toBeTrue()
        ->and($organisationAdmin->can('update', $organisation))->toBeTrue()
        ->and($organisationAdmin->can('view', $otherOrganisation))->toBeFalse()
        ->and($organisationAdmin->can('update', $otherOrganisation))->toBeFalse()
        ->and($organisationAdmin->can('create', Organisation::class))->toBeFalse()
        ->and($organisationAdmin->can('delete', $organisation))->toBeFalse();
});

it('lets organisation admins manage companies in their organisation only', function () {
    $organisation = Organisation::factory()->create();
    $organisationAdmin = createOrganisationAdmin($organisation);
    $ownCompany = Company::factory()->for($organisation)->create();
    $foreignCompany = Company::factory()->create();

    expect($organisationAdmin->can('view', $ownCompany))->toBeTrue()
        ->and($organisationAdmin->can('update', $ownCompany))->toBeTrue()
        ->and($organisationAdmin->can('delete', $ownCompany))->toBeTrue()
        ->and($organisationAdmin->can('create', Company::class))->toBeTrue()
        ->and($organisationAdmin->can('view', $foreignCompany))->toBeFalse()
        ->and($organisationAdmin->can('update', $foreignCompany))->toBeFalse()
        ->and($organisationAdmin->can('delete', $foreignCompany))->toBeFalse();
});

it('lets organisation admins manage licenses in their organisation only', function () {
    $organisation = Organisation::factory()->create();
    $organisationAdmin = createOrganisationAdmin($organisation);
    $ownCompany = Company::factory()->for($organisation)->create();
    $ownLicense = License::factory()->for($ownCompany)->create();
    $foreignLicense = License::factory()->create();

    expect($organisationAdmin->can('view', $ownLicense))->toBeTrue()
        ->and($organisationAdmin->can('update', $ownLicense))->toBeTrue()
        ->and($organisationAdmin->can('delete', $ownLicense))->toBeTrue()
        ->and($organisationAdmin->can('create', License::class))->toBeTrue()
        ->and($organisationAdmin->can('view', $foreignLicense))->toBeFalse()
        ->and($organisationAdmin->can('update', $foreignLicense))->toBeFalse()
        ->and($organisationAdmin->can('delete', $foreignLicense))->toBeFalse();
});

it('lets quality controllers view only their assigned licenses', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $assignedLicense = License::factory()->for($company)->assignedTo($qualityController)->create();
    $unassignedLicense = License::factory()->for($company)->create();

    expect($qualityController->can('view', $assignedLicense))->toBeTrue()
        ->and($qualityController->can('view', $unassignedLicense))->toBeFalse();
});

it('lets quality controllers update only the licenses assigned to them', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $assignedLicense = License::factory()->for($company)->assignedTo($qualityController)->create();
    $unassignedLicense = License::factory()->for($company)->create();

    expect($qualityController->can('update', $assignedLicense))->toBeTrue()
        ->and($qualityController->can('update', $unassignedLicense))->toBeFalse();
});

it('prevents quality controllers from managing licenses, companies, or organisations', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $assignedLicense = License::factory()->for($company)->assignedTo($qualityController)->create();

    expect($qualityController->can('create', License::class))->toBeFalse()
        ->and($qualityController->can('delete', $assignedLicense))->toBeFalse()
        ->and($qualityController->can('update', $company))->toBeFalse()
        ->and($qualityController->can('delete', $company))->toBeFalse()
        ->and($qualityController->can('view', $organisation))->toBeFalse()
        ->and($qualityController->can('update', $organisation))->toBeFalse();
});

it('lets quality controllers view only the companies of their assigned licenses', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $otherCompany = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    License::factory()->for($company)->assignedTo($qualityController)->create();

    expect($qualityController->can('view', $company))->toBeTrue()
        ->and($qualityController->can('view', $otherCompany))->toBeFalse();
});

it('denies everything to users without a role', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $user = User::factory()->for($organisation)->create();
    $license = License::factory()->for($company)->create();

    expect($user->can('view', $organisation))->toBeFalse()
        ->and($user->can('view', $company))->toBeFalse()
        ->and($user->can('view', $license))->toBeFalse()
        ->and($user->can('create', License::class))->toBeFalse();
});
