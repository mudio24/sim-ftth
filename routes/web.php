<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Livewire\ActivityLogs;
use App\Livewire\Areas\AreaForm;
use App\Livewire\Areas\Index as AreaIndex;
use App\Livewire\Areas\Show as AreaShow;
use App\Livewire\Dashboard;
use App\Livewire\Olts\Index as OltIndex;
use App\Livewire\Olts\OltForm;
use App\Livewire\Olts\Show as OltShow;
use App\Livewire\Pons\Index as PonIndex;
use App\Livewire\Pons\PonForm;
use App\Livewire\Pons\Show as PonShow;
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

    Route::prefix('areas')->name('areas.')->group(function () {
        Route::get('/', AreaIndex::class)->middleware('can:view-network')->name('index');
        Route::get('/create', AreaForm::class)->middleware('can:manage-network')->name('create');
        Route::get('/{area}', AreaShow::class)->middleware('can:view-network')->name('show');
        Route::get('/{area}/edit', AreaForm::class)->middleware('can:manage-network')->name('edit');
    });

    Route::prefix('olts')->name('olts.')->group(function () {
        Route::get('/', OltIndex::class)->middleware('can:view-network')->name('index');
        Route::get('/create', OltForm::class)->middleware('can:manage-network')->name('create');
        Route::get('/{olt}', OltShow::class)->middleware('can:view-network')->name('show');
        Route::get('/{olt}/edit', OltForm::class)->middleware('can:manage-network')->name('edit');
    });

    Route::prefix('pons')->name('pons.')->group(function () {
        Route::get('/', PonIndex::class)->middleware('can:view-network')->name('index');
        Route::get('/create', PonForm::class)->middleware('can:manage-network')->name('create');
        Route::get('/{pon}', PonShow::class)->middleware('can:view-network')->name('show');
        Route::get('/{pon}/edit', PonForm::class)->middleware('can:manage-network')->name('edit');
    });

    Route::middleware('can:manage-users')->prefix('users')->name('users.')->group(function () {
        Route::get('/', UserIndex::class)->name('index');
        Route::get('/create', UserForm::class)->name('create');
        Route::get('/{user}', UserShow::class)->name('show');
        Route::get('/{user}/edit', UserForm::class)->name('edit');
        Route::get('/{user}/reset-password', UserResetPassword::class)->name('reset-password');
    });
});
