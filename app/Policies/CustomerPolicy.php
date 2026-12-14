<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && (
            $user->hasPermissionTo('manage-customers')
            || $user->hasPermissionTo('view-network')
        );
    }

    public function view(User $user, Customer $customer): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('manage-customers');
    }

    public function update(User $user, Customer $customer): bool
    {
        return $this->create($user);
    }

    public function manageConnection(User $user, Customer $customer): bool
    {
        return $this->create($user);
    }

    public function deactivate(User $user, Customer $customer): bool
    {
        return $this->create($user);
    }
}
