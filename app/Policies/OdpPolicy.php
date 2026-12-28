<?php

namespace App\Policies;

use App\Models\Odp;
use App\Models\User;

class OdpPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('odps.view');
    }

    public function view(User $user, Odp $odp): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('odps.create');
    }

    public function update(User $user, Odp $odp): bool
    {
        return $user->is_active && $user->hasPermissionTo('odps.edit');
    }

    public function delete(User $user, Odp $odp): bool
    {
        return $user->is_active && $user->hasPermissionTo('odps.delete');
    }

    public function managePorts(User $user, Odp $odp): bool
    {
        return $user->is_active && $user->hasPermissionTo('odps.ports');
    }

    public function reportDamagedPort(User $user, Odp $odp): bool
    {
        return $user->is_active && (
            $user->hasPermissionTo('odps.ports')
            || ($user->hasPermissionTo('odps.view') && $user->hasPermissionTo('manage-odp-notes'))
        );
    }
}
