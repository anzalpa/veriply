<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\State;
use App\Models\Country;
use App\Models\District;
use Illuminate\Database\Seeder;

final class LocationSeeder extends Seeder
{
    /**
     * Seed the geographic reference data (countries, states, districts).
     *
     * Currently only India is seeded; the data lives in a dedicated data
     * file so it can be extended to other countries without touching code.
     */
    public function run(): void
    {
        /** @var array{name: string, iso2: string, states: array<string, list<string>>} $data */
        $data = require database_path('data/india_locations.php');

        $country = Country::query()->updateOrCreate(
            ['iso2' => $data['iso2']],
            ['name' => $data['name']],
        );

        foreach ($data['states'] as $stateName => $districts) {
            $state = State::query()->updateOrCreate(
                ['country_id' => $country->id, 'name' => $stateName],
            );

            $rows = array_map(
                fn (string $district): array => [
                    'state_id' => $state->id,
                    'name' => $district,
                ],
                $districts,
            );

            District::query()->upsert($rows, ['state_id', 'name'], ['name']);
        }
    }
}
