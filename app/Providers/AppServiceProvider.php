<?php

namespace App\Providers;

use App\Http\View\Composers\NotificationComposer;
use App\Http\View\Composers\SidebarComposer;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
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
        if (
            $this->app->environment('production') ||
            str_starts_with((string) config('app.url'), 'https://') ||
            request()->header('x-forwarded-proto') === 'https'
        ) {
            URL::forceScheme('https');
        }

        // Gunakan Bootstrap 5 untuk template pagination
        Paginator::useBootstrapFive();

        // Daftarkan View Composer untuk Sidebar Dinamis dan Notifikasi Topbar
        View::composer(['layouts.sidebar', 'layouts.app'], SidebarComposer::class);
        View::composer('layouts.app', NotificationComposer::class);

        // Daftarkan Gate otomatis untuk integrasi RBAC (@can, $user->can(), Gate::allows())
        Gate::before(function ($user, $ability) {
            if (! $user) {
                return false;
            }

            // Evaluasi hak akses permission dinamis dari role user
            if (method_exists($user, 'hasPermission') && $user->hasPermission($ability)) {
                return true;
            }

            return null;
        });
    }
}
