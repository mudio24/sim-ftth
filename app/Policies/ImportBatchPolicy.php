<?php

namespace App\Policies;

use App\Models\ImportBatch;
use App\Models\User;

class ImportBatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && (
            $user->hasPermissionTo('import-data')
            || $user->hasPermissionTo('export-data')
            || $user->hasPermissionTo('manage-sql-backup')
        );
    }

    public function view(User $user, ImportBatch $importBatch): bool
    {
        return $user->is_active && (
            $user->hasPermissionTo('import-data')
            || $user->hasPermissionTo('export-data')
        );
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('import-data');
    }

    public function export(User $user): bool
    {
        return $user->is_active && $user->hasPermissionTo('export-data');
    }
}
