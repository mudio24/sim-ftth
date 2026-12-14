<?php

namespace App\Policies;

use App\Models\Odp;
use App\Models\User;

class OdpPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('view-network');
    }

    public function view(User $user, Odp $odp): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('manage-network');
    }

    public function update(User $user, Odp $odp): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Odp $odp): bool
    {
        return $this->create($user);
    }

    public function managePorts(User $user, Odp $odp): bool
    {
        return $this->create($user);
    }

    public function reportDamagedPort(User $user, Odp $odp): bool
    {
        return $user->is_active && (
            $user->hasPermissionTo('manage-network')
            || ($user->hasPermissionTo('view-network') && $user->hasPermissionTo('manage-odp-notes'))
        );
    }
}
