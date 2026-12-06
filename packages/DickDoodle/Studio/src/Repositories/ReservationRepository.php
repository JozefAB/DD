<?php

namespace DickDoodle\Studio\Repositories;

use DickDoodle\Studio\Contracts\Reservation;
use Webkul\Core\Eloquent\Repository;

class ReservationRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return Reservation::class;
    }

    /**
     * Return a current active reservation for an artwork.
     */
    public function activeForArtwork(int $artworkId): ?object
    {
        return $this->model->newQuery()
            ->where('artwork_id', $artworkId)
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->first();
    }

    /**
     * Return expired active reservations.
     */
    public function expired()
    {
        return $this->model->newQuery()
            ->where('status', 'active')
            ->where('expires_at', '<=', now())
            ->get();
    }

    /**
     * Create or refresh the reservation belonging to one cart.
     */
    public function createOrRefresh(int $artworkId, int $cartId, array $data): object
    {
        return $this->model->newQuery()->updateOrCreate(
            ['artwork_id' => $artworkId, 'cart_id' => $cartId],
            $data,
        );
    }

    /**
     * Return an active reservation belonging to a cart.
     */
    public function activeForCart(int $artworkId, int $cartId): ?object
    {
        return $this->model->newQuery()
            ->where('artwork_id', $artworkId)
            ->where('cart_id', $cartId)
            ->where('status', 'active')
            ->first();
    }
}
