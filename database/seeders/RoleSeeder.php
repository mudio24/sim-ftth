<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = User::allPermissionKeys();

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $admin = Role::findOrCreate('admin', 'web');
        $operator = Role::findOrCreate('operator', 'web');
        $technician = Role::findOrCreate('teknisi', 'web');

        $admin->syncPermissions($permissions);

        $operator->syncPermissions([
            'view-dashboard',
            'view-capacity',
            'view-connection-history',
            'areas.view', 'areas.create', 'areas.edit', 'areas.delete',
            'pops.view', 'pops.create', 'pops.edit', 'pops.delete',
            'olts.view', 'olts.create', 'olts.edit', 'olts.delete',
            'pons.view', 'pons.create', 'pons.edit', 'pons.delete',
            'odcs.view', 'odcs.create', 'odcs.edit', 'odcs.delete',
            'odps.view', 'odps.create', 'odps.edit', 'odps.delete', 'odps.ports',
            'map.view',
            'customers.view', 'customers.create', 'customers.edit', 'customers.delete', 'customers.connection',
        ]);

        $technician->syncPermissions([
            'view-dashboard',
            'view-connection-history',
            'areas.view',
            'pops.view',
            'olts.view',
            'pons.view',
            'odcs.view',
            'odps.view',
            'map.view',
            'customers.view',
            'manage-odp-notes',
            'manage-odp-photos',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
