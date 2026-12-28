<?php

namespace App\Policies;

use App\Models\Odc;
use App\Models\User;

class OdcPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('odcs.view');
    }

    public function view(User $user, Odc $odc): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('odcs.create');
    }

    public function update(User $user, Odc $odc): bool
    {
        return $user->is_active && $user->hasPermissionTo('odcs.edit');
    }

    public function delete(User $user, Odc $odc): bool
    {
        return $user->is_active && $user->hasPermissionTo('odcs.delete');
    }
}
