<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * @return array<string, list<string>>
     */
    private function legacyExpansionMap(): array
    {
        return [
            'view-network' => [
                'areas.view',
                'pops.view',
                'olts.view',
                'pons.view',
                'odcs.view',
                'odps.view',
                'map.view',
                'customers.view',
            ],
            'manage-network' => [
                'areas.create', 'areas.edit', 'areas.delete',
                'pops.create', 'pops.edit', 'pops.delete',
                'olts.create', 'olts.edit', 'olts.delete',
                'pons.create', 'pons.edit', 'pons.delete',
                'odcs.create', 'odcs.edit', 'odcs.delete',
                'odps.create', 'odps.edit', 'odps.delete', 'odps.ports',
            ],
            'manage-customers' => [
                'customers.view', 'customers.create', 'customers.edit', 'customers.delete', 'customers.connection',
            ],
            'import-export' => [
                'import-data', 'export-data',
            ],
        ];
    }

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $allNew = User::allPermissionKeys();
        foreach ($allNew as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $expansion = $this->legacyExpansionMap();

        // Expand role permissions while preserving any existing custom grants.
        Role::query()->where('guard_name', 'web')->with('permissions')->get()->each(function (Role $role) use ($expansion): void {
            $current = $role->permissions->pluck('name')->all();
            $next = [];
            foreach ($current as $perm) {
                if (isset($expansion[$perm])) {
                    array_push($next, ...$expansion[$perm]);
                } else {
                    $next[] = $perm;
                }
            }
            $next = array_values(array_unique($next));
            if ($role->name === 'admin') {
                $next = User::allPermissionKeys();
            }
            $role->syncPermissions($next);
        });

        // Expand direct permissions for users using custom per-user access.
        User::query()->where('use_custom_permissions', true)->with('permissions')->get()->each(function (User $user) use ($expansion): void {
            $current = $user->permissions->pluck('name')->all();
            $next = [];
            foreach ($current as $perm) {
                if (isset($expansion[$perm])) {
                    array_push($next, ...$expansion[$perm]);
                } else {
                    $next[] = $perm;
                }
            }
            $user->syncPermissions(array_values(array_unique($next)));
        });

        // Remove superseded coarse permissions so the catalog stays clean.
        Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', array_keys($expansion))
            ->get()
            ->each(fn (Permission $perm) => $perm->delete());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $legacy = ['view-network', 'manage-network', 'manage-customers', 'import-export'];
        foreach ($legacy as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $admin = Role::query()->where('name', 'admin')->where('guard_name', 'web')->first();
        $admin?->givePermissionTo($legacy);

        $operator = Role::query()->where('name', 'operator')->where('guard_name', 'web')->first();
        $operator?->givePermissionTo(['view-network', 'manage-network', 'manage-customers']);

        $teknisi = Role::query()->where('name', 'teknisi')->where('guard_name', 'web')->first();
        $teknisi?->givePermissionTo(['view-network']);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
