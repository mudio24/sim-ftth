<?php

namespace App\Providers;

use App\Http\Middleware\EnsureUserIsActive;
use App\Models\Area;
use App\Models\Olt;
use App\Models\Pon;
use App\Models\User;
use App\Policies\AreaPolicy;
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

        Gate::define('manage-users', fn (User $user): bool => $user->is_active && $user->hasPermissionTo('manage-users'));
        Gate::define('manage-roles', fn (User $user): bool => $user->is_active && $user->hasPermissionTo('manage-roles'));

        Livewire::addPersistentMiddleware([
            EnsureUserIsActive::class,
        ]);
    }
}
