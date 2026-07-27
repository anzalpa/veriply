<?php

declare(strict_types=1);

use App\Models\Country;
use Database\Seeders\LocationSeeder;

it('skips an iso2 that another country already holds', function () {
    $iso2 = Country::factory()->create()->iso2;

    // The factory walks 'AA' through 'ZZ' in order, so this is the code it
    // would hand out next if nothing stopped it.
    $position = ((ord($iso2[0]) - ord('A')) * 26 + ord($iso2[1]) - ord('A') + 1) % (26 * 26);
    $next = chr(ord('A') + intdiv($position, 26)).chr(ord('A') + $position % 26);

    Country::query()->create(['name' => 'Placeholder', 'iso2' => $next]);

    expect(Country::factory()->create()->iso2)->not->toBe($next);
});

it('gives every country in a batch its own iso2 alongside seeded countries', function () {
    $this->seed(LocationSeeder::class);

    $codes = Country::factory()->count(50)->create()->pluck('iso2');

    expect($codes->unique())->toHaveCount(50)
        ->and($codes)->not->toContain('IN')
        ->and(Country::query()->where('iso2', 'IN')->where('name', 'India')->exists())->toBeTrue();
});
