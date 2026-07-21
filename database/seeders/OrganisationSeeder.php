<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Organisation;
use Illuminate\Database\Seeder;

final class OrganisationSeeder extends Seeder
{
    /**
     * Seed the organisations.
     */
    public function run(): void
    {
        Organisation::factory()->create(['name' => 'Ummani']);
        Organisation::factory()->create(['name' => 'Ibsons']);
        Organisation::factory()->create(['name' => 'Subaidha okkal']);
    }
}
