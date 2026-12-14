<?php

namespace App\Livewire\Users;

use App\Models\User;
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
        $user = User::query()->with('roles')->findOrFail($this->userId);

        return view('livewire.users.show', compact('user'))
            ->layout('components.layouts.app', [
                'title' => 'Detail Pengguna',
                'pageTitle' => 'Detail pengguna',
                'breadcrumbs' => [
                    ['label' => 'Dashboard', 'url' => route('dashboard')],
                    ['label' => 'Manajemen pengguna', 'url' => route('users.index')],
                    ['label' => $user->name],
                ],
            ]);
    }
}
