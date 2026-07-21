<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Organisation;
use Illuminate\Database\Seeder;

final class CompanySeeder extends Seeder
{
    /**
     * Seed companies for every organisation.
     */
    public function run(): void
    {
        $ummani = Organisation::query()->where('name', 'Ummani')->first();
        $ibsons = Organisation::query()->where('name', 'Ibsons')->first();

        Company::factory()
            ->for($ummani)
            ->create(['name' => 'Ummany plywoods']);

        Company::factory()
            ->for($ummani)
            ->create(['name' => 'Afnitha ply boards']);

        Company::factory()
            ->for($ummani)
            ->create(['name' => 'Bisia plywoods']);

        Company::factory()
            ->for($ibsons)
            ->create(['name' => 'Ibson industries']);

        Company::factory()
            ->for($ibsons)
            ->create(['name' => 'Ibson plywoods']);
    }
}
