<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

final class SuperAdminSeeder extends Seeder
{
    /**
     * Seed the super admin user.
     */
    public function run(): void
    {
        User::factory()
            ->create([
                'name' => 'Super Admin',
                'email' => 'admin@example.com',
            ])
            ->assignRole(Role::Admin->value);
    }
}
