<?php

namespace App\Policies;

use App\Models\Pon;
use App\Models\User;

class PonPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('view-network');
    }

    public function view(User $user, Pon $pon): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('manage-network');
    }

    public function update(User $user, Pon $pon): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Pon $pon): bool
    {
        return $this->create($user);
    }
}
