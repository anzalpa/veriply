<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Models\Company;
use App\Models\License;
use App\Models\Organisation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('seeds a super admin with the admin role', function () {
    $superAdmin = User::where('email', 'admin@example.com')->first();

    expect($superAdmin)->not->toBeNull()
        ->and($superAdmin->hasRole(Role::Admin->value))->toBeTrue();
});

it('seeds an organisation admin for every organisation with companies', function () {
    $organisations = Organisation::has('companies')->with('users')->get();

    expect($organisations)->not->toBeEmpty();

    $organisations->each(function (Organisation $organisation): void {
        $hasAdmin = $organisation->users
            ->contains(fn (User $user): bool => $user->hasRole(Role::OrganisationAdmin->value));

        expect($hasAdmin)->toBeTrue("Organisation [{$organisation->name}] has no organisation admin.");
    });
});

it('seeds licenses for every company', function () {
    expect(Organisation::count())->toBeGreaterThan(0)
        ->and(Company::count())->toBeGreaterThan(0);

    Company::with('licenses')->get()->each(function (Company $company): void {
        expect($company->licenses)->not->toBeEmpty("Company [{$company->name}] has no licenses.");
    });
});

it('assigns a quality controller from the same organisation to every license', function () {
    expect(License::count())->toBeGreaterThan(0);

    License::with(['qualityController', 'company'])->get()->each(function (License $license): void {
        expect($license->qualityController)->not->toBeNull()
            ->and($license->qualityController->hasRole(Role::QualityController->value))->toBeTrue()
            ->and($license->qualityController->organisation_id)->toBe($license->company->organisation_id);
    });
});
