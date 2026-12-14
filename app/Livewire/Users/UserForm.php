<?php

namespace App\Livewire\Users;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class UserForm extends Component
{
    #[Locked]
    public ?int $userId = null;

    public string $name = '';

    public string $email = '';

    public string $role = 'teknisi';

    public bool $isActive = true;

    public string $password = '';

    public string $passwordConfirmation = '';

    public function mount(?User $user = null): void
    {
        Gate::authorize('manage-users');

        if (! $user || ! $user->exists) {
            return;
        }

        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->getRoleNames()->first() ?? 'teknisi';
        $this->isActive = $user->is_active;
    }

    public function save()
    {
        Gate::authorize('manage-users');

        $password = $this->password;
        $passwordConfirmation = $this->passwordConfirmation;
        $this->reset(['password', 'passwordConfirmation']);

        $email = mb_strtolower(trim($this->email));
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->userId),
            ],
            'role' => ['required', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'is_active' => ['required', 'boolean'],
        ];

        if ($this->userId === null || $password !== '') {
            $rules['password'] = [
                'required',
                'confirmed',
                Password::min(12)->letters()->mixedCase()->numbers(),
            ];
        }

        $validated = Validator::make([
            'name' => $this->name,
            'email' => $email,
            'role' => $this->role,
            'is_active' => $this->isActive,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], $rules, [
            'email.unique' => 'Email sudah digunakan oleh pengguna lain.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 12 karakter.',
        ])->validate();

        $actor = Auth::user();

        $user = DB::transaction(function () use ($actor, $validated, $password): User {
            Role::query()
                ->where('name', 'admin')
                ->where('guard_name', 'web')
                ->lockForUpdate()
                ->firstOrFail();

            $user = $this->userId === null
                ? new User
                : User::query()->lockForUpdate()->findOrFail($this->userId);
            $isNew = ! $user->exists;
            $isSelf = $user->exists && $user->is($actor);

            $currentRoles = $user->getRoleNames();

            if ($isSelf && ($currentRoles->count() !== 1 || ! $currentRoles->contains($this->role))) {
                throw ValidationException::withMessages([
                    'role' => 'Anda tidak dapat mengubah role akun sendiri.',
                ]);
            }

            $isDroppingActiveAdmin = $user->exists
                && $user->is_active
                && $user->hasRole('admin')
                && (! $validated['is_active'] || $validated['role'] !== 'admin');

            if ($isDroppingActiveAdmin) {
                $otherActiveAdmins = User::role('admin')
                    ->where('is_active', true)
                    ->where('id', '!=', $user->id)
                    ->count();

                if ($otherActiveAdmins === 0) {
                    $errorField = $validated['is_active'] ? 'role' : 'is_active';

                    throw ValidationException::withMessages([
                        $errorField => 'Administrator aktif terakhir tidak dapat dinonaktifkan atau kehilangan role admin.',
                    ]);
                }
            }

            $emailChanged = $user->exists && $user->email !== $validated['email'];
            $user->name = $validated['name'];
            $user->email = $validated['email'];
            $user->is_active = $validated['is_active'];

            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            if ($password !== '') {
                $user->password = $password;
            }

            $user->save();
            $user->syncRoles([$validated['role']]);

            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => $isNew ? 'user.created' : 'user.updated',
                'subject_type' => User::class,
                'subject_id' => $user->id,
                'properties' => [
                    'role' => $validated['role'],
                    'is_active' => $validated['is_active'],
                ],
            ]);

            if (($user->wasChanged('is_active') && ! $user->is_active) || $user->wasChanged('password')) {
                $this->invalidateSessions($user);
            }

            return $user;
        });

        session()->flash('status', $this->userId === null
            ? 'Pengguna berhasil ditambahkan.'
            : 'Perubahan pengguna berhasil disimpan.');

        return redirect()->route('users.show', $user);
    }

    public function render()
    {
        Gate::authorize('manage-users');

        $pageTitle = $this->userId === null ? 'Tambah pengguna' : 'Edit pengguna';

        return view('livewire.users.form', [
            'roles' => Role::query()->where('guard_name', 'web')->orderBy('name')->get(),
            'editing' => $this->userId !== null,
        ])->layout('components.layouts.app', [
            'title' => $this->userId === null ? 'Tambah Pengguna' : 'Edit Pengguna',
            'pageTitle' => $pageTitle,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Manajemen pengguna', 'url' => route('users.index')],
                ['label' => $pageTitle],
            ],
        ]);
    }

    private function invalidateSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))
                ->where('user_id', $user->id)
                ->delete();
        }
    }
}
