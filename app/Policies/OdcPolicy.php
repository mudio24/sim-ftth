<?php

namespace App\Policies;

use App\Models\Odc;
use App\Models\User;

class OdcPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('view-network');
    }

    public function view(User $user, Odc $odc): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('manage-network');
    }

    public function update(User $user, Odc $odc): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Odc $odc): bool
    {
        return $this->create($user);
    }
}
