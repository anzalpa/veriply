<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
 * Assert a success toast with the given message was flashed for
 * the next Inertia response.
 */
TestResponse::macro('assertToast', function (string $message): TestResponse {
    return $this->assertSessionHas('inertia.flash_data.toast.message', $message);
});

/**
 * Create a user with the admin role.
 */
function createAdmin(): User
{
    return User::factory()->create()->assignRole(Role::Admin->value);
}

/**
 * Create a user with the organisation admin role in the given organisation.
 */
function createOrganisationAdmin(Organisation $organisation): User
{
    return User::factory()
        ->for($organisation)
        ->create()
        ->assignRole(Role::OrganisationAdmin->value);
}

/**
 * Create a user with the quality controller role in the given organisation.
 */
function createQualityController(Organisation $organisation): User
{
    return User::factory()
        ->for($organisation)
        ->create()
        ->assignRole(Role::QualityController->value);
}
