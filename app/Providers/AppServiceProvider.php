<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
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
        // Paginación en español con el estilo del sistema
        Paginator::defaultView('vendor.pagination.tropical');
        Paginator::defaultSimpleView('vendor.pagination.tropical');
    }
}
