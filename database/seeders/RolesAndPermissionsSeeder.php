<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Role as RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

final class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * The permissions granted to the organisation admin role.
     *
     * @var list<string>
     */
    private array $organisationAdminPermissions = [
        'organisations.view',
        'organisations.update',
        'companies.view',
        'companies.create',
        'companies.update',
        'companies.delete',
        'licenses.view',
        'licenses.create',
        'licenses.update',
        'licenses.delete',
        'users.view',
        'users.create',
        'users.update',
        'users.delete',
    ];

    /**
     * The permissions granted to the quality controller role.
     *
     * @var list<string>
     */
    private array $qualityControllerPermissions = [
        'licenses.view',
    ];

    /**
     * All permissions known to the application.
     *
     * @var list<string>
     */
    private array $permissions = [
        'organisations.view',
        'organisations.create',
        'organisations.update',
        'organisations.delete',
        'companies.view',
        'companies.create',
        'companies.update',
        'companies.delete',
        'licenses.view',
        'licenses.create',
        'licenses.update',
        'licenses.delete',
        'users.view',
        'users.create',
        'users.update',
        'users.delete',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($this->permissions as $permission) {
            Permission::findOrCreate($permission);
        }

        // The admin role has no explicit permissions; it is granted every
        // ability through the Gate::before hook in AppServiceProvider.
        Role::findOrCreate(RoleEnum::Admin->value);

        Role::findOrCreate(RoleEnum::OrganisationAdmin->value)
            ->syncPermissions($this->organisationAdminPermissions);

        Role::findOrCreate(RoleEnum::QualityController->value)
            ->syncPermissions($this->qualityControllerPermissions);
    }
}
