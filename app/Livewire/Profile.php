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

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    public function mount(): void
    {
        $user = $this->activeUser();
        $this->name = $user->name;
        $this->email = $user->email;
    }

    public function saveProfile(): void
    {
        $user = $this->activeUser();
        $this->email = mb_strtolower(trim($this->email));

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ], [
            'email.unique' => 'Email sudah digunakan oleh pengguna lain.',
        ]);

        DB::transaction(function () use ($user, $validated): void {
            $emailChanged = $user->email !== $validated['email'];
            $user->name = $validated['name'];
            $user->email = $validated['email'];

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
        $this->reset(['currentPassword', 'newPassword', 'newPasswordConfirmation']);

        $validated = Validator::make($input, [
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak cocok.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.min' => 'Kata sandi baru minimal 12 karakter.',
        ])->validate();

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
