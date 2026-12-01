<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'view-dashboard',
            'view-network',
            'manage-network',
            'manage-customers',
            'view-capacity',
            'view-connection-history',
            'manage-odp-notes',
            'manage-odp-photos',
            'import-export',
            'manage-users',
            'manage-roles',
            'view-activity-logs',
            'manage-settings',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $admin = Role::findOrCreate('admin', 'web');
        $operator = Role::findOrCreate('operator', 'web');
        $technician = Role::findOrCreate('teknisi', 'web');

        $admin->syncPermissions($permissions);
        $operator->syncPermissions([
            'view-dashboard',
            'view-network',
            'manage-network',
            'manage-customers',
            'view-capacity',
            'view-connection-history',
        ]);
        $technician->syncPermissions([
            'view-dashboard',
            'view-network',
            'view-connection-history',
            'manage-odp-notes',
            'manage-odp-photos',
        ]);
    }
}
