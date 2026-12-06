<?php

namespace DickDoodle\Studio\Providers;

use DickDoodle\Studio\Console\Commands\ExpireReservations;
use DickDoodle\Studio\Http\Controllers\Admin\EditorialController;
use DickDoodle\Studio\Http\Controllers\Admin\StudioController;
use DickDoodle\Studio\Http\Controllers\CertificateController;
use DickDoodle\Studio\Http\Controllers\ClaimController;
use DickDoodle\Studio\Http\Controllers\ContentController;
use DickDoodle\Studio\Http\Controllers\NewsletterController;
use DickDoodle\Studio\Http\Controllers\OwnerArtworkController;
use DickDoodle\Studio\Http\Controllers\WebhookController;
use DickDoodle\Studio\Payments\PayPalSmartButton;
use DickDoodle\Studio\Services\ArtworkProductImage;
use DickDoodle\Studio\View\Composers\HomeComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Webkul\Core\Http\Middleware\NoCacheMiddleware;
use Webkul\Core\Http\Middleware\PreventRequestsDuringMaintenance;
use Webkul\Paypal\Payment\SmartButton as BagistoPayPalSmartButton;
use Webkul\Product\ProductImage;
use Webkul\Theme\ViewRenderEventManager;

class StudioServiceProvider extends ServiceProvider
{
    /**
     * Register package services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/studio.php', 'studio');
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/menu.php', 'menu.admin');
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/customer-menu.php', 'menu.customer');
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/acl.php', 'acl');
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/carriers.php', 'carriers');
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/system.php', 'core');
        $this->mergeConfigFrom(dirname(__DIR__).'/Config/payment-methods.php', 'payment_methods');
        $this->app->bind(BagistoPayPalSmartButton::class, PayPalSmartButton::class);
        $this->app->bind(ProductImage::class, ArtworkProductImage::class);
    }

    /**
     * Bootstrap package services.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/Database/Migrations');
        $this->loadTranslationsFrom(dirname(__DIR__).'/Resources/lang', 'studio');
        $this->loadViewsFrom(dirname(__DIR__).'/Resources/views', 'studio');

        $this->registerRateLimiters();
        $this->registerRoutes();
        $this->registerStorefrontExtensions();

        View::composer('shop::home.index', HomeComposer::class);

        $this->commands([ExpireReservations::class]);
        $this->app->booted(function () {
            $this->app->make(Schedule::class)
                ->command('studio:reservations:expire')
                ->everyMinute()
                ->withoutOverlapping();
        });

        $this->app->register(EventServiceProvider::class);
    }

    /**
     * Extend product forms through Bagisto's documented render events.
     */
    protected function registerStorefrontExtensions(): void
    {
        Event::listen('bagisto.shop.products.view.add_to_cart.before', static function (ViewRenderEventManager $manager) {
            $manager->addTemplate('studio::products.merchandise-context');
        });
        Event::listen('bagisto.shop.products.view.add_to_cart.after', static function (ViewRenderEventManager $manager) {
            $manager->addTemplate('studio::products.merchandise-offers');
        });
    }

    /**
     * Register Studio request rate limiters.
     */
    protected function registerRateLimiters(): void
    {
        RateLimiter::for('studio-newsletter', fn (Request $request) => Limit::perMinute(4)->by($request->ip()));
        RateLimiter::for('studio-claims', fn (Request $request) => Limit::perMinute(10)->by($request->user('customer')?->id ?: $request->ip()));
        RateLimiter::for('studio-certificates', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
        RateLimiter::for('studio-webhooks', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));
    }

    /**
     * Register public, customer, webhook, and administration routes.
     */
    protected function registerRoutes(): void
    {
        Route::middleware(['web', 'shop', PreventRequestsDuringMaintenance::class])->group(function () {
            Route::get('archive', [ContentController::class, 'archive'])->name('studio.archive.index');
            Route::get('drawings', [ContentController::class, 'drawings'])
                ->middleware(NoCacheMiddleware::class)
                ->name('studio.drawings.index');
            Route::get('timeline', [ContentController::class, 'timeline'])->name('studio.timeline.index');
            Route::get('journal', [ContentController::class, 'journal'])->name('studio.journal.index');
            Route::get('journal/feed.xml', [ContentController::class, 'rss'])->name('studio.journal.feed');
            Route::get('journal/{slug}', [ContentController::class, 'journalShow'])->name('studio.journal.show');

            Route::post('newsletter', [NewsletterController::class, 'store'])
                ->middleware('throttle:studio-newsletter')
                ->name('studio.newsletter.store');
            Route::get('newsletter/confirm/{token}', [NewsletterController::class, 'confirm'])
                ->middleware('throttle:studio-newsletter')
                ->name('studio.newsletter.confirm');
            Route::get('newsletter/unsubscribe/{subscriber}', [NewsletterController::class, 'unsubscribe'])
                ->middleware(['signed', 'throttle:studio-newsletter'])
                ->name('studio.newsletter.unsubscribe');

            Route::get('certificate/{uuid}', [CertificateController::class, 'verify'])
                ->middleware('throttle:studio-certificates')
                ->name('studio.certificates.show');
            Route::get('claim/{token}', [ClaimController::class, 'show'])
                ->middleware('throttle:studio-claims')
                ->name('studio.claims.show');
            Route::get('claim-link/resend', [ClaimController::class, 'resendForm'])
                ->middleware('throttle:studio-claims')
                ->name('studio.claims.resend-form');
            Route::post('claim-link/resend', [ClaimController::class, 'resend'])
                ->middleware('throttle:studio-claims')
                ->name('studio.claims.resend');
            Route::post('claim/{token}', [ClaimController::class, 'store'])
                ->middleware(['customer', 'throttle:studio-claims'])
                ->name('studio.claims.store');

            Route::middleware(['customer', NoCacheMiddleware::class])->prefix('customer/account')->group(function () {
                Route::get('artworks', [OwnerArtworkController::class, 'index'])->name('studio.owners.index');
                Route::get('artworks/{entitlementId}', [OwnerArtworkController::class, 'show'])->name('studio.owners.show');
                Route::get('artworks/{entitlementId}/certificate/{certificateId}', [OwnerArtworkController::class, 'certificate'])
                    ->name('studio.owners.certificate');
            });
        });

        Route::middleware('throttle:studio-webhooks')->prefix('studio/webhooks')->group(function () {
            Route::post('stripe', [WebhookController::class, 'stripe'])->name('studio.webhooks.stripe');
            Route::post('paypal', [WebhookController::class, 'paypal'])->name('studio.webhooks.paypal');
        });

        Route::middleware(['web', 'admin', NoCacheMiddleware::class])->prefix(config('app.admin_url').'/studio')->group(function () {
            Route::get('', [StudioController::class, 'index'])->name('admin.studio.index');
            Route::get('editorial', [EditorialController::class, 'index'])->name('admin.studio.editorial.index');
            Route::post('editorial/timeline', [EditorialController::class, 'storeTimeline'])->name('admin.studio.timeline.store');
            Route::post('editorial/timeline/{entry}', [EditorialController::class, 'updateTimeline'])->name('admin.studio.timeline.update');
            Route::delete('editorial/timeline/{entry}', [EditorialController::class, 'deleteTimeline'])->name('admin.studio.timeline.delete');
            Route::post('editorial/journal', [EditorialController::class, 'storeJournal'])->name('admin.studio.journal.store');
            Route::post('editorial/journal/{entry}', [EditorialController::class, 'updateJournal'])->name('admin.studio.journal.update');
            Route::delete('editorial/journal/{entry}', [EditorialController::class, 'deleteJournal'])->name('admin.studio.journal.delete');
            Route::post('editorial/settings', [EditorialController::class, 'settings'])->name('admin.studio.settings.update');
            Route::post('reservations/{reservationId}/release', [StudioController::class, 'releaseReservation'])
                ->name('admin.studio.reservations.release');
            Route::post('production/{jobId}', [StudioController::class, 'updateProductionJob'])
                ->name('admin.studio.production.update');
            Route::post('entitlements/{entitlementId}', [StudioController::class, 'updateEntitlement'])
                ->name('admin.studio.entitlements.update');
            Route::post('artworks/{artworkId}/relist', [StudioController::class, 'relistArtwork'])
                ->name('admin.studio.artworks.relist');
            Route::post('artworks/{artworkId}/production-asset', [StudioController::class, 'uploadProductionAsset'])
                ->name('admin.studio.production-assets.store');
            Route::get('artworks/{artworkId}/production-asset', [StudioController::class, 'productionAsset'])
                ->name('admin.studio.production-assets.show');
            Route::post('entitlements/{entitlementId}/certificate', [StudioController::class, 'replaceCertificate'])
                ->name('admin.studio.certificates.replace');
            Route::post('merchandise-offers', [StudioController::class, 'saveMerchandiseOffer'])
                ->name('admin.studio.merchandise-offers.store');
            Route::get('newsletter/subscribers.csv', [StudioController::class, 'subscribersCsv'])
                ->name('admin.studio.newsletter.csv');
        });
    }
}
