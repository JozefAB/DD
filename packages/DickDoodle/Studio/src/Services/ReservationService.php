<?php

namespace DickDoodle\Studio\Services;

use DickDoodle\Studio\Repositories\ArtworkRepository;
use DickDoodle\Studio\Repositories\ReservationRepository;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReservationService
{
    /**
     * Create a new service instance.
     */
    public function __construct(
        protected ArtworkRepository $artworks,
        protected ReservationRepository $reservations,
    ) {}

    /**
     * Atomically reserve an original for one cart.
     */
    public function reserve(int $artworkId, int $cartId): object
    {
        return DB::transaction(function () use ($artworkId, $cartId) {
            $artwork = $this->artworks->findForUpdate($artworkId);

            if (! $artwork || $artwork->status === 'sold') {
                throw new DomainException(trans('studio::app.reservations.unavailable'));
            }

            $active = $this->reservations->activeForArtwork($artworkId);

            if ($active && (int) $active->cart_id !== $cartId) {
                throw new DomainException(trans('studio::app.reservations.held'));
            }

            $reservation = $this->reservations->createOrRefresh($artworkId, $cartId, [
                'uuid' => (string) Str::uuid(),
                'status' => 'active',
                'expires_at' => now()->addMinutes(20),
                'released_at' => null,
                'release_reason' => null,
            ]);

            $this->artworks->update(['status' => 'reserved'], $artworkId);

            return $reservation;
        }, 3);
    }

    /**
     * Release a reservation and make an unsold artwork available.
     */
    public function release(object $reservation, string $reason): void
    {
        DB::transaction(function () use ($reservation, $reason) {
            $artwork = $this->artworks->findForUpdate((int) $reservation->artwork_id);

            $this->reservations->update([
                'status' => 'released',
                'released_at' => now(),
                'release_reason' => $reason,
            ], $reservation->id);

            if ($artwork && $artwork->status !== 'sold') {
                $this->artworks->update(['status' => 'available'], $artwork->id);
            }
        }, 3);
    }

    /**
     * Expire all elapsed reservations.
     */
    public function expireElapsed(): int
    {
        $expired = $this->reservations->expired();

        foreach ($expired as $reservation) {
            $this->release($reservation, 'expired');
        }

        return $expired->count();
    }

    /**
     * Permanently sell a reserved artwork for its owning cart.
     */
    public function markSold(int $artworkId, int $cartId): void
    {
        DB::transaction(function () use ($artworkId, $cartId) {
            $artwork = $this->artworks->findForUpdate($artworkId);
            $reservation = $this->reservations->activeForArtwork($artworkId);

            if (! $artwork || ! $reservation || (int) $reservation->cart_id !== $cartId) {
                throw new DomainException(trans('studio::app.reservations.invalid-finalisation'));
            }

            $this->reservations->update(['status' => 'converted'], $reservation->id);
            $this->artworks->update(['status' => 'sold', 'sold_at' => now()], $artworkId);
        }, 3);
    }
}
