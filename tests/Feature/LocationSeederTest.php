<?php

declare(strict_types=1);

use App\Models\Country;
use App\Models\District;
use App\Models\State;
use Database\Seeders\LocationSeeder;

it('seeds India with its states and districts', function () {
    $this->seed(LocationSeeder::class);

    $india = Country::where('iso2', 'IN')->firstOrFail();

    expect($india->name)->toBe('India')
        ->and($india->states()->count())->toBe(36)
        ->and(District::count())->toBeGreaterThan(500);

    $kerala = State::where('name', 'Kerala')->firstOrFail();

    expect($kerala->country_id)->toBe($india->id)
        ->and($kerala->districts()->count())->toBe(14)
        ->and($kerala->districts()->where('name', 'Ernakulam')->exists())->toBeTrue();
});

it('seeds locations idempotently', function () {
    $this->seed(LocationSeeder::class);
    $this->seed(LocationSeeder::class);

    expect(Country::count())->toBe(1)
        ->and(State::count())->toBe(36);
});
