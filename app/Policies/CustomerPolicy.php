<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('customers.view');
    }

    public function view(User $user, Customer $customer): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('customers.create');
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->is_active && $user->hasPermissionTo('customers.edit');
    }

    public function manageConnection(User $user, Customer $customer): bool
    {
        return $user->is_active && $user->hasPermissionTo('customers.connection');
    }

    public function deactivate(User $user, Customer $customer): bool
    {
        return $user->is_active && $user->hasPermissionTo('customers.delete');
    }
}
