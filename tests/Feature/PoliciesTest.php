<?php

declare(strict_types=1);

use App\Models\Company;
use App\Models\License;
use App\Models\Organisation;
use App\Policies\CompanyPolicy;
use App\Policies\LicensePolicy;
use App\Policies\OrganisationPolicy;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('lets organisation admins view any organisations', function () {
    $organisationAdmin = createOrganisationAdmin(Organisation::factory()->create());

    expect((new OrganisationPolicy())->viewAny($organisationAdmin))->toBeTrue();
});

it('only lets users with the delete permission restore or force delete their organisation', function () {
    $organisation = Organisation::factory()->create();
    $organisationAdmin = createOrganisationAdmin($organisation);
    $policy = new OrganisationPolicy();

    expect($policy->restore($organisationAdmin, $organisation))->toBeFalse()
        ->and($policy->forceDelete($organisationAdmin, $organisation))->toBeFalse();

    $organisationAdmin->givePermissionTo('organisations.delete');

    expect($policy->restore($organisationAdmin, $organisation))->toBeTrue()
        ->and($policy->forceDelete($organisationAdmin, $organisation))->toBeTrue();
});

it('only lets users with the delete permission restore or force delete a company', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $policy = new CompanyPolicy();

    expect($policy->restore($qualityController, $company))->toBeFalse()
        ->and($policy->forceDelete($qualityController, $company))->toBeFalse();

    $qualityController->givePermissionTo('companies.delete');

    expect($policy->restore($qualityController, $company))->toBeTrue()
        ->and($policy->forceDelete($qualityController, $company))->toBeTrue();
});

it('lets quality controllers view any licenses', function () {
    $qualityController = createQualityController(Organisation::factory()->create());

    expect((new LicensePolicy())->viewAny($qualityController))->toBeTrue();
});

it('only lets users with the delete permission restore or force delete a license', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $license = License::factory()->for($company)->create();
    $qualityController = createQualityController($organisation);
    $policy = new LicensePolicy();

    expect($policy->restore($qualityController, $license))->toBeFalse()
        ->and($policy->forceDelete($qualityController, $license))->toBeFalse();

    $qualityController->givePermissionTo('licenses.delete');

    expect($policy->restore($qualityController, $license))->toBeTrue()
        ->and($policy->forceDelete($qualityController, $license))->toBeTrue();
});
