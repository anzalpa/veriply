<?php

declare(strict_types=1);

use App\Enums\Scale;
use App\Models\Company;
use App\Models\License;
use App\Models\Standard;
use App\Models\BendingClass;
use App\Models\Organisation;
use Database\Seeders\StandardSeeder;
use Inertia\Testing\AssertableInertia;
use Database\Seeders\BendingClassSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(StandardSeeder::class);
    $this->seed(BendingClassSeeder::class);
});

it('redirects guests to the login page', function () {
    $this->get(route('settings.general'))
        ->assertRedirect(route('login'));
});

it('shows quality controllers their license settings form', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $license = License::factory()->for($company)->assignedTo($qualityController)->create([
        'standard_id' => Standard::where('code', 'IS 303')->firstOrFail()->id,
        'cml_number' => '1234567',
    ]);

    $this->actingAs($qualityController)
        ->get(route('settings.general'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/General')
            ->where('license.id', $license->id)
            ->where('license.cml_number', '1234567')
            ->has('standards', 2)
            ->has('bendingClasses', 5)
            ->has('scales', count(Scale::cases())));
});

it('shows an empty state to users without an assigned license', function () {
    $organisation = Organisation::factory()->create();

    $this->actingAs(createQualityController($organisation))
        ->get(route('settings.general'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/General')
            ->where('license', null));
});

it('lets quality controllers update their license including the bending class', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $license = License::factory()->for($company)->assignedTo($qualityController)->create();
    $standard = Standard::where('code', 'IS 710')->firstOrFail();
    $bendingClass = BendingClass::where('name', 'Bending Class 30')->firstOrFail();

    $this->actingAs($qualityController)
        ->put(route('qc.licenses.update', $license), [
            'standard_id' => $standard->id,
            'bending_class_id' => $bendingClass->id,
            'cml_number' => '7654321',
            'granted_at' => '2026-02-01',
            'valid_till' => '2028-01-31',
            'scale' => Scale::Small->value,
            'brands' => ['Aqua Ply'],
        ])
        ->assertRedirect(route('settings.general'))
        ->assertToast('License updated.');

    $license->refresh();

    expect($license->standard_id)->toBe($standard->id)
        ->and($license->bending_class_id)->toBe($bendingClass->id)
        ->and($license->cml_number)->toBe('7654321')
        ->and($license->scale)->toBe(Scale::Small)
        ->and($license->brands()->pluck('name')->all())->toBe(['Aqua Ply']);
});

it('lets quality controllers set the invoice number pattern', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $license = License::factory()->for($company)->assignedTo($qualityController)->create();
    $standard = Standard::where('code', 'IS 303')->firstOrFail();
    $bendingClass = BendingClass::where('name', 'Bending Class 30')->firstOrFail();

    $this->actingAs($qualityController)
        ->put(route('qc.licenses.update', $license), [
            'standard_id' => $standard->id,
            'bending_class_id' => $bendingClass->id,
            'cml_number' => '7654321',
            'invoice_number_pattern' => 'APB-X',
            'granted_at' => '2026-02-01',
            'valid_till' => '2028-01-31',
            'scale' => Scale::Small->value,
        ])
        ->assertRedirect(route('settings.general'));

    expect($license->refresh()->invoice_number_pattern)->toBe('APB-X');
});

it('clears the invoice number pattern when left blank', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $license = License::factory()->for($company)->assignedTo($qualityController)->create([
        'invoice_number_pattern' => 'APB-X',
    ]);
    $standard = Standard::where('code', 'IS 303')->firstOrFail();
    $bendingClass = BendingClass::where('name', 'Bending Class 30')->firstOrFail();

    $this->actingAs($qualityController)
        ->put(route('qc.licenses.update', $license), [
            'standard_id' => $standard->id,
            'bending_class_id' => $bendingClass->id,
            'cml_number' => '7654321',
            'invoice_number_pattern' => '',
            'granted_at' => '2026-02-01',
            'valid_till' => '2028-01-31',
            'scale' => Scale::Small->value,
        ])
        ->assertRedirect(route('settings.general'));

    expect($license->refresh()->invoice_number_pattern)->toBeNull();
});

it('rejects an invoice number pattern without a single X placeholder', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $license = License::factory()->for($company)->assignedTo($qualityController)->create();
    $standard = Standard::where('code', 'IS 303')->firstOrFail();
    $bendingClass = BendingClass::where('name', 'Bending Class 30')->firstOrFail();

    $this->actingAs($qualityController)
        ->put(route('qc.licenses.update', $license), [
            'standard_id' => $standard->id,
            'bending_class_id' => $bendingClass->id,
            'cml_number' => '7654321',
            'invoice_number_pattern' => 'APB-XX',
            'granted_at' => '2026-02-01',
            'valid_till' => '2028-01-31',
            'scale' => Scale::Small->value,
        ])
        ->assertSessionHasErrors('invoice_number_pattern');
});

it('exposes the saved invoice number pattern in the settings form', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    License::factory()->for($company)->assignedTo($qualityController)->create([
        'invoice_number_pattern' => 'APB-X',
    ]);

    $this->actingAs($qualityController)
        ->get(route('settings.general'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('license.invoice_number_pattern', 'APB-X'));
});

it('requires a bending class when updating the license', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $license = License::factory()->for($company)->assignedTo($qualityController)->create();
    $standard = Standard::where('code', 'IS 303')->firstOrFail();

    $this->actingAs($qualityController)
        ->put(route('qc.licenses.update', $license), [
            'standard_id' => $standard->id,
            'bending_class_id' => null,
            'cml_number' => '7654321',
            'granted_at' => '2026-02-01',
            'valid_till' => '2028-01-31',
            'scale' => Scale::Small->value,
        ])
        ->assertSessionHasErrors('bending_class_id');
});

it('forbids quality controllers from updating a license not assigned to them', function () {
    $organisation = Organisation::factory()->create();
    $company = Company::factory()->for($organisation)->create();
    $qualityController = createQualityController($organisation);
    $unassignedLicense = License::factory()->for($company)->create();
    $standard = Standard::where('code', 'IS 303')->firstOrFail();
    $bendingClass = BendingClass::where('name', 'Bending Class 10')->firstOrFail();

    $this->actingAs($qualityController)
        ->put(route('qc.licenses.update', $unassignedLicense), [
            'standard_id' => $standard->id,
            'bending_class_id' => $bendingClass->id,
            'cml_number' => '7654321',
            'granted_at' => '2026-02-01',
            'valid_till' => '2028-01-31',
            'scale' => Scale::Small->value,
        ])
        ->assertForbidden();
});
