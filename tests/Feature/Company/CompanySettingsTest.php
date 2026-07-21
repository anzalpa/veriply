<?php

declare(strict_types=1);

use App\Models\Company;
use App\Models\Organisation;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('shows the company working days on the settings page', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create(['working_days' => [1, 2, 3, 4, 5]]);

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('company.settings.edit', $company))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('company/settings/General')
            ->where('company.working_days', [1, 2, 3, 4, 5]));
});

it('lets organisation admins update the working days', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create(['working_days' => [1, 2, 3, 4, 5, 6]]);

    $this->actingAs(createOrganisationAdmin($organisation))
        ->put(route('company.settings.update', $company), [
            'name' => 'Afnitha Ply',
            'working_days' => [1, 2, 3, 4, 5],
        ])
        ->assertRedirect(route('company.settings.edit', $company))
        ->assertToast('Company updated.');

    $company->refresh();
    expect($company->name)->toBe('Afnitha Ply')
        ->and($company->working_days)->toBe([1, 2, 3, 4, 5]);
});

it('rejects invalid working days', function (array $workingDays, string $errorKey) {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->put(route('company.settings.update', $company), [
            'name' => 'Afnitha Ply',
            'working_days' => $workingDays,
        ])
        ->assertSessionHasErrors($errorKey);
})->with([
    'empty' => [[], 'working_days'],
    'out of range low' => [[0, 1], 'working_days.0'],
    'out of range high' => [[1, 8], 'working_days.1'],
    'duplicates' => [[1, 1, 2], 'working_days.0'],
]);

it('forbids other organisations from updating a company', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $otherAdmin = createOrganisationAdmin(Organisation::factory()->create());

    $this->actingAs($otherAdmin)
        ->put(route('company.settings.update', $company), [
            'name' => 'Hijacked',
            'working_days' => [1],
        ])
        ->assertForbidden();
});

it('defaults new companies to a Monday-to-Saturday week', function () {
    $company = Company::factory()->create();

    expect($company->fresh()->working_days)->toBe([1, 2, 3, 4, 5, 6]);
});
