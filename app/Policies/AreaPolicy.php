<?php

namespace App\Policies;

use App\Models\Area;
use App\Models\User;

class AreaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('view-network');
    }

    public function view(User $user, Area $area): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('manage-network');
    }

    public function update(User $user, Area $area): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Area $area): bool
    {
        return $this->create($user);
    }
}
