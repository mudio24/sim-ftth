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
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserForm extends Component
{
    #[Locked]
    public ?int $userId = null;

    public string $name = '';

    public string $email = '';

    public string $username = '';

    public string $phone = '';

    public string $role = 'teknisi';

    public bool $isActive = true;

    public bool $useCustomPermissions = false;

    /**
     * @var list<string>
     */
    public array $selectedPermissions = [];

    public string $password = '';

    public string $passwordConfirmation = '';

    public function mount(?User $user = null): void
    {
        Gate::authorize('manage-users');

        if (! $user || ! $user->exists) {
            $this->loadTemplatePermissions($this->role);

            return;
        }

        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->username = (string) ($user->username ?? '');
        $this->phone = (string) ($user->phone ?? '');
        $this->role = $user->getRoleNames()->first() ?? 'teknisi';
        $this->isActive = $user->is_active;
        $this->useCustomPermissions = (bool) $user->use_custom_permissions;

        if ($this->useCustomPermissions) {
            $this->selectedPermissions = $user->permissions()->pluck('name')->values()->all();
        } else {
            $this->loadTemplatePermissions($this->role);
        }
    }

    public function updatedRole(string $value): void
    {
        if (! $this->useCustomPermissions) {
            $this->loadTemplatePermissions($value);
        }
    }

    public function updatedUseCustomPermissions(bool $value): void
    {
        if (! $value) {
            $this->loadTemplatePermissions($this->role);
        } elseif ($this->selectedPermissions === []) {
            $this->loadTemplatePermissions($this->role);
        }
    }

    public function applyRoleTemplate(): void
    {
        Gate::authorize('manage-users');
        $this->loadTemplatePermissions($this->role);
    }

    public function selectAllPermissions(): void
    {
        Gate::authorize('manage-users');
        $this->useCustomPermissions = true;
        $this->selectedPermissions = Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }

    public function clearPermissions(): void
    {
        Gate::authorize('manage-users');
        $this->useCustomPermissions = true;
        $this->selectedPermissions = [];
    }

    public function save()
    {
        Gate::authorize('manage-users');

        $password = $this->password;
        $passwordConfirmation = $this->passwordConfirmation;

        $email = mb_strtolower(trim($this->email));
        $username = User::normalizeUsername($this->username);
        $phone = User::normalizePhone($this->phone);
        $selectedPermissions = array_values(array_unique(array_filter(
            $this->selectedPermissions,
            static fn ($item): bool => is_string($item) && $item !== ''
        )));

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->userId),
            ],
            'username' => [
                'nullable',
                'string',
                'min:3',
                'max:50',
                'regex:/^[a-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($this->userId),
            ],
            'phone' => [
                'nullable',
                'string',
                'min:6',
                'max:25',
                'regex:/^[0-9]+$/',
                Rule::unique('users', 'phone')->ignore($this->userId),
            ],
            'role' => ['required', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'is_active' => ['required', 'boolean'],
            'use_custom_permissions' => ['required', 'boolean'],
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ];

        if ($this->userId === null || $password !== '' || $passwordConfirmation !== '') {
            $rules['password'] = [
                'required',
                'string',
                'confirmed',
                Password::min(6),
            ];
        }

        $validated = Validator::make([
            'name' => $this->name,
            'email' => $email,
            'username' => $username,
            'phone' => $phone,
            'role' => $this->role,
            'is_active' => $this->isActive,
            'use_custom_permissions' => $this->useCustomPermissions,
            'permissions' => $selectedPermissions,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], $rules, [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh pengguna lain.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik (.), garis bawah (_), atau tanda hubung (-).',
            'username.unique' => 'Username sudah digunakan oleh pengguna lain.',
            'phone.min' => 'Nomor telepon minimal 6 digit.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka.',
            'phone.unique' => 'Nomor telepon sudah digunakan oleh pengguna lain.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ])->validate();

        $this->reset(['password', 'passwordConfirmation']);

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

            if ($isSelf && ($currentRoles->count() !== 1 || ! $currentRoles->contains($validated['role']))) {
                throw ValidationException::withMessages([
                    'role' => 'Anda tidak dapat mengubah role akun sendiri.',
                ]);
            }

            if ($isSelf && $validated['use_custom_permissions']) {
                $missingSelfPerms = array_diff(['manage-users', 'manage-roles'], $validated['permissions']);
                if ($missingSelfPerms !== []) {
                    throw ValidationException::withMessages([
                        'permissions' => 'Anda tidak dapat mencabut hak akses Manajemen Pengguna/Role dari akun sendiri.',
                    ]);
                }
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

            if ($user->exists && $user->hasPermissionTo('manage-users')) {
                $willStillHaveManageUsers = $validated['is_active'] && (
                    $validated['use_custom_permissions']
                        ? in_array('manage-users', $validated['permissions'], true)
                        : Role::findByName($validated['role'], 'web')->hasPermissionTo('manage-users')
                );

                if (! $willStillHaveManageUsers) {
                    $otherManagers = User::query()
                        ->where('is_active', true)
                        ->where('id', '!=', $user->id)
                        ->get()
                        ->filter(fn (User $other): bool => $other->hasPermissionTo('manage-users'))
                        ->count();

                    if ($otherManagers === 0) {
                        throw ValidationException::withMessages([
                            'permissions' => 'Minimal harus ada satu pengguna aktif dengan hak akses Manajemen Pengguna.',
                        ]);
                    }
                }
            }

            $emailChanged = $user->exists && $user->email !== $validated['email'];
            $user->name = $validated['name'];
            $user->email = $validated['email'];
            $user->username = $validated['username'];
            $user->phone = $validated['phone'];
            $user->is_active = $validated['is_active'];
            $user->use_custom_permissions = $validated['use_custom_permissions'];

            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            if ($password !== '') {
                $user->password = $password;
            }

            $user->save();
            $user->syncRoles([$validated['role']]);

            if ($validated['use_custom_permissions']) {
                $user->syncPermissions($validated['permissions']);
            } else {
                $user->syncPermissions([]);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => $isNew ? 'user.created' : 'user.updated',
                'subject_type' => User::class,
                'subject_id' => $user->id,
                'properties' => [
                    'role' => $validated['role'],
                    'is_active' => $validated['is_active'],
                    'use_custom_permissions' => $validated['use_custom_permissions'],
                    'permissions_count' => $validated['use_custom_permissions'] ? count($validated['permissions']) : null,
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

        $editingUser = $this->userId !== null ? User::query()->findOrFail($this->userId) : null;
        $pageTitle = $editingUser === null ? 'Tambah pengguna' : 'Edit pengguna';

        return view('livewire.users.form', [
            'roles' => Role::query()->where('guard_name', 'web')->orderBy('name')->get(),
            'permissionGroups' => User::permissionGroups(),
            'editing' => $editingUser !== null,
        ])->layout('components.layouts.app', [
            'title' => $editingUser === null ? 'Tambah Pengguna' : 'Edit Pengguna',
            'pageTitle' => $pageTitle,
            'tabTitle' => $editingUser ? 'Edit: '.$editingUser->name : $pageTitle,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Manajemen pengguna', 'url' => route('users.index')],
                ['label' => $pageTitle],
            ],
        ]);
    }

    private function loadTemplatePermissions(string $roleName): void
    {
        $roleModel = Role::query()->where('name', $roleName)->where('guard_name', 'web')->first();
        $this->selectedPermissions = $roleModel
            ? $roleModel->permissions()->pluck('name')->values()->all()
            : [];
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
