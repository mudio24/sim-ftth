<?php

namespace App\Policies;

use App\Models\Pop;
use App\Models\User;

class PopPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('pops.view');
    }

    public function view(User $user, Pop $pop): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('pops.create');
    }

    public function update(User $user, Pop $pop): bool
    {
        return $user->is_active && $user->hasPermissionTo('pops.edit');
    }

    public function delete(User $user, Pop $pop): bool
    {
        return $user->is_active && $user->hasPermissionTo('pops.delete');
    }
}
