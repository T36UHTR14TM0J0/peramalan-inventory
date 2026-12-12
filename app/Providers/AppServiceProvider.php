<?php

namespace App\Providers;

use App\Http\View\Composers\NotificationComposer;
use App\Http\View\Composers\SidebarComposer;
use Illuminate\Pagination\Paginator;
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

        // Daftarkan View Composer untuk Sidebar dan Notifikasi Topbar
        View::composer(['layouts.sidebar', 'layouts.app'], SidebarComposer::class);
        View::composer('layouts.app', NotificationComposer::class);
    }
}
