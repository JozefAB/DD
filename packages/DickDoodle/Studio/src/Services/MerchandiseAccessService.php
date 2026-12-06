<?php

namespace DickDoodle\Studio\Services;

use DickDoodle\Studio\Repositories\EntitlementRepository;
use DickDoodle\Studio\Repositories\MerchandiseOfferRepository;

class MerchandiseAccessService
{
    /**
     * Create a new service instance.
     */
    public function __construct(
        protected EntitlementRepository $entitlements,
        protected MerchandiseOfferRepository $offers,
    ) {}

    /**
     * Determine whether a customer may purchase artwork-specific merchandise.
     */
    public function allows(int $productId, int $artworkId, ?int $customerId, array $cartArtworkIds): bool
    {
        if (! $this->offers->findEnabled($productId, $artworkId)) {
            return false;
        }

        if (in_array($artworkId, $cartArtworkIds, true)) {
            return true;
        }

        return $customerId
            && $this->entitlements->activeForArtworkAndCustomer($artworkId, $customerId);
    }
}
