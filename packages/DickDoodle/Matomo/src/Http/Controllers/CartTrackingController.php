<?php

namespace DickDoodle\Matomo\Http\Controllers;

use DickDoodle\Matomo\TrackingConfiguration;
use Illuminate\Http\JsonResponse;
use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Repositories\CartItemRepository;

class CartTrackingController
{
    /**
     * Expose only the current session's ecommerce measurement fields.
     */
    public function __invoke(TrackingConfiguration $configuration, CartItemRepository $items): JsonResponse
    {
        $options = $configuration->options();

        abort_unless($options && $options['enable_cart_tracking'], 404);

        $cart = Cart::getCart();

        return response()->json([
            'grand_total' => (float) ($cart?->grand_total ?? 0),
            'items' => $cart ? $items->findWhere(['cart_id' => $cart->id])->whereNull('parent_id')->map(fn ($item) => [
                'sku' => $item->sku,
                'name' => $item->name,
                'price' => (float) $item->price,
                'quantity' => (int) $item->quantity,
            ])->values()->all() : [],
        ])->header('Cache-Control', 'private, no-store, max-age=0');
    }
}
