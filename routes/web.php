<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\BrandingController;
use App\Http\Controllers\CustomerPhotoController;
use App\Http\Controllers\ImportExportController;
use App\Http\Controllers\OdpPhotoController;
use App\Livewire\ActivityLogs;
use App\Livewire\Areas\AreaForm;
use App\Livewire\Areas\Index as AreaIndex;
use App\Livewire\Areas\Show as AreaShow;
use App\Livewire\ConnectionHistories;
use App\Livewire\Customers\CustomerForm;
use App\Livewire\Customers\Index as CustomerIndex;
use App\Livewire\Customers\ManageConnection as CustomerManageConnection;
use App\Livewire\Customers\Show as CustomerShow;
use App\Livewire\Dashboard;
use App\Livewire\ImportExport\ImportWizard;
use App\Livewire\ImportExport\Index as ImportExportIndex;
use App\Livewire\ImportExport\ShowBatch as ImportExportShowBatch;
use App\Livewire\ImportExport\SqlImport;
use App\Livewire\Odcs\Index as OdcIndex;
use App\Livewire\Odcs\OdcForm;
use App\Livewire\Odcs\Show as OdcShow;
use App\Livewire\Odps\Index as OdpIndex;
use App\Livewire\Odps\ManagePorts as OdpManagePorts;
use App\Livewire\Odps\Map as OdpMap;
use App\Livewire\Odps\OdpForm;
use App\Livewire\Odps\Show as OdpShow;
use App\Livewire\Olts\Index as OltIndex;
use App\Livewire\Olts\OltForm;
use App\Livewire\Olts\Show as OltShow;
use App\Livewire\Pons\Index as PonIndex;
use App\Livewire\Pons\PonForm;
use App\Livewire\Pons\Show as PonShow;
use App\Livewire\Pops\Index as PopIndex;
use App\Livewire\Pops\PopForm;
use App\Livewire\Pops\Show as PopShow;
use App\Livewire\Profile;
use App\Livewire\Settings\Index as SettingsIndex;
use App\Livewire\Users\Index as UserIndex;
use App\Livewire\Users\ResetPassword as UserResetPassword;
use App\Livewire\Users\Show as UserShow;
use App\Livewire\Users\UserForm;
use Illuminate\Support\Facades\Route;

Route::get('/branding/logo', [BrandingController::class, 'logo'])->name('branding.logo');
Route::get('/pwa/manifest', [BrandingController::class, 'manifest'])->name('pwa.manifest');
Route::get('/manifest.webmanifest', [BrandingController::class, 'manifest'])->name('pwa.manifest.legacy');
Route::get('/branding/pwa-icon/{size}', [BrandingController::class, 'pwaIcon'])
    ->whereIn('size', ['192', '512', 'maskable-512'])
    ->name('pwa.icon');
Route::view('/offline', 'pwa.offline')->name('pwa.offline');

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
        Route::get('/', AreaIndex::class)->middleware('can:areas.view')->name('index');
        Route::get('/create', AreaForm::class)->middleware('can:areas.create')->name('create');
        Route::get('/{area}', AreaShow::class)->middleware('can:areas.view')->name('show');
        Route::get('/{area}/edit', AreaForm::class)->middleware('can:areas.edit')->name('edit');
    });

    Route::prefix('pops')->name('pops.')->group(function () {
        Route::get('/', PopIndex::class)->middleware('can:pops.view')->name('index');
        Route::get('/create', PopForm::class)->middleware('can:pops.create')->name('create');
        Route::get('/{pop}', PopShow::class)->middleware('can:pops.view')->name('show');
        Route::get('/{pop}/edit', PopForm::class)->middleware('can:pops.edit')->name('edit');
    });

    Route::prefix('olts')->name('olts.')->group(function () {
        Route::get('/', OltIndex::class)->middleware('can:olts.view')->name('index');
        Route::get('/create', OltForm::class)->middleware('can:olts.create')->name('create');
        Route::get('/{olt}', OltShow::class)->middleware('can:olts.view')->name('show');
        Route::get('/{olt}/edit', OltForm::class)->middleware('can:olts.edit')->name('edit');
    });

    Route::prefix('pons')->name('pons.')->group(function () {
        Route::get('/', PonIndex::class)->middleware('can:pons.view')->name('index');
        Route::get('/create', PonForm::class)->middleware('can:pons.create')->name('create');
        Route::get('/{pon}', PonShow::class)->middleware('can:pons.view')->name('show');
        Route::get('/{pon}/edit', PonForm::class)->middleware('can:pons.edit')->name('edit');
    });

    Route::prefix('odcs')->name('odcs.')->group(function () {
        Route::get('/', OdcIndex::class)->middleware('can:odcs.view')->name('index');
        Route::get('/create', OdcForm::class)->middleware('can:odcs.create')->name('create');
        Route::get('/{odc}', OdcShow::class)->middleware('can:odcs.view')->name('show');
        Route::get('/{odc}/edit', OdcForm::class)->middleware('can:odcs.edit')->name('edit');
    });

    Route::prefix('odps')->name('odps.')->group(function () {
        Route::get('/', OdpIndex::class)->middleware('can:odps.view')->name('index');
        Route::get('/create', OdpForm::class)->middleware('can:odps.create')->name('create');
        Route::get('/map', OdpMap::class)->middleware('can:map.view')->name('map');
        Route::get('/{odp}', OdpShow::class)->middleware('can:odps.view')->name('show');
        Route::get('/{odp}/edit', OdpForm::class)->middleware('can:odps.edit')->name('edit');
        Route::get('/{odp}/ports', OdpManagePorts::class)->middleware('can:odps.view')->name('ports');
        Route::get('/{odp}/photos/{photo}', [OdpPhotoController::class, 'show'])->middleware('can:odps.view')->name('photos.show');
    });

    Route::prefix('customers')->name('customers.')->group(function () {
        Route::get('/', CustomerIndex::class)->middleware('can:customers.view')->name('index');
        Route::get('/create', CustomerForm::class)->middleware('can:customers.create')->name('create');
        Route::get('/{customer}', CustomerShow::class)->middleware('can:customers.view')->name('show');
        Route::get('/{customer}/edit', CustomerForm::class)->middleware('can:customers.edit')->name('edit');
        Route::get('/{customer}/connection', CustomerManageConnection::class)->middleware('can:customers.connection')->name('connection');
        Route::get('/{customer}/photos/{type}', [CustomerPhotoController::class, 'show'])
            ->whereIn('type', \App\Models\Customer::photoTypes())
            ->middleware('can:customers.view')
            ->name('photos.show');
    });

    Route::get('/connection-histories', ConnectionHistories::class)
        ->middleware('can:view-connection-history')
        ->name('connection-histories.index');

    Route::middleware('can:import-export')->prefix('import-export')->name('import-export.')->group(function () {
        Route::get('/', ImportExportIndex::class)->name('index');
        Route::get('/import', ImportWizard::class)->middleware('can:import-data')->name('import');
        Route::get('/templates/{entity}', [ImportExportController::class, 'downloadTemplate'])->middleware('can:import-data')->name('template');
        Route::get('/export/{entity}', [ImportExportController::class, 'export'])->middleware('can:export-data')->name('export');
        Route::get('/batches/{batch}', ImportExportShowBatch::class)->name('batches.show');
        Route::get('/batches/{batch}/errors', [ImportExportController::class, 'downloadErrors'])->middleware('can:import-data')->name('batches.errors');

        Route::middleware('can:manage-sql-backup')->prefix('sql')->name('sql.')->group(function () {
            Route::get('/export', [ImportExportController::class, 'exportSql'])->name('export');
            Route::get('/import', SqlImport::class)->name('import');
            Route::get('/backups/{filename}', [ImportExportController::class, 'downloadSafetyBackup'])->name('backups.download');
        });
    });

    Route::middleware('can:manage-users')->prefix('users')->name('users.')->group(function () {
        Route::get('/', UserIndex::class)->name('index');
        Route::get('/create', UserForm::class)->name('create');
        Route::get('/{user}', UserShow::class)->name('show');
        Route::get('/{user}/edit', UserForm::class)->name('edit');
        Route::get('/{user}/reset-password', UserResetPassword::class)->name('reset-password');
    });

    Route::get('/settings', SettingsIndex::class)
        ->middleware('can:manage-settings')
        ->name('settings.index');
});
