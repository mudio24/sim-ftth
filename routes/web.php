<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Livewire\ActivityLogs;
use App\Livewire\Dashboard;
use App\Livewire\Profile;
use App\Livewire\Users\Index as UserIndex;
use App\Livewire\Users\ResetPassword as UserResetPassword;
use App\Livewire\Users\Show as UserShow;
use App\Livewire\Users\UserForm;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/', fn () => redirect()->route('dashboard'))->name('home');
    Route::get('/dashboard', Dashboard::class)
        ->middleware('can:view-dashboard')
        ->name('dashboard');
    Route::get('/profile', Profile::class)->name('profile');
    Route::get('/activity-logs', ActivityLogs::class)
        ->middleware('can:view-activity-logs')
        ->name('activity-logs.index');

    Route::middleware('can:manage-users')->prefix('users')->name('users.')->group(function () {
        Route::get('/', UserIndex::class)->name('index');
        Route::get('/create', UserForm::class)->name('create');
        Route::get('/{user}', UserShow::class)->name('show');
        Route::get('/{user}/edit', UserForm::class)->name('edit');
        Route::get('/{user}/reset-password', UserResetPassword::class)->name('reset-password');
    });
});
