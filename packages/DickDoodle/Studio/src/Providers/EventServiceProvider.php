<?php

namespace DickDoodle\Studio\Providers;

use DickDoodle\Studio\Listeners\CatalogProduct;
use DickDoodle\Studio\Listeners\CommerceLifecycle;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the package.
     *
     * @var array<string, array<int, array{0: class-string, 1: string}>>
     */
    protected $listen = [
        'catalog.product.create.after' => [[CatalogProduct::class, 'saved']],
        'catalog.product.update.after' => [[CatalogProduct::class, 'saved']],
        'checkout.cart.add.after' => [[CommerceLifecycle::class, 'cartAdded']],
        'checkout.cart.delete.before' => [[CommerceLifecycle::class, 'cartDeleting']],
        'checkout.order.save.after' => [[CommerceLifecycle::class, 'orderSaved']],
        'sales.invoice.save.after' => [[CommerceLifecycle::class, 'invoiceSaved']],
    ];
}
