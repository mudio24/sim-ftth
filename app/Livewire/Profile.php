<?php

namespace App\Livewire;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class Profile extends Component
{
    public string $name = '';

    public string $email = '';

    public string $username = '';

    public string $phone = '';

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    public function mount(): void
    {
        $user = $this->activeUser();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->username = (string) ($user->username ?? '');
        $this->phone = (string) ($user->phone ?? '');
    }

    public function saveProfile(): void
    {
        $user = $this->activeUser();
        $email = mb_strtolower(trim($this->email));
        $username = User::normalizeUsername($this->username);
        $phone = User::normalizePhone($this->phone);

        $validated = Validator::make([
            'name' => $this->name,
            'email' => $email,
            'username' => $username,
            'phone' => $phone,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'username' => ['nullable', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'min:6', 'max:25', 'regex:/^[0-9]+$/', Rule::unique('users', 'phone')->ignore($user->id)],
        ], [
            'email.unique' => 'Email sudah digunakan oleh pengguna lain.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik (.), underscore (_), atau tanda hubung (-).',
            'username.unique' => 'Username sudah digunakan oleh pengguna lain.',
            'phone.min' => 'Nomor telepon minimal 6 digit.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka.',
            'phone.unique' => 'Nomor telepon sudah digunakan oleh pengguna lain.',
        ])->validate();

        DB::transaction(function () use ($user, $validated): void {
            $emailChanged = $user->email !== $validated['email'];
            $user->name = $validated['name'];
            $user->email = $validated['email'];
            $user->username = $validated['username'];
            $user->phone = $validated['phone'];

            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            $user->save();
            ActivityLog::create([
                'user_id' => $user->id,
                'action' => 'profile.updated',
                'subject_type' => User::class,
                'subject_id' => $user->id,
            ]);
        });

        session()->flash('status', 'Profil berhasil diperbarui.');
    }

    public function changePassword(): void
    {
        $user = $this->activeUser();
        $input = [
            'current_password' => $this->currentPassword,
            'password' => $this->newPassword,
            'password_confirmation' => $this->newPasswordConfirmation,
        ];

        $validated = Validator::make($input, [
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', 'string', 'confirmed', Password::min(6)],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak cocok.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.min' => 'Kata sandi baru minimal 6 karakter.',
        ])->validate();

        $this->reset(['currentPassword', 'newPassword', 'newPasswordConfirmation']);

        DB::transaction(function () use ($user, $validated): void {
            $user->forceFill(['password' => $validated['password']])->save();
            ActivityLog::create([
                'user_id' => $user->id,
                'action' => 'profile.password_changed',
                'subject_type' => User::class,
                'subject_id' => $user->id,
            ]);
        });

        session()->flash('status', 'Kata sandi berhasil diubah.');
    }

    public function render()
    {
        $user = $this->activeUser();

        return view('livewire.profile', [
            'roles' => $user->getRoleNames(),
            'permissionGroups' => User::permissionGroups(),
            'permissionMatrix' => User::permissionMatrix(),
            'permissionExtras' => User::permissionExtras(),
            'effectivePermissions' => $user->getAllPermissions()->pluck('name')->all(),
            'useCustomPermissions' => (bool) $user->use_custom_permissions,
        ])->layout('components.layouts.app', [
            'title' => 'Profil',
            'pageTitle' => 'Profil pengguna',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Profil'],
            ],
        ]);
    }

    private function activeUser(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->is_active, 403);

        return $user;
    }
}
