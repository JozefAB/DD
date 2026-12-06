<?php

namespace DickDoodle\Studio\Services;

use DickDoodle\Studio\Repositories\ArtworkRepository;
use DickDoodle\Studio\Repositories\EntitlementRepository;
use DickDoodle\Studio\Repositories\ReservationRepository;
use Illuminate\Support\Facades\DB;
use Webkul\Product\Repositories\ProductInventoryRepository;

class ArtworkLifecycleService
{
    /**
     * Create a new service instance.
     */
    public function __construct(
        protected ArtworkRepository $artworks,
        protected EntitlementRepository $entitlements,
        protected ReservationRepository $reservations,
        protected ProductInventoryRepository $inventories,
    ) {}

    /**
     * Explicitly restore a returned original and its single inventory unit.
     */
    public function relist(int $artworkId): object
    {
        return DB::transaction(function () use ($artworkId) {
            $artwork = $this->artworks->findForUpdate($artworkId);

            abort_unless($artwork, 404);

            if ($artwork->entitlement) {
                $this->entitlements->update(['status' => 'revoked'], $artwork->entitlement->id);
            }

            foreach ($this->reservations->findWhere(['artwork_id' => $artwork->id, 'status' => 'active']) as $reservation) {
                $this->reservations->update([
                    'status' => 'released',
                    'released_at' => now(),
                    'release_reason' => 'administrative relist',
                ], $reservation->id);
            }

            foreach ($this->inventories->findWhere(['product_id' => $artwork->product_id]) as $inventory) {
                $this->inventories->update(['qty' => 1], $inventory->id);
            }

            $this->artworks->update([
                'status' => 'available',
                'sold_at' => null,
                'relist_authorized_at' => now(),
            ], $artwork->id);

            return $this->artworks->find($artwork->id);
        }, 3);
    }
}
