<?php

namespace App\Livewire\Users;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    #[Locked]
    public int $userId;

    public function mount(User $user): void
    {
        Gate::authorize('manage-users');
        $this->userId = $user->id;
    }

    public function render()
    {
        Gate::authorize('manage-users');
        $user = User::query()->with(['roles.permissions', 'permissions'])->findOrFail($this->userId);
        $actor = Auth::user();
        $effectivePermissions = $user->getAllPermissions()->pluck('name')->all();
        $roleModel = $user->roles->first();
        $templatePermissions = $roleModel
            ? $roleModel->permissions->pluck('name')->values()->all()
            : [];
        $permissionDiff = $user->use_custom_permissions
            ? User::diffPermissions($effectivePermissions, $templatePermissions)
            : ['added' => [], 'removed' => []];
        $targetIsAdmin = $user->hasRole('admin');
        $actorIsAdmin = (bool) $actor?->hasRole('admin');

        return view('livewire.users.show', [
            'user' => $user,
            'permissionGroups' => User::permissionGroups(),
            'permissionMatrix' => User::permissionMatrix(),
            'permissionExtras' => User::permissionExtras(),
            'effectivePermissions' => $effectivePermissions,
            'permissionDiff' => $permissionDiff,
            'canEditUser' => ! $targetIsAdmin || $actorIsAdmin,
            'canResetPassword' => ! $actor?->is($user) && (! $targetIsAdmin || $actorIsAdmin),
        ])->layout('components.layouts.app', [
            'title' => 'Detail Pengguna',
            'pageTitle' => 'Detail pengguna',
            'tabTitle' => 'Pengguna: '.$user->name,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Manajemen pengguna', 'url' => route('users.index')],
                ['label' => $user->name],
            ],
        ]);
    }
}
