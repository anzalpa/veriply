<?php

declare(strict_types=1);

use App\Models\State;
use App\Models\Company;
use App\Models\Country;
use App\Models\Invoice;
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
 * An organisation admin and a valid India → Kerala → Ernakulam payload.
 *
 * @return array{admin: App\Models\User, organisation: Organisation, payload: array<string, mixed>}
 */
function organisationConsigneeFixture(): array
{
    $organisation = Organisation::factory()->create();
    $admin = createOrganisationAdmin($organisation);

    $country = Country::where('iso2', 'IN')->firstOrFail();
    $state = State::where('name', 'Kerala')->firstOrFail();
    $district = District::where('state_id', $state->id)->where('name', 'Ernakulam')->firstOrFail();

    return [
        'admin' => $admin,
        'organisation' => $organisation,
        'payload' => [
            'name' => 'Statewide Traders',
            'address' => '9 Marine Drive',
            'country_id' => $country->id,
            'state_id' => $state->id,
            'district_id' => $district->id,
            'city' => 'Kochi',
            'pincode' => '682001',
            'telephone' => '0484 2345678',
            'mobile' => '9876543210',
            'email' => 'statewide@example.com',
        ],
    ];
}

it('shows organisation admins the create consignee page with location options', function () {
    ['admin' => $admin] = organisationConsigneeFixture();

    $this->actingAs($admin)
        ->get(route('organisation.consignees.create'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('organisation/consignees/Create')
            ->has('countries', 1)
            ->has('states', 36)
            ->has('districts', 596));
});

it('lets organisation admins create an organisation consignee', function () {
    ['admin' => $admin, 'organisation' => $organisation, 'payload' => $payload] = organisationConsigneeFixture();

    $this->actingAs($admin)
        ->post(route('organisation.consignees.store'), $payload)
        ->assertRedirect(route('organisation.consignees.index'))
        ->assertToast('Consignee created.');

    $consignee = Consignee::firstOrFail();

    expect($consignee->owner->is($organisation))->toBeTrue()
        ->and($consignee->name)->toBe('Statewide Traders');
});

it('lists only the organisation consignees at the organisation level', function () {
    ['admin' => $admin, 'organisation' => $organisation] = organisationConsigneeFixture();
    $company = Company::factory()->for($organisation)->create();

    Consignee::factory()->ownedBy($organisation)->create(['name' => 'Org Recipient']);
    Consignee::factory()->ownedBy($company)->create(['name' => 'Company Recipient']);

    $this->actingAs($admin)
        ->get(route('organisation.consignees.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('organisation/consignees/Index')
            ->has('consignees', 1)
            ->where('consignees.0.name', 'Org Recipient')
            ->where('consignees.0.scope', 'Organisation')
            ->whereNot('consignees.0.edit_url', null));
});

it('shows organisation admins the edit consignee page prefilled', function () {
    ['admin' => $admin, 'organisation' => $organisation] = organisationConsigneeFixture();
    $consignee = Consignee::factory()->ownedBy($organisation)->create(['name' => 'Editable Org Co']);

    $this->actingAs($admin)
        ->get(route('organisation.consignees.edit', $consignee))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('organisation/consignees/Edit')
            ->where('consignee.name', 'Editable Org Co')
            ->has('countries')
            ->has('states')
            ->has('districts'));
});

it('lets organisation admins update an organisation consignee', function () {
    ['admin' => $admin, 'organisation' => $organisation, 'payload' => $payload] = organisationConsigneeFixture();
    $consignee = Consignee::factory()->ownedBy($organisation)->create();

    $this->actingAs($admin)
        ->put(route('organisation.consignees.update', $consignee), [...$payload, 'name' => 'Renamed'])
        ->assertRedirect(route('organisation.consignees.index'))
        ->assertToast('Consignee updated.');

    expect($consignee->refresh()->name)->toBe('Renamed');
});

it('lets organisation admins delete an organisation consignee', function () {
    ['admin' => $admin, 'organisation' => $organisation] = organisationConsigneeFixture();
    $consignee = Consignee::factory()->ownedBy($organisation)->create();

    $this->actingAs($admin)
        ->delete(route('organisation.consignees.destroy', $consignee))
        ->assertRedirect(route('organisation.consignees.index'))
        ->assertToast('Consignee deleted.');

    expect(Consignee::whereKey($consignee->id)->exists())->toBeFalse();
});

it('refuses to delete an organisation consignee used on an invoice', function () {
    ['admin' => $admin, 'organisation' => $organisation] = organisationConsigneeFixture();
    $consignee = Consignee::factory()->ownedBy($organisation)->create();
    Invoice::factory()->for($consignee)->create();

    $this->actingAs($admin)
        ->delete(route('organisation.consignees.destroy', $consignee))
        ->assertRedirect(route('organisation.consignees.index'))
        ->assertToast('This consignee is used on one or more invoices and cannot be deleted.');

    expect(Consignee::whereKey($consignee->id)->exists())->toBeTrue();
});

it('returns not found when managing a consignee of another organisation', function () {
    ['admin' => $admin] = organisationConsigneeFixture();
    $foreignConsignee = Consignee::factory()->forOrganisation()->create();

    $this->actingAs($admin)
        ->get(route('organisation.consignees.edit', $foreignConsignee))
        ->assertNotFound();
});

it('returns not found when managing a company consignee at the organisation level', function () {
    ['admin' => $admin, 'organisation' => $organisation] = organisationConsigneeFixture();
    $company = Company::factory()->for($organisation)->create();
    $companyConsignee = Consignee::factory()->ownedBy($company)->create();

    $this->actingAs($admin)
        ->get(route('organisation.consignees.edit', $companyConsignee))
        ->assertNotFound();
});

it('redirects guests from organisation consignees to the login page', function () {
    $this->get(route('organisation.consignees.index'))
        ->assertRedirect(route('login'));
});

it('forbids quality controllers from organisation consignees', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createQualityController($organisation))
        ->get(route('organisation.consignees.index'))
        ->assertForbidden();
});

it('shows organisation admins both organisation and company consignees in the company room', function () {
    ['admin' => $admin, 'organisation' => $organisation] = organisationConsigneeFixture();
    $company = Company::factory()->for($organisation)->create();

    Consignee::factory()->ownedBy($organisation)->create(['name' => 'Org Recipient']);
    Consignee::factory()->ownedBy($company)->create(['name' => 'Company Recipient']);

    $this->actingAs($admin)
        ->get(route('company.consignees.index', $company))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('company/consignees/Index')
            ->has('consignees', 2)
            // Read-only for the organisation admin in the company room.
            ->where('consignees.0.edit_url', null)
            ->where('consignees.1.edit_url', null));
});

it('forbids organisation admins from another organisation company room consignees', function () {
    ['admin' => $admin] = organisationConsigneeFixture();
    $foreignCompany = Company::factory()->create();

    $this->actingAs($admin)
        ->get(route('company.consignees.index', $foreignCompany))
        ->assertForbidden();
});

it('deletes a company consignees when the company is deleted', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $consignee = Consignee::factory()->ownedBy($company)->create();

    $company->delete();

    expect(Consignee::whereKey($consignee->id)->exists())->toBeFalse();
});

it('deletes organisation and company consignees when the organisation is deleted', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $orgConsignee = Consignee::factory()->ownedBy($organisation)->create();
    $companyConsignee = Consignee::factory()->ownedBy($company)->create();

    $organisation->delete();

    expect(Consignee::whereKey($orgConsignee->id)->exists())->toBeFalse()
        ->and(Consignee::whereKey($companyConsignee->id)->exists())->toBeFalse();
});
