<?php

namespace App\Policies;

use App\Models\OdpNote;
use App\Models\User;

class OdpNotePolicy
{
    public function create(User $user): bool
    {
        return $user->is_active && (
            $user->hasPermissionTo('manage-odp-notes')
            || $user->hasPermissionTo('manage-network')
        );
    }

    public function update(User $user, OdpNote $note): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->hasPermissionTo('manage-network')) {
            return true;
        }

        return $user->hasPermissionTo('manage-odp-notes') && $note->user_id === $user->id;
    }
}
