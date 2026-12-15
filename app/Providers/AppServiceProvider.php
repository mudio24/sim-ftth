<?php

namespace App\Providers;

use App\Http\Middleware\EnsureUserIsActive;
use App\Models\Area;
use App\Models\Customer;
use App\Models\ImportBatch;
use App\Models\Odp;
use App\Models\OdpNote;
use App\Models\OdpPhoto;
use App\Models\Olt;
use App\Models\Pon;
use App\Models\User;
use App\Policies\AreaPolicy;
use App\Policies\CustomerPolicy;
use App\Policies\ImportBatchPolicy;
use App\Policies\OdpNotePolicy;
use App\Policies\OdpPhotoPolicy;
use App\Policies\OdpPolicy;
use App\Policies\OltPolicy;
use App\Policies\PonPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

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
        Gate::policy(Olt::class, OltPolicy::class);
        Gate::policy(Pon::class, PonPolicy::class);
        Gate::policy(Odp::class, OdpPolicy::class);
        Gate::policy(OdpNote::class, OdpNotePolicy::class);
        Gate::policy(OdpPhoto::class, OdpPhotoPolicy::class);
        Gate::policy(Customer::class, CustomerPolicy::class);
        Gate::policy(ImportBatch::class, ImportBatchPolicy::class);

        Gate::define('manage-users', fn (User $user): bool => $user->is_active && $user->hasPermissionTo('manage-users'));
        Gate::define('manage-roles', fn (User $user): bool => $user->is_active && $user->hasPermissionTo('manage-roles'));

        Livewire::addPersistentMiddleware([
            EnsureUserIsActive::class,
        ]);
    }
}
