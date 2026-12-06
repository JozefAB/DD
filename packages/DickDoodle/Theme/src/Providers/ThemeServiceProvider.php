<?php

namespace DickDoodle\Theme\Providers;

use DickDoodle\Studio\Repositories\SettingRepository;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class ThemeServiceProvider extends ServiceProvider
{
    /**
     * Register theme services.
     */
    public function register(): void {}

    /**
     * Bootstrap theme services.
     */
    public function boot(): void
    {
        View::composer('shop::components.layouts.footer.index', function ($view) {
            try {
                $updated = app(SettingRepository::class)->value('site_last_updated_at');
            } catch (QueryException) {
                $updated = null;
            }

            $view->with('studioFooterUpdated', $updated);
        });
    }
}
