<?php

namespace App\Policies;

use App\Models\Pon;
use App\Models\User;

class PonPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('pons.view');
    }

    public function view(User $user, Pon $pon): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('pons.create');
    }

    public function update(User $user, Pon $pon): bool
    {
        return $user->is_active && $user->hasPermissionTo('pons.edit');
    }

    public function delete(User $user, Pon $pon): bool
    {
        return $user->is_active && $user->hasPermissionTo('pons.delete');
    }
}
