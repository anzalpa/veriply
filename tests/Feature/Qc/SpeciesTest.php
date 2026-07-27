<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\Company;
use App\Models\License;
use App\Models\Species;
use App\Enums\SpeciesType;
use App\Models\Organisation;
use Inertia\Testing\AssertableInertia;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

/**
 * Create a quality controller with a license on the given company, so
 * they can manage its company-scoped records.
 *
 * @return array{0: User, 1: Company}
 */
function createSpeciesQualityController(): array
{
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    License::factory()->for($company)->assignedTo($qualityController)->create();

    return [$qualityController, $company];
}

it('lists only the core veneer species, in usage order', function () {
    [$qualityController, $company] = createSpeciesQualityController();

    Species::factory()->for($company)->create(['name' => 'Gurjan', 'position' => 2]);
    Species::factory()->for($company)->create(['name' => 'Rubberwood', 'position' => 1]);
    Species::factory()->for($company)->faceVeneer()->create(['name' => 'Teak', 'position' => 1]);

    $this->actingAs($qualityController)
        ->get(route('qc.companies.species.index', $company))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('qc/species/Index')
            ->where('activeType', 'core_veneer')
            ->has('species', 2)
            ->where('species.0.name', 'Rubberwood')
            ->where('species.1.name', 'Gurjan'));
});

it('lists only the face veneer species when that list is asked for', function () {
    [$qualityController, $company] = createSpeciesQualityController();

    Species::factory()->for($company)->create(['name' => 'Rubberwood', 'position' => 1]);
    Species::factory()->for($company)->faceVeneer()->create(['name' => 'Teak', 'position' => 1]);

    $this->actingAs($qualityController)
        ->get(route('qc.companies.species.index', ['company' => $company, 'type' => 'face_veneer']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('activeType', 'face_veneer')
            ->has('species', 1)
            ->where('species.0.name', 'Teak'));
});

it('opens on the core veneer list when no type is named or the type is unknown', function (?string $type) {
    [$qualityController, $company] = createSpeciesQualityController();

    $this->actingAs($qualityController)
        ->get(route('qc.companies.species.index', array_filter(['company' => $company->id, 'type' => $type])))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('activeType', 'core_veneer'));
})->with([null, 'nonsense']);

it('adds a species at the bottom of its type list', function () {
    [$qualityController, $company] = createSpeciesQualityController();

    Species::factory()->for($company)->create(['name' => 'Rubberwood', 'position' => 1]);

    $this->actingAs($qualityController)
        ->post(route('qc.companies.species.store', $company), [
            'name' => 'Gurjan',
            'type' => SpeciesType::CoreVeneer->value,
        ])
        ->assertRedirect(route('qc.companies.species.index', ['company' => $company, 'type' => 'core_veneer']))
        ->assertToast('Species added.');

    $species = Species::where('name', 'Gurjan')->firstOrFail();
    expect($species->company_id)->toBe($company->id)
        ->and($species->type)->toBe(SpeciesType::CoreVeneer)
        ->and($species->position)->toBe(2);
});

it('adds a face veneer species independently of the core veneer list', function () {
    [$qualityController, $company] = createSpeciesQualityController();

    Species::factory()->for($company)->create(['name' => 'Rubberwood', 'position' => 5]);

    $this->actingAs($qualityController)
        ->post(route('qc.companies.species.store', $company), [
            'name' => 'Teak',
            'type' => SpeciesType::FaceVeneer->value,
        ])
        ->assertRedirect(route('qc.companies.species.index', ['company' => $company, 'type' => 'face_veneer']));

    $species = Species::where('name', 'Teak')->firstOrFail();
    expect($species->type)->toBe(SpeciesType::FaceVeneer)
        ->and($species->position)->toBe(1);
});

it('requires a valid type when adding a species', function () {
    [$qualityController, $company] = createSpeciesQualityController();

    $this->actingAs($qualityController)
        ->post(route('qc.companies.species.store', $company), ['name' => 'Gurjan', 'type' => 'resin'])
        ->assertSessionHasErrors('type');
});

it('rejects a duplicate species name within the same type', function () {
    [$qualityController, $company] = createSpeciesQualityController();

    Species::factory()->for($company)->create(['name' => 'Gurjan', 'position' => 1]);

    $this->actingAs($qualityController)
        ->post(route('qc.companies.species.store', $company), [
            'name' => 'Gurjan',
            'type' => SpeciesType::CoreVeneer->value,
        ])
        ->assertSessionHasErrors('name');

    expect(Species::where('name', 'Gurjan')->count())->toBe(1);
});

it('allows the same species name across different types', function () {
    [$qualityController, $company] = createSpeciesQualityController();

    Species::factory()->for($company)->create(['name' => 'Gurjan', 'position' => 1]);

    $this->actingAs($qualityController)
        ->post(route('qc.companies.species.store', $company), [
            'name' => 'Gurjan',
            'type' => SpeciesType::FaceVeneer->value,
        ])
        ->assertRedirect(route('qc.companies.species.index', ['company' => $company, 'type' => 'face_veneer']));

    expect(Species::where('name', 'Gurjan')->count())->toBe(2);
});

it('renames a species', function () {
    [$qualityController, $company] = createSpeciesQualityController();

    $species = Species::factory()->for($company)->create(['name' => 'Gurjan', 'position' => 1]);

    $this->actingAs($qualityController)
        ->put(route('qc.companies.species.update', [$company, $species]), ['name' => 'Gurjan Hardwood'])
        ->assertRedirect(route('qc.companies.species.index', ['company' => $company, 'type' => 'core_veneer']));

    expect($species->refresh()->name)->toBe('Gurjan Hardwood');
});

it('removes a species', function () {
    [$qualityController, $company] = createSpeciesQualityController();

    $species = Species::factory()->for($company)->create(['name' => 'Gurjan', 'position' => 1]);

    $this->actingAs($qualityController)
        ->delete(route('qc.companies.species.destroy', [$company, $species]))
        ->assertRedirect(route('qc.companies.species.index', ['company' => $company, 'type' => 'core_veneer']));

    expect(Species::find($species->id))->toBeNull();
});

it('persists the drag-and-drop order', function () {
    [$qualityController, $company] = createSpeciesQualityController();

    $first = Species::factory()->for($company)->create(['name' => 'Gurjan', 'position' => 1]);
    $second = Species::factory()->for($company)->create(['name' => 'Rubberwood', 'position' => 2]);
    $third = Species::factory()->for($company)->create(['name' => 'Mahogany', 'position' => 3]);

    $this->actingAs($qualityController)
        ->put(route('qc.companies.species.reorder', $company), [
            'ids' => [$third->id, $first->id, $second->id],
        ])
        ->assertRedirect(route('qc.companies.species.index', ['company' => $company, 'type' => 'core_veneer']));

    expect($third->refresh()->position)->toBe(1)
        ->and($first->refresh()->position)->toBe(2)
        ->and($second->refresh()->position)->toBe(3);
});

it('rejects reordering with a species from another company', function () {
    [$qualityController, $company] = createSpeciesQualityController();

    $own = Species::factory()->for($company)->create(['position' => 1]);
    $foreign = Species::factory()->create(['position' => 1]);

    $this->actingAs($qualityController)
        ->put(route('qc.companies.species.reorder', $company), [
            'ids' => [$own->id, $foreign->id],
        ])
        ->assertSessionHasErrors('ids.1');
});

it('forbids quality controllers without a license on the company', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);

    $this->actingAs($qualityController)
        ->get(route('qc.companies.species.index', $company))
        ->assertForbidden();
});
