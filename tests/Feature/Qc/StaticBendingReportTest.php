<?php

declare(strict_types=1);

use App\Models\Company;
use App\Models\License;
use App\Models\BendingClass;
use App\Models\Organisation;
use App\Models\StaticBendingReport;
use Inertia\Testing\AssertableInertia;
use Database\Seeders\BendingClassSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(BendingClassSeeder::class);
});

/**
 * Create a quality controller with a license assigned to them.
 *
 * @return array{0: App\Models\User, 1: License}
 */
function createAssignedQualityController(bool $withBendingClass = true): array
{
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $license = License::factory()->for($company)->assignedTo($qualityController)->create([
        'bending_class_id' => $withBendingClass
            ? BendingClass::where('name', 'Bending Class 30')->firstOrFail()->id
            : null,
    ]);

    return [$qualityController, $license];
}

it('shows quality controllers the create report page with the pass values of the license bending class', function () {
    [$qualityController, $license] = createAssignedQualityController();

    $this->actingAs($qualityController)
        ->get(route('qc.licenses.static-bending-reports.create', $license))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('qc/static-bending-reports/Create')
            ->where('license.id', $license->id)
            ->where('bendingClass.name', 'Bending Class 30')
            ->where('bendingClass.moe_min_average', '3000.00')
            ->where('bendingClass.moe_min_individual', '2700.00')
            ->where('bendingClass.mor_min_average', '30.00')
            ->where('bendingClass.mor_min_individual', '27.00'));
});

it('shows no pass values when the license has no bending class yet', function () {
    [$qualityController, $license] = createAssignedQualityController(withBendingClass: false);

    $this->actingAs($qualityController)
        ->get(route('qc.licenses.static-bending-reports.create', $license))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('qc/static-bending-reports/Create')
            ->where('bendingClass', null));
});

it('lets quality controllers record a static bending report against the license bending class', function () {
    [$qualityController, $license] = createAssignedQualityController();

    $this->actingAs($qualityController)
        ->post(route('qc.licenses.static-bending-reports.store', $license), [
            'moe_along_average' => 3150.5,
            'moe_along_minimum' => 2870,
            'moe_across_average' => 3080,
            'moe_across_minimum' => 2905.25,
            'mor_along_average' => 32.4,
            'mor_along_minimum' => 28.1,
            'mor_across_average' => 31,
            'mor_across_minimum' => 27.5,
        ])
        ->assertRedirect(route('qc.licenses.static-bending-reports.index', $license))
        ->assertToast('Static bending report created.');

    $report = StaticBendingReport::firstOrFail();

    expect($report->license_id)->toBe($license->id)
        ->and($report->bending_class_id)->toBe($license->bending_class_id)
        ->and($report->moe_along_average)->toBe('3150.50')
        ->and($report->moe_along_minimum)->toBe('2870.00')
        ->and($report->moe_across_average)->toBe('3080.00')
        ->and($report->moe_across_minimum)->toBe('2905.25')
        ->and($report->mor_along_average)->toBe('32.40')
        ->and($report->mor_along_minimum)->toBe('28.10')
        ->and($report->mor_across_average)->toBe('31.00')
        ->and($report->mor_across_minimum)->toBe('27.50');
});

it('rejects a report when the license has no bending class yet', function () {
    [$qualityController, $license] = createAssignedQualityController(withBendingClass: false);

    $this->actingAs($qualityController)
        ->post(route('qc.licenses.static-bending-reports.store', $license), [
            'moe_along_average' => 3150,
            'moe_along_minimum' => 2870,
            'moe_across_average' => 3080,
            'moe_across_minimum' => 2905,
            'mor_along_average' => 32,
            'mor_along_minimum' => 28,
            'mor_across_average' => 31,
            'mor_across_minimum' => 27,
        ])
        ->assertSessionHasErrors('bending_class');

    expect(StaticBendingReport::count())->toBe(0);
});

it('rejects invalid static bending report input', function (array $overrides, string $errorField) {
    [$qualityController, $license] = createAssignedQualityController();

    $valid = [
        'moe_along_average' => 3200,
        'moe_along_minimum' => 2900,
        'moe_across_average' => 3100,
        'moe_across_minimum' => 2850,
        'mor_along_average' => 32,
        'mor_along_minimum' => 28.5,
        'mor_across_average' => 31,
        'mor_across_minimum' => 27.4,
    ];

    $this->actingAs($qualityController)
        ->post(route('qc.licenses.static-bending-reports.store', $license), [...$valid, ...$overrides])
        ->assertSessionHasErrors($errorField);

    expect(StaticBendingReport::count())->toBe(0);
})->with([
    'missing moe average' => [['moe_along_average' => null], 'moe_along_average'],
    'non numeric moe minimum' => [['moe_across_minimum' => 'strong'], 'moe_across_minimum'],
    'negative mor average' => [['mor_along_average' => -5], 'mor_along_average'],
    'missing mor minimum' => [['mor_across_minimum' => null], 'mor_across_minimum'],
]);

it('lists the static bending reports with their averages and minimums', function () {
    [$qualityController, $license] = createAssignedQualityController();
    $bendingClass = BendingClass::where('name', 'Bending Class 20')->firstOrFail();
    StaticBendingReport::factory()->for($license)->for($bendingClass)->create([
        'moe_along_average' => 2100,
        'moe_along_minimum' => 1850.5,
        'mor_across_average' => 22,
        'mor_across_minimum' => 18.4,
    ]);

    $this->actingAs($qualityController)
        ->get(route('qc.licenses.static-bending-reports.index', $license))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('qc/static-bending-reports/Index')
            ->has('reports', 1)
            ->where('reports.0.bending_class', 'Bending Class 20')
            ->where('reports.0.moe_along_average', '2100.00')
            ->where('reports.0.moe_along_minimum', '1850.50')
            ->where('reports.0.mor_across_average', '22.00')
            ->where('reports.0.mor_across_minimum', '18.40'));
});

it('forbids quality controllers from reporting on a license not assigned to them', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $unassignedLicense = License::factory()->for($company)->create();

    $this->actingAs($qualityController)
        ->get(route('qc.licenses.static-bending-reports.create', $unassignedLicense))
        ->assertForbidden();
});

it('forbids other roles from the static bending report pages', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $license = License::factory()->for($company)->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('qc.licenses.static-bending-reports.index', $license))
        ->assertForbidden();
});
