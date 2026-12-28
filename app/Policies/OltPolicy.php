<?php

namespace App\Policies;

use App\Models\Olt;
use App\Models\User;

class OltPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('olts.view');
    }

    public function view(User $user, Olt $olt): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('olts.create');
    }

    public function update(User $user, Olt $olt): bool
    {
        return $user->is_active && $user->hasPermissionTo('olts.edit');
    }

    public function delete(User $user, Olt $olt): bool
    {
        return $user->is_active && $user->hasPermissionTo('olts.delete');
    }
}
