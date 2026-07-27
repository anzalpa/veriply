<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            DimensionSeeder::class,
            StandardSeeder::class,
            DimensionToleranceSeeder::class,
            BendingClassSeeder::class,
            LocationSeeder::class,
            SuperAdminSeeder::class,
            OrganisationSeeder::class,
            OrganisationAdminSeeder::class,
            CompanySeeder::class,
            LicenseSeeder::class,
        ]);
    }
}
