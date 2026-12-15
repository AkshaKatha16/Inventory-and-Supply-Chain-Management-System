<?php

namespace App\Providers;

use App\Support\RoleNavigation;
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
        View::composer(['layouts.app', 'dashboards.*'], function ($view): void {
            $user = auth()->user();

            if ($user !== null && ! $view->offsetExists('navigation')) {
                $view->with('navigation', RoleNavigation::for($user->role));
            }
        });
    }
}
