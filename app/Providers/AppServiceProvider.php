<?php

namespace App\Providers;

use App\Enums\CustomerStatus;
use App\Enums\OdpPortStatus;
use App\Http\Middleware\EnsureUserIsActive;
use App\Models\Area;
use App\Models\Customer;
use App\Models\ImportBatch;
use App\Models\Odc;
use App\Models\Odp;
use App\Models\OdpNote;
use App\Models\OdpPhoto;
use App\Models\OdpPort;
use App\Models\Olt;
use App\Models\Pon;
use App\Models\Pop;
use App\Models\User;
use App\Policies\AreaPolicy;
use App\Policies\CustomerPolicy;
use App\Policies\ImportBatchPolicy;
use App\Policies\OdcPolicy;
use App\Policies\OdpNotePolicy;
use App\Policies\OdpPhotoPolicy;
use App\Policies\OdpPolicy;
use App\Policies\OltPolicy;
use App\Policies\PonPolicy;
use App\Policies\PopPolicy;
use App\Services\AppSettingsService;
use App\Services\OdpCapacityService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AppSettingsService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Area::class, AreaPolicy::class);
        Gate::policy(Pop::class, PopPolicy::class);
        Gate::policy(Olt::class, OltPolicy::class);
        Gate::policy(Pon::class, PonPolicy::class);
        Gate::policy(Odc::class, OdcPolicy::class);
        Gate::policy(Odp::class, OdpPolicy::class);
        Gate::policy(OdpNote::class, OdpNotePolicy::class);
        Gate::policy(OdpPhoto::class, OdpPhotoPolicy::class);
        Gate::policy(Customer::class, CustomerPolicy::class);
        Gate::policy(ImportBatch::class, ImportBatchPolicy::class);

        Gate::define('view-network', fn (User $user): bool => $user->is_active && collect(User::networkViewPermissions())->contains(fn (string $p): bool => $user->hasPermissionTo($p)));
        Gate::define('manage-network', fn (User $user): bool => $user->is_active && collect([
            'areas.create', 'areas.edit', 'areas.delete',
            'pops.create', 'pops.edit', 'pops.delete',
            'olts.create', 'olts.edit', 'olts.delete',
            'pons.create', 'pons.edit', 'pons.delete',
            'odcs.create', 'odcs.edit', 'odcs.delete',
            'odps.create', 'odps.edit', 'odps.delete', 'odps.ports',
        ])->contains(fn (string $p): bool => $user->hasPermissionTo($p)));
        Gate::define('manage-customers', fn (User $user): bool => $user->is_active && collect([
            'customers.create', 'customers.edit', 'customers.delete', 'customers.connection',
        ])->contains(fn (string $p): bool => $user->hasPermissionTo($p)));
        Gate::define('import-export', fn (User $user): bool => $user->is_active && (
            $user->hasPermissionTo('import-data')
            || $user->hasPermissionTo('export-data')
            || $user->hasPermissionTo('manage-sql-backup')
        ));
        Gate::define('manage-users', fn (User $user): bool => $user->is_active && $user->hasPermissionTo('manage-users'));
        Gate::define('manage-roles', fn (User $user): bool => $user->is_active && $user->hasPermissionTo('manage-roles'));
        Gate::define('manage-sql-backup', fn (User $user): bool => $user->is_active && $user->hasPermissionTo('manage-sql-backup'));

        Livewire::addPersistentMiddleware([
            EnsureUserIsActive::class,
        ]);

        try {
            $settingsService = app(AppSettingsService::class);
            $timezone = (string) $settingsService->get('timezone', config('app.timezone', 'Asia/Jakarta'));
            if (in_array($timezone, timezone_identifiers_list(), true)) {
                config(['app.timezone' => $timezone]);
                date_default_timezone_set($timezone);
            }
            $brandName = trim((string) $settingsService->get('app_name', ''));
            if ($brandName !== '') {
                config(['app.name' => $brandName]);
            }
        } catch (Throwable) {
            // Safe ignore during unmigrated artisan boots.
        }

        View::composer(['components.layouts.app', 'components.layouts.guest', 'auth.login'], function (\Illuminate\View\View $view): void {
            try {
                $settings = app(AppSettingsService::class);
                $view->with('appBrand', $settings->branding());
            } catch (Throwable) {
                $view->with('appBrand', [
                    'app_name' => (string) config('app.name', 'SIM FTTH'),
                    'app_subtitle' => 'NOC Command Center',
                    'company_name' => 'ISP FTTH Operations',
                    'logo_url' => null,
                    'logo_mime' => 'image/png',
                ]);
            }
        });

        View::composer('components.layouts.app', function (\Illuminate\View\View $view): void {
            $settings = app(AppSettingsService::class);
            $nearFullThreshold = $settings->nearFullThreshold();
            $rxCriticalThreshold = $settings->rxCriticalThreshold();

            $alerts = [
                'total' => 0,
                'full_odps' => 0,
                'near_full_odps' => 0,
                'damaged_ports' => 0,
                'pending_customers' => 0,
                'critical_rx' => 0,
                'near_full_threshold' => $nearFullThreshold,
                'rx_critical_threshold' => $rxCriticalThreshold,
            ];

            if (Auth::check() && Gate::allows('view-network')) {
                try {
                    $flags = $settings->alertFlags();
                    $capacity = app(OdpCapacityService::class)->getDashboardSummary();
                    $fullOdps = $flags['full_odp'] ? (int) ($capacity['full'] ?? 0) : 0;
                    $nearFullOdps = $flags['near_full_odp'] ? (int) ($capacity['near_full'] ?? 0) : 0;
                    $damagedPorts = $flags['damaged_port']
                        ? OdpPort::query()->where('status', OdpPortStatus::Damaged->value)->count()
                        : 0;
                    $pendingCustomers = Customer::query()->where('status', CustomerStatus::Pending->value)->count();
                    $criticalRx = $flags['critical_rx']
                        ? Customer::query()->whereNotNull('rx_power_dbm')->where('rx_power_dbm', '<', $rxCriticalThreshold)->count()
                        : 0;

                    $alerts = [
                        'full_odps' => $fullOdps,
                        'near_full_odps' => $nearFullOdps,
                        'damaged_ports' => $damagedPorts,
                        'pending_customers' => $pendingCustomers,
                        'critical_rx' => $criticalRx,
                        'near_full_threshold' => $nearFullThreshold,
                        'rx_critical_threshold' => $rxCriticalThreshold,
                        'total' => $fullOdps + $nearFullOdps + $damagedPorts + $criticalRx,
                    ];
                } catch (Throwable) {
                    // Leave empty zero defaults when schema is unavailable.
                }
            }

            $view->with('nocAlerts', $alerts);
        });
    }
}
