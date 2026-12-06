<?php

namespace DickDoodle\Matomo\Providers;

use Illuminate\Support\ServiceProvider;

class MatomoServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/system.php', 'core');
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'matomo');

        $this->loadTranslationsFrom(__DIR__.'/../../resources/lang', 'matomo');

        $this->loadRoutesFrom(__DIR__.'/../Routes/shop.php');

        $this->app->register(EventServiceProvider::class);
    }
}
