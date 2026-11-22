<?php

namespace App\Providers;

use App\Http\View\Composers\SidebarComposer;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        // Gunakan Bootstrap 5 untuk template pagination
        Paginator::useBootstrapFive();

        // Daftarkan View Composer untuk Sidebar Dinamis
        View::composer(['layouts.sidebar', 'layouts.app'], SidebarComposer::class);

        // Daftarkan Gate otomatis untuk integrasi RBAC (@can, $user->can(), Gate::allows())
        Gate::before(function ($user, $ability) {
            if (! $user) {
                return false;
            }

            // Admin Pusat memiliki akses penuh ke seluruh fitur (Super Admin Bypass)
            if (method_exists($user, 'hasRole') && $user->hasRole('Admin Pusat')) {
                return true;
            }

            // Evaluasi hak akses permission dinamis dari role user
            if (method_exists($user, 'hasPermission') && $user->hasPermission($ability)) {
                return true;
            }

            return null;
        });
    }
}
