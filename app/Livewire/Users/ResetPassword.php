<?php

namespace App\Livewire\Users;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ResetPassword extends Component
{
    #[Locked]
    public int $userId;

    public string $password = '';

    public string $passwordConfirmation = '';

    public function mount(User $user): void
    {
        Gate::authorize('manage-users');
        abort_if($user->is(Auth::user()), 403);
        abort_if($user->hasRole('admin') && ! Auth::user()?->hasRole('admin'), 403);
        $this->userId = $user->id;
    }

    public function resetPassword()
    {
        Gate::authorize('manage-users');

        $password = $this->password;
        $passwordConfirmation = $this->passwordConfirmation;

        $validated = Validator::make([
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(6),
            ],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ])->validate();

        $this->reset(['password', 'passwordConfirmation']);

        $target = DB::transaction(function () use ($validated): User {
            $target = User::query()->lockForUpdate()->findOrFail($this->userId);
            abort_if($target->is(Auth::user()), 403);
            abort_if($target->hasRole('admin') && ! Auth::user()?->hasRole('admin'), 403);

            $target->password = $validated['password'];
            $target->save();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table'))
                    ->where('user_id', $target->id)
                    ->delete();
            }

            ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => 'user.password_reset',
                'subject_type' => User::class,
                'subject_id' => $target->id,
            ]);

            return $target;
        });

        session()->flash('status', 'Kata sandi pengguna berhasil direset.');

        return redirect()->route('users.show', $target);
    }

    public function render()
    {
        Gate::authorize('manage-users');
        $user = User::query()->findOrFail($this->userId);
        abort_if($user->is(Auth::user()), 403);
        abort_if($user->hasRole('admin') && ! Auth::user()?->hasRole('admin'), 403);

        return view('livewire.users.reset-password', compact('user'))
            ->layout('components.layouts.app', [
                'title' => 'Reset Kata Sandi',
                'pageTitle' => 'Reset kata sandi',
                'tabTitle' => 'Reset Sandi: '.$user->name,
                'breadcrumbs' => [
                    ['label' => 'Dashboard', 'url' => route('dashboard')],
                    ['label' => 'Manajemen pengguna', 'url' => route('users.index')],
                    ['label' => $user->name, 'url' => route('users.show', $user)],
                    ['label' => 'Reset kata sandi'],
                ],
            ]);
    }
}
