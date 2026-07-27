<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use App\Models\Organisation;
use Illuminate\Database\Seeder;

final class OrganisationAdminSeeder extends Seeder
{
    public function run(): void
    {
        $ummani = Organisation::query()->where('name', 'Ummani')->first();
        $ibsons = Organisation::query()->where('name', 'Ibsons')->first();

        User::factory()
            ->for($ummani)
            ->create(['name' => 'Riyas', 'email' => 'ummani@example.com'])
            ->assignRole(Role::OrganisationAdmin->value);

        User::factory()
            ->for($ibsons)
            ->create(['name' => 'Paul', 'email' => 'ibsons@example.com'])
            ->assignRole(Role::OrganisationAdmin->value);
    }
}
