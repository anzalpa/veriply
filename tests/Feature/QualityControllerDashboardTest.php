<?php

declare(strict_types=1);

use App\Models\Company;
use App\Models\License;
use App\Models\Organisation;
use Inertia\Testing\AssertableInertia;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('sends quality controllers from the dashboard to their license workspace', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $qualityController->update(['company_id' => $company->id]);

    License::factory()->for($company)->assignedTo($qualityController)->create();
    $latest = License::factory()->for($company)->assignedTo($qualityController)->create();

    $this->actingAs($qualityController)
        ->get(route('dashboard'))
        ->assertRedirect(route('qc.licenses.show', $latest));
});

it('shows quality controllers an empty dashboard when nothing is assigned', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createQualityController($organisation))
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('dashboard/QualityController'));
});
