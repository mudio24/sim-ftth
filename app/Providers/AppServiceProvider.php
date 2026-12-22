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
        //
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

        Gate::define('manage-users', fn (User $user): bool => $user->is_active && $user->hasPermissionTo('manage-users'));
        Gate::define('manage-roles', fn (User $user): bool => $user->is_active && $user->hasPermissionTo('manage-roles'));
        Gate::define('manage-sql-backup', fn (User $user): bool => $user->is_active && $user->hasRole('admin'));

        Livewire::addPersistentMiddleware([
            EnsureUserIsActive::class,
        ]);

        View::composer('components.layouts.app', function (\Illuminate\View\View $view): void {
            $alerts = [
                'total' => 0,
                'full_odps' => 0,
                'near_full_odps' => 0,
                'damaged_ports' => 0,
                'pending_customers' => 0,
                'critical_rx' => 0,
            ];

            if (Auth::check() && Gate::allows('view-network')) {
                try {
                    $capacity = app(OdpCapacityService::class)->getDashboardSummary();
                    $damagedPorts = OdpPort::query()->where('status', OdpPortStatus::Damaged->value)->count();
                    $pendingCustomers = Customer::query()->where('status', CustomerStatus::Pending->value)->count();
                    $criticalRx = Customer::query()->whereNotNull('rx_power_dbm')->where('rx_power_dbm', '<', -27)->count();

                    $alerts = [
                        'full_odps' => (int) ($capacity['full'] ?? 0),
                        'near_full_odps' => (int) ($capacity['near_full'] ?? 0),
                        'damaged_ports' => $damagedPorts,
                        'pending_customers' => $pendingCustomers,
                        'critical_rx' => $criticalRx,
                        'total' => (int) ($capacity['full'] ?? 0) + (int) ($capacity['near_full'] ?? 0) + $damagedPorts + $criticalRx,
                    ];
                } catch (Throwable) {
                    // Leave empty zero defaults when schema is unavailable.
                }
            }

            $view->with('nocAlerts', $alerts);
        });
    }
}
