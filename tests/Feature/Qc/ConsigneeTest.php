<?php

declare(strict_types=1);

use App\Models\State;
use App\Models\Company;
use App\Models\Country;
use App\Models\Invoice;
use App\Models\License;
use App\Models\District;
use App\Models\Consignee;
use App\Models\Organisation;
use Database\Seeders\LocationSeeder;
use Inertia\Testing\AssertableInertia;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(LocationSeeder::class);
});

/**
 * A quality controller with a company (via an assigned license) and a
 * resolved India → Kerala → Ernakulam location for valid payloads.
 *
 * @return array{qc: App\Models\User, company: Company, payload: array<string, mixed>}
 */
function consigneeFixture(): array
{
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    License::factory()->for($company)->assignedTo($qualityController)->create();

    $country = Country::where('iso2', 'IN')->firstOrFail();
    $state = State::where('name', 'Kerala')->firstOrFail();
    $district = District::where('state_id', $state->id)->where('name', 'Ernakulam')->firstOrFail();

    return [
        'qc' => $qualityController,
        'company' => $company,
        'payload' => [
            'name' => 'Acme Distributors',
            'address' => '42 MG Road',
            'country_id' => $country->id,
            'state_id' => $state->id,
            'district_id' => $district->id,
            'city' => 'Kochi',
            'pincode' => '682001',
            'telephone' => '0484 2345678',
            'mobile' => '9876543210',
            'email' => 'acme@example.com',
        ],
    ];
}

it('shows quality controllers the create consignee page with location options', function () {
    ['qc' => $qc, 'company' => $company] = consigneeFixture();

    $this->actingAs($qc)
        ->get(route('qc.companies.consignees.create', $company))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('qc/consignees/Create')
            ->where('company.id', $company->id)
            ->has('countries', 1)
            ->where('countries.0.name', 'India')
            ->has('states', 36)
            ->has('districts', 596));
});

it('lets quality controllers create a consignee', function () {
    ['qc' => $qc, 'company' => $company, 'payload' => $payload] = consigneeFixture();

    $this->actingAs($qc)
        ->post(route('qc.companies.consignees.store', $company), $payload)
        ->assertRedirect(route('qc.companies.consignees.index', $company))
        ->assertToast('Consignee created.');

    $consignee = Consignee::firstOrFail();

    expect($consignee->owner->is($company))->toBeTrue()
        ->and($consignee->name)->toBe('Acme Distributors')
        ->and($consignee->city)->toBe('Kochi')
        ->and($consignee->pincode)->toBe('682001')
        ->and($consignee->email)->toBe('acme@example.com');
});

it('lets quality controllers create a consignee without optional contact fields', function () {
    ['qc' => $qc, 'company' => $company, 'payload' => $payload] = consigneeFixture();

    unset($payload['telephone'], $payload['mobile'], $payload['email']);

    $this->actingAs($qc)
        ->post(route('qc.companies.consignees.store', $company), $payload)
        ->assertRedirect(route('qc.companies.consignees.index', $company));

    expect(Consignee::firstOrFail()->mobile)->toBeNull();
});

it('rejects invalid consignee input', function (array $overrides, string $errorField) {
    ['qc' => $qc, 'company' => $company, 'payload' => $payload] = consigneeFixture();

    $this->actingAs($qc)
        ->post(route('qc.companies.consignees.store', $company), [...$payload, ...$overrides])
        ->assertSessionHasErrors($errorField);

    expect(Consignee::count())->toBe(0);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'missing address' => [['address' => ''], 'address'],
    'missing country' => [['country_id' => null], 'country_id'],
    'unknown country' => [['country_id' => 999], 'country_id'],
    'non-numeric pincode' => [['pincode' => 'ABC123'], 'pincode'],
    'invalid email' => [['email' => 'not-an-email'], 'email'],
]);

it('rejects a state that does not belong to the chosen country', function () {
    ['qc' => $qc, 'company' => $company, 'payload' => $payload] = consigneeFixture();

    $foreignState = State::factory()->create();

    $this->actingAs($qc)
        ->post(route('qc.companies.consignees.store', $company), [
            ...$payload,
            'state_id' => $foreignState->id,
        ])
        ->assertSessionHasErrors('state_id');
});

it('rejects a district that does not belong to the chosen state', function () {
    ['qc' => $qc, 'company' => $company, 'payload' => $payload] = consigneeFixture();

    $otherDistrict = District::where('state_id', '!=', $payload['state_id'])->firstOrFail();

    $this->actingAs($qc)
        ->post(route('qc.companies.consignees.store', $company), [
            ...$payload,
            'district_id' => $otherDistrict->id,
        ])
        ->assertSessionHasErrors('district_id');
});

it('lists both organisation and company consignees for the quality controller', function () {
    ['qc' => $qc, 'company' => $company] = consigneeFixture();
    $organisation = $company->organisation;

    Consignee::factory()->ownedBy($organisation)->create(['name' => 'Org Wide Traders']);
    Consignee::factory()->ownedBy($company)->create(['name' => 'Zenith Traders']);

    $this->actingAs($qc)
        ->get(route('qc.companies.consignees.index', $company))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('qc/consignees/Index')
            ->has('consignees', 2)
            // Organisation consignees are read-only; company ones are editable.
            ->where('consignees.0.name', 'Org Wide Traders')
            ->where('consignees.0.scope', 'Organisation')
            ->where('consignees.0.edit_url', null)
            ->where('consignees.1.name', 'Zenith Traders')
            ->where('consignees.1.scope', 'Company')
            ->whereNot('consignees.1.edit_url', null));
});

it('forbids quality controllers from editing an organisation consignee via the company routes', function () {
    ['qc' => $qc, 'company' => $company] = consigneeFixture();
    $orgConsignee = Consignee::factory()->ownedBy($company->organisation)->create();

    $this->actingAs($qc)
        ->get(route('qc.companies.consignees.edit', [$company, $orgConsignee]))
        ->assertNotFound();
});

it('shows quality controllers the edit consignee page prefilled', function () {
    ['qc' => $qc, 'company' => $company, 'payload' => $payload] = consigneeFixture();
    $consignee = Consignee::factory()->ownedBy($company)->create([
        'country_id' => $payload['country_id'],
        'state_id' => $payload['state_id'],
        'district_id' => $payload['district_id'],
        'name' => 'Editable Co',
    ]);

    expect($consignee->country->name)->toBe('India');

    $this->actingAs($qc)
        ->get(route('qc.companies.consignees.edit', [$company, $consignee]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('qc/consignees/Edit')
            ->where('consignee.name', 'Editable Co')
            ->where('consignee.state_id', $payload['state_id'])
            ->has('countries')
            ->has('states')
            ->has('districts'));
});

it('lets quality controllers update a consignee', function () {
    ['qc' => $qc, 'company' => $company, 'payload' => $payload] = consigneeFixture();
    $consignee = Consignee::factory()->ownedBy($company)->create();

    $this->actingAs($qc)
        ->put(route('qc.companies.consignees.update', [$company, $consignee]), [
            ...$payload,
            'name' => 'Renamed Consignee',
        ])
        ->assertRedirect(route('qc.companies.consignees.index', $company))
        ->assertToast('Consignee updated.');

    expect($consignee->refresh()->name)->toBe('Renamed Consignee');
});

it('lets quality controllers delete a consignee', function () {
    ['qc' => $qc, 'company' => $company] = consigneeFixture();
    $consignee = Consignee::factory()->ownedBy($company)->create();

    $this->actingAs($qc)
        ->delete(route('qc.companies.consignees.destroy', [$company, $consignee]))
        ->assertRedirect(route('qc.companies.consignees.index', $company))
        ->assertToast('Consignee deleted.');

    expect(Consignee::whereKey($consignee->id)->exists())->toBeFalse();
});

it('refuses to delete a consignee used on an invoice', function () {
    ['qc' => $qc, 'company' => $company] = consigneeFixture();
    $consignee = Consignee::factory()->ownedBy($company)->create();
    Invoice::factory()->for($company)->for($consignee)->create();

    $this->actingAs($qc)
        ->delete(route('qc.companies.consignees.destroy', [$company, $consignee]))
        ->assertRedirect(route('qc.companies.consignees.index', $company))
        ->assertToast('This consignee is used on one or more invoices and cannot be deleted.');

    expect(Consignee::whereKey($consignee->id)->exists())->toBeTrue();
});

it('returns not found for a consignee of another company', function () {
    ['qc' => $qc, 'company' => $company] = consigneeFixture();
    $otherCompany = Company::factory()->create();
    $foreignConsignee = Consignee::factory()->ownedBy($otherCompany)->create();

    $this->actingAs($qc)
        ->get(route('qc.companies.consignees.edit', [$company, $foreignConsignee]))
        ->assertNotFound();
});

it('shares a company consignees with the quality controllers of all its licenses', function () {
    // One company holds two licenses (e.g. IS 303 and IS 710), each with a
    // different quality controller; both may manage the company's consignees.
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qcA = createQualityController($organisation);
    $qcB = createQualityController($organisation);
    License::factory()->for($company)->assignedTo($qcA)->create();
    License::factory()->for($company)->assignedTo($qcB)->create();
    Consignee::factory()->ownedBy($company)->create(['name' => 'Shared Consignee']);

    foreach ([$qcA, $qcB] as $qualityController) {
        $this->actingAs($qualityController)
            ->get(route('qc.companies.consignees.index', $company))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('consignees', 1)
                ->where('consignees.0.name', 'Shared Consignee'));
    }
});

it('forbids quality controllers from a company they are not assigned to', function () {
    ['qc' => $qc] = consigneeFixture();
    $foreignCompany = Company::factory()->create();

    $this->actingAs($qc)
        ->get(route('qc.companies.consignees.index', $foreignCompany))
        ->assertForbidden();
});

it('forbids other roles from the consignee pages', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();

    $this->actingAs(createOrganisationAdmin($organisation))
        ->get(route('qc.companies.consignees.index', $company))
        ->assertForbidden();
});

it('redirects guests from the consignee pages to the login page', function () {
    $company = Company::factory()->create();

    $this->get(route('qc.companies.consignees.index', $company))
        ->assertRedirect(route('login'));
});
