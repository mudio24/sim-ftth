<?php

namespace App\Policies;

use App\Models\OdpPhoto;
use App\Models\User;

class OdpPhotoPolicy
{
    public function create(User $user): bool
    {
        return $user->is_active && (
            $user->hasPermissionTo('manage-odp-photos')
            || $user->hasPermissionTo('manage-network')
        );
    }

    public function delete(User $user, OdpPhoto $photo): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->hasPermissionTo('manage-network')) {
            return true;
        }

        return $user->hasPermissionTo('manage-odp-photos') && $photo->uploaded_by_user_id === $user->id;
    }
}
