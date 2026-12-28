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
            if (! Gate::allows('manage-roles')) {
                $this->role = 'teknisi';
                $this->useCustomPermissions = false;
            }
            $this->loadTemplatePermissions($this->role);

            return;
        }

        if ($user->hasRole('admin') && ! Auth::user()?->hasRole('admin')) {
            abort(403, 'Hanya Administrator yang dapat mengedit akun Administrator.');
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
        if (! Gate::allows('manage-roles')) {
            return;
        }

        if (! $this->useCustomPermissions) {
            $this->loadTemplatePermissions($value);
        }
    }

    public function updatedUseCustomPermissions(bool $value): void
    {
        if (! Gate::allows('manage-roles')) {
            return;
        }

        if (! $value) {
            $this->loadTemplatePermissions($this->role);
        } elseif ($this->selectedPermissions === []) {
            $this->loadTemplatePermissions($this->role);
        }
    }

    public function applyRoleTemplate(): void
    {
        Gate::authorize('manage-users');
        Gate::authorize('manage-roles');
        $this->loadTemplatePermissions($this->role);
    }

    public function selectAllPermissions(): void
    {
        Gate::authorize('manage-users');
        Gate::authorize('manage-roles');
        $this->useCustomPermissions = true;
        $perms = Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->pluck('name')
            ->all();

        if (! Auth::user()?->hasRole('admin')) {
            $perms = array_values(array_diff($perms, ['manage-sql-backup']));
        }

        $this->selectedPermissions = $perms;
    }

    public function clearPermissions(): void
    {
        Gate::authorize('manage-users');
        Gate::authorize('manage-roles');
        $this->useCustomPermissions = true;

        $this->selectedPermissions = $this->isEditingSelf()
            ? ['manage-users', 'manage-roles']
            : [];
    }

    public function togglePermissionGroup(string $groupName, bool $enable): void
    {
        Gate::authorize('manage-users');
        Gate::authorize('manage-roles');

        $groups = User::permissionGroups();
        if (! isset($groups[$groupName])) {
            return;
        }

        $groupKeys = array_keys($groups[$groupName]);
        $actorIsAdmin = (bool) Auth::user()?->hasRole('admin');
        $this->useCustomPermissions = true;

        if ($enable) {
            if (! $actorIsAdmin) {
                $groupKeys = array_values(array_diff($groupKeys, ['manage-sql-backup']));
            }
            $this->selectedPermissions = array_values(array_unique(array_merge($this->selectedPermissions, $groupKeys)));
        } else {
            $protected = $this->isEditingSelf() ? ['manage-users', 'manage-roles'] : [];
            $toRemove = array_diff($groupKeys, $protected);
            $this->selectedPermissions = array_values(array_diff($this->selectedPermissions, $toRemove));
        }
    }

    public function toggleModuleFullAccess(string $moduleKey, bool $enable): void
    {
        Gate::authorize('manage-users');
        Gate::authorize('manage-roles');

        $moduleKeys = User::modulePermissionKeys($moduleKey);
        if ($moduleKeys === []) {
            return;
        }

        $this->useCustomPermissions = true;

        if ($enable) {
            $this->selectedPermissions = array_values(array_unique(array_merge($this->selectedPermissions, $moduleKeys)));
        } else {
            $this->selectedPermissions = array_values(array_diff($this->selectedPermissions, $moduleKeys));
        }
    }

    public function addMissingDependencies(): void
    {
        Gate::authorize('manage-users');
        Gate::authorize('manage-roles');

        $missing = $this->computeMissingDependencies($this->selectedPermissions);
        if ($missing !== []) {
            $this->useCustomPermissions = true;
            $this->selectedPermissions = array_values(array_unique(array_merge($this->selectedPermissions, $missing)));
        }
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
        $canManageRoles = Gate::allows('manage-roles');
        $actorIsAdmin = (bool) $actor?->hasRole('admin');
        $statusMessage = '';

        $user = DB::transaction(function () use ($actor, $validated, $password, $canManageRoles, $actorIsAdmin, &$statusMessage): User {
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

            if ($user->exists && $user->hasRole('admin') && ! $actorIsAdmin) {
                abort(403, 'Hanya Administrator yang dapat mengubah akun Administrator.');
            }

            $currentRoles = $user->getRoleNames();
            $currentRole = $currentRoles->first() ?? 'teknisi';
            $currentDirectPermissions = $user->exists
                ? $user->permissions()->pluck('name')->sort()->values()->all()
                : [];
            $currentCustomMode = $user->exists ? (bool) $user->use_custom_permissions : false;

            if (! $canManageRoles) {
                $targetRole = $isNew ? 'teknisi' : $currentRole;
                $targetCustomMode = $isNew ? false : $currentCustomMode;
                $targetPermissions = $isNew ? [] : $currentDirectPermissions;

                if ($validated['role'] !== $targetRole || $validated['use_custom_permissions'] !== $targetCustomMode) {
                    throw ValidationException::withMessages([
                        'role' => 'Anda tidak memiliki izin Atur Role & Hak Akses untuk mengubah role atau mode akses.',
                    ]);
                }

                $validated['role'] = $targetRole;
                $validated['use_custom_permissions'] = $targetCustomMode;
                $validated['permissions'] = $targetPermissions;
            } else {
                if (! $actorIsAdmin && $validated['role'] === 'admin') {
                    throw ValidationException::withMessages([
                        'role' => 'Hanya Administrator yang dapat menetapkan role Admin.',
                    ]);
                }

                if (! $actorIsAdmin && $validated['use_custom_permissions']) {
                    $grantsSql = in_array('manage-sql-backup', $validated['permissions'], true)
                        && ! in_array('manage-sql-backup', $currentDirectPermissions, true);
                    if ($grantsSql) {
                        throw ValidationException::withMessages([
                            'permissions' => 'Hanya Administrator yang dapat memberikan izin Backup & Restore SQL.',
                        ]);
                    }
                }
            }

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

            $nextDirectPermissions = $validated['use_custom_permissions']
                ? collect($validated['permissions'])->unique()->sort()->values()->all()
                : [];
            $accessChanged = $user->exists && (
                $currentRole !== $validated['role']
                || $currentCustomMode !== $validated['use_custom_permissions']
                || $currentDirectPermissions !== $nextDirectPermissions
            );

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
                $user->syncPermissions($nextDirectPermissions);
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
                    'permissions_count' => $validated['use_custom_permissions'] ? count($nextDirectPermissions) : null,
                    'access_changed' => $accessChanged,
                ],
            ]);

            if (
                ($user->wasChanged('is_active') && ! $user->is_active)
                || $user->wasChanged('password')
                || ($accessChanged && ! $isSelf)
            ) {
                $this->invalidateSessions($user);
            }

            if ($isNew) {
                $statusMessage = 'Pengguna berhasil ditambahkan.';
            } elseif ($accessChanged) {
                $modeLabel = $validated['use_custom_permissions'] ? 'Custom ('.count($nextDirectPermissions).' izin)' : 'Template '.User::roleLabel($validated['role']);
                $statusMessage = "Perubahan pengguna disimpan. Hak akses diperbarui ke {$modeLabel}.";
            } else {
                $statusMessage = 'Perubahan pengguna berhasil disimpan.';
            }

            return $user;
        });

        session()->flash('status', $statusMessage);

        return redirect()->route('users.show', $user);
    }

    public function render()
    {
        Gate::authorize('manage-users');

        $editingUser = $this->userId !== null ? User::query()->findOrFail($this->userId) : null;
        $actorIsAdmin = (bool) Auth::user()?->hasRole('admin');
        if ($editingUser && $editingUser->hasRole('admin') && ! $actorIsAdmin) {
            abort(403, 'Hanya Administrator yang dapat mengedit akun Administrator.');
        }

        $pageTitle = $editingUser === null ? 'Tambah pengguna' : 'Edit pengguna';
        $rolesQuery = Role::query()->where('guard_name', 'web')->orderBy('name');
        if (! $actorIsAdmin) {
            $rolesQuery->where('name', '!=', 'admin');
        }

        $templatePermissions = $this->getTemplatePermissions($this->role);
        $permissionDiff = User::diffPermissions($this->selectedPermissions, $templatePermissions);
        $missingDependencies = $this->useCustomPermissions
            ? $this->computeMissingDependencies($this->selectedPermissions)
            : [];

        return view('livewire.users.form', [
            'roles' => $rolesQuery->get(),
            'permissionGroups' => User::permissionGroups(),
            'permissionMatrix' => User::permissionMatrix(),
            'permissionExtras' => User::permissionExtras(),
            'editing' => $editingUser !== null,
            'canManageRoles' => Gate::allows('manage-roles'),
            'actorIsAdmin' => $actorIsAdmin,
            'isEditingSelf' => $this->isEditingSelf(),
            'templatePermissions' => $templatePermissions,
            'permissionDiff' => $permissionDiff,
            'missingDependencies' => $missingDependencies,
            'lockedSelfPermissions' => $this->isEditingSelf() ? ['manage-users', 'manage-roles'] : [],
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

    private function isEditingSelf(): bool
    {
        return $this->userId !== null && $this->userId === Auth::id();
    }

    /**
     * @return list<string>
     */
    private function getTemplatePermissions(string $roleName): array
    {
        $roleModel = Role::query()->where('name', $roleName)->where('guard_name', 'web')->first();

        return $roleModel
            ? $roleModel->permissions()->pluck('name')->values()->all()
            : [];
    }

    /**
     * @param  list<string>  $selected
     * @return list<string>
     */
    private function computeMissingDependencies(array $selected): array
    {
        $missing = [];
        foreach (User::permissionDependencies() as $perm => $requires) {
            if (! in_array($perm, $selected, true)) {
                continue;
            }
            foreach ($requires as $req) {
                if (! in_array($req, $selected, true)) {
                    $missing[] = $req;
                }
            }
        }

        return array_values(array_unique($missing));
    }

    private function loadTemplatePermissions(string $roleName): void
    {
        $this->selectedPermissions = $this->getTemplatePermissions($roleName);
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
