<?php

namespace App\Livewire\Users;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $roleFilter = '';

    #[Url(except: 'all')]
    public string $statusFilter = 'all';

    #[Url(except: 'all')]
    public string $modeFilter = 'all';

    public ?string $errorMessage = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedModeFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'roleFilter', 'statusFilter', 'modeFilter', 'errorMessage']);
        $this->resetPage();
    }

    public function toggleStatus(int $userId): void
    {
        Gate::authorize('manage-users');
        $this->errorMessage = null;

        $actor = Auth::user();
        $target = User::query()->findOrFail($userId);

        if ($target->is($actor)) {
            $this->errorMessage = 'Anda tidak dapat menonaktifkan akun sendiri.';

            return;
        }

        if ($target->hasRole('admin') && ! $actor?->hasRole('admin')) {
            abort(403, 'Hanya Administrator yang dapat mengubah status akun Administrator.');
        }

        if ($target->is_active && $target->hasRole('admin')) {
            $otherActiveAdmins = User::role('admin')
                ->where('is_active', true)
                ->where('id', '!=', $target->id)
                ->count();

            if ($otherActiveAdmins === 0) {
                $this->errorMessage = 'Administrator aktif terakhir tidak dapat dinonaktifkan.';

                return;
            }
        }

        DB::transaction(function () use ($target, $actor): void {
            $target->is_active = ! $target->is_active;
            $target->save();

            if (! $target->is_active && config('session.driver') === 'database') {
                DB::table(config('session.table'))
                    ->where('user_id', $target->id)
                    ->delete();
            }

            ActivityLog::create([
                'user_id' => $actor?->id,
                'action' => $target->is_active ? 'user.activated' : 'user.deactivated',
                'subject_type' => User::class,
                'subject_id' => $target->id,
            ]);
        });

        session()->flash('status', $target->is_active
            ? "Akun {$target->name} berhasil diaktifkan."
            : "Akun {$target->name} berhasil dinonaktifkan.");
    }

    public function render()
    {
        Gate::authorize('manage-users');

        $users = User::query()
            ->with(['roles.permissions', 'permissions'])
            ->when($this->search !== '', function ($query): void {
                $term = '%'.$this->search.'%';
                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('username', 'like', $term)
                        ->orWhere('phone', 'like', $term);
                });
            })
            ->when($this->roleFilter !== '', function ($query): void {
                $query->whereHas('roles', fn ($q) => $q->where('name', $this->roleFilter));
            })
            ->when($this->statusFilter === 'active', fn ($query) => $query->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($this->modeFilter === 'custom', fn ($query) => $query->where('use_custom_permissions', true))
            ->when($this->modeFilter === 'preset', fn ($query) => $query->where('use_custom_permissions', false))
            ->orderBy('name')
            ->paginate(15);

        $roles = Role::query()->where('guard_name', 'web')->orderBy('name')->get();

        return view('livewire.users.index', [
            'users' => $users,
            'roles' => $roles,
            'actorIsAdmin' => (bool) Auth::user()?->hasRole('admin'),
        ])->layout('components.layouts.app', [
                'title' => 'Manajemen Pengguna',
                'pageTitle' => 'Manajemen pengguna',
                'breadcrumbs' => [
                    ['label' => 'Dashboard', 'url' => route('dashboard')],
                    ['label' => 'Manajemen pengguna'],
                ],
            ]);
    }
}
