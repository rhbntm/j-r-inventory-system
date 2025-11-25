<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\View;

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
        // Register observers
        \App\Models\SalesOrder::observe(\App\Observers\SalesOrderObserver::class);
        
        // Add sidebar toggle functionality to Filament
        if (class_exists(Filament::class)) {
            Filament::serving(function () {
                View::composer('filament::layout.base', function ($view) {
                    // Sidebar toggle script will be injected via header
                });
            });
        }
    }
}
