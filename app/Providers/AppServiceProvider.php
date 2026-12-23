<?php

namespace App\Providers;

use App\Services\Cart;
use App\View\Components\MobileNavLink;
use App\View\Components\NavLink;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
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
    public function boot()
    {
        Schema::defaultStringLength(191);

        // Share cart count with all views
        View::composer('*', function ($view) {
            $view->with('cartCount', app(Cart::class)->count(request()));
        });

        // // Blade components
        // Blade::component('nav-link', NavLink::class);
        // Blade::component('mobile-nav-link', MobileNavLink::class);
    }
}
