<?php

namespace DickDoodle\Studio\Listeners;

use DickDoodle\Studio\Repositories\ArtworkRepository;
use DickDoodle\Studio\Repositories\EntitlementRepository;
use DickDoodle\Studio\Repositories\MerchandiseOfferRepository;
use DickDoodle\Studio\Repositories\ProductionJobRepository;
use DickDoodle\Studio\Repositories\ReservationRepository;
use DickDoodle\Studio\Services\CertificateService;
use DickDoodle\Studio\Services\ClaimService;
use DickDoodle\Studio\Services\MerchandiseAccessService;
use DickDoodle\Studio\Services\ReservationService;
use DomainException;
use Illuminate\Support\Facades\Mail;
use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Repositories\CartItemRepository;
use Webkul\Sales\Repositories\OrderItemRepository;

class CommerceLifecycle
{
    /**
     * Create a new listener instance.
     */
    public function __construct(
        protected ArtworkRepository $artworks,
        protected ReservationRepository $reservations,
        protected EntitlementRepository $entitlements,
        protected CartItemRepository $cartItems,
        protected OrderItemRepository $orderItems,
        protected MerchandiseOfferRepository $merchandiseOffers,
        protected ProductionJobRepository $productionJobs,
        protected ReservationService $reservationService,
        protected ClaimService $claimService,
        protected CertificateService $certificateService,
        protected MerchandiseAccessService $merchandiseAccess,
    ) {}

    /**
     * Reserve any original newly present in a cart.
     */
    public function cartAdded(object $cart): void
    {
        $cartArtworkIds = collect($cart->items)
            ->map(fn ($item) => $this->artworks->findByProductId((int) $item->product_id))
            ->filter(fn ($artwork) => $artwork?->is_original)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach ($cart->items as $item) {
            $artwork = $this->artworks->findByProductId((int) $item->product_id);

            if ($artwork?->is_original) {
                try {
                    $this->reservationService->reserve($artwork->id, $cart->id);
                } catch (DomainException $exception) {
                    $this->cartItems->delete($item->id);

                    throw $exception;
                }

                continue;
            }

            $offers = $this->merchandiseOffers->enabledForProduct((int) $item->product_id);

            if ($offers->isEmpty()) {
                continue;
            }

            $artworkId = (int) ($item->additional['studio_artwork_id'] ?? 0);
            $offer = $offers->firstWhere('artwork_id', $artworkId);

            if (! $offer || ! $this->merchandiseAccess->allows(
                (int) $item->product_id,
                $artworkId,
                $cart->customer_id ? (int) $cart->customer_id : null,
                $cartArtworkIds,
            )) {
                $this->cartItems->delete($item->id);

                throw new DomainException(trans('studio::app.merchandise.unauthorised'));
            }

            $basePrice = round((float) $item->product->getTypeInstance()->getFinalPrice() * (10000 - $offer->discount_basis_points) / 10000, 4);
            $price = core()->convertPrice($basePrice);
            $additional = $item->additional;
            $additional['studio_artwork'] = [
                'id' => $artworkId,
                'archive_number' => $offer->artwork->archive_number,
                'title' => $offer->artwork->title,
                'public_image_path' => $offer->artwork->public_image_path,
            ];

            $this->cartItems->update([
                'custom_price' => $basePrice,
                'base_price' => $basePrice,
                'base_price_incl_tax' => $basePrice,
                'price' => $price,
                'price_incl_tax' => $price,
                'base_total' => $basePrice * $item->quantity,
                'base_total_incl_tax' => $basePrice * $item->quantity,
                'total' => $price * $item->quantity,
                'total_incl_tax' => $price * $item->quantity,
                'additional' => $additional,
            ], $item->id);
        }

        Cart::refreshCart();
        Cart::collectTotals();
    }

    /**
     * Release an original immediately before its cart line is removed.
     */
    public function cartDeleting(int $itemId): void
    {
        $item = $this->cartItems->find($itemId);

        if (! $item) {
            return;
        }

        $artwork = $this->artworks->findByProductId((int) $item->product_id);
        $reservation = $artwork
            ? $this->reservations->activeForCart($artwork->id, (int) $item->cart_id)
            : null;

        if ($reservation) {
            $this->reservationService->release($reservation, 'removed');
        }

        if ($artwork) {
            foreach ($this->cartItems->findWhere(['cart_id' => $item->cart_id]) as $cartItem) {
                if ((int) ($cartItem->additional['studio_artwork_id'] ?? 0) === (int) $artwork->id) {
                    $this->cartItems->delete($cartItem->id);
                }
            }
        }
    }

    /**
     * Convert original reservations and snapshot provenance on order creation.
     */
    public function orderSaved(object $order): void
    {
        foreach ($order->items as $item) {
            $artwork = $this->artworks->findByProductId((int) $item->product_id);

            if (! $artwork || ! $artwork->is_original) {
                continue;
            }

            $this->reservationService->markSold($artwork->id, (int) $order->cart_id);

            $additional = $item->additional ?? [];
            $additional['studio_artwork'] = [
                'id' => $artwork->id,
                'archive_number' => $artwork->archive_number,
                'title' => $artwork->title,
                'public_image_path' => $artwork->public_image_path,
            ];
            $this->orderItems->update(['additional' => $additional], $item->id);

            $this->entitlements->create([
                'artwork_id' => $artwork->id,
                'customer_id' => $order->customer_id,
                'order_id' => $order->id,
                'order_reference' => $order->increment_id,
                'guest_email' => $order->is_guest ? $order->customer_email : null,
                'status' => 'pending',
            ]);
        }

        foreach ($order->items as $item) {
            $artworkId = (int) ($item->additional['studio_artwork_id'] ?? 0);

            if (! $artworkId || ! $this->merchandiseOffers->findEnabled((int) $item->product_id, $artworkId)) {
                continue;
            }

            $artwork = $this->artworks->find($artworkId);
            $additional = $item->additional;
            $additional['studio_artwork'] = [
                'id' => $artwork->id,
                'archive_number' => $artwork->archive_number,
                'title' => $artwork->title,
                'public_image_path' => $artwork->public_image_path,
            ];
            $this->orderItems->update(['additional' => $additional], $item->id);
            $this->productionJobs->createForOrderItem([
                'artwork_id' => $artwork->id,
                'order_id' => $order->id,
                'order_item_id' => $item->id,
                'status' => $artwork->production_asset_path ? 'asset_ready' : 'pending',
                'artwork_snapshot' => $additional['studio_artwork'],
            ]);
        }
    }

    /**
     * Activate ownership and issue immutable certificates after invoicing.
     */
    public function invoiceSaved(object $invoice): void
    {
        $order = $invoice->order;

        foreach ($this->entitlements->forOrder($order->id) as $entitlement) {
            if ($entitlement->status === 'active') {
                continue;
            }

            $this->entitlements->update([
                'status' => 'active',
                'activated_at' => now(),
            ], $entitlement->id);

            $entitlement = $this->entitlements->find($entitlement->id);
            $buyerName = trim($order->customer_first_name.' '.$order->customer_last_name);
            $this->certificateService->issue($entitlement, $buyerName, $order->created_at->toDateString());

            if ($order->is_guest && $entitlement->guest_email) {
                $token = $this->claimService->issue($entitlement->id);
                $url = route('studio.claims.show', ['token' => $token]);

                Mail::raw(trans('studio::app.claims.email-body', ['url' => $url]), function ($message) use ($entitlement) {
                    $message->to($entitlement->guest_email)->subject(trans('studio::app.claims.email-subject'));
                });
            }
        }
    }
}
