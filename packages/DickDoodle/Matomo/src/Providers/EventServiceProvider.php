<?php

namespace DickDoodle\Matomo\Providers;

use DickDoodle\Matomo\TrackingConfiguration;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Sales\Repositories\OrderItemRepository;
use Webkul\Theme\ViewRenderEventManager;

class EventServiceProvider extends ServiceProvider
{
    /**
     * Register tracking hooks without changing the storefront layout.
     */
    public function boot(): void
    {
        Event::listen('bagisto.shop.layout.head.before', [$this, 'tracker']);
        Event::listen('bagisto.shop.layout.body.after', [$this, 'ecommerce']);
        Event::listen('bagisto.shop.checkout.success.image.before', [$this, 'order']);
    }

    /**
     * Initialise one tracker using validated channel settings.
     */
    public function tracker(ViewRenderEventManager $event): void
    {
        if ($options = app(TrackingConfiguration::class)->options()) {
            $event->addTemplate('matomo::trackers.tracker', $options);
        }
    }

    /**
     * Add page and product measurement, with optional cart listeners.
     */
    public function ecommerce(ViewRenderEventManager $event): void
    {
        if (! $options = app(TrackingConfiguration::class)->options()) {
            return;
        }

        $product = request()->routeIs('shop.product_or_category.index')
            ? app(ProductRepository::class)->findBySlug(urldecode(trim(request()->getPathInfo(), '/')))
            : null;

        $event->addTemplate('matomo::trackers.ecommerce', [
            'product' => $product ? [
                'sku' => $product->sku,
                'name' => $product->name,
                'price' => (float) $product->getTypeInstance()->getMinimalPrice(),
            ] : null,
            'enable_cart_tracking' => $options['enable_cart_tracking'],
        ]);
    }

    /**
     * Measure the checkout result using only ecommerce fields, never buyer data.
     */
    public function order(ViewRenderEventManager $event): void
    {
        $options = app(TrackingConfiguration::class)->options();
        $order = $event->getParam('order');

        if (! $options || ! $options['enable_cart_tracking'] || ! $order) {
            return;
        }

        $event->addTemplate('matomo::trackers.order', [
            'measurement' => [
                'id' => (string) $order->increment_id,
                'grand_total' => (float) $order->grand_total,
                'sub_total' => (float) $order->sub_total,
                'tax' => (float) $order->tax_amount,
                'shipping' => (float) $order->shipping_amount,
                'discount' => (float) $order->discount_amount,
                'items' => app(OrderItemRepository::class)->findWhere(['order_id' => $order->id])
                    ->whereNull('parent_id')->map(fn ($item) => [
                        'sku' => $item->sku ?? (string) $item->product_id,
                        'name' => $item->name,
                        'price' => (float) $item->price,
                        'quantity' => (int) $item->qty_ordered,
                    ])->values()->all(),
            ],
        ]);
    }
}
