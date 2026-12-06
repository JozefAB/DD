<?php

namespace DickDoodle\Studio\Repositories;

use DickDoodle\Studio\Models\MerchandiseOffer;
use Webkul\Core\Eloquent\Repository;

class MerchandiseOfferRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return MerchandiseOffer::class;
    }

    /**
     * Return enabled merchandise for an artwork.
     */
    public function enabledForArtwork(int $artworkId)
    {
        return $this->model->newQuery()
            ->with('product')
            ->where('artwork_id', $artworkId)
            ->where('enabled', true)
            ->get();
    }

    /**
     * Find an enabled offer by merchandise product and artwork.
     */
    public function findEnabled(int $productId, int $artworkId): ?object
    {
        return $this->model->newQuery()
            ->where('product_id', $productId)
            ->where('artwork_id', $artworkId)
            ->where('enabled', true)
            ->first();
    }

    /**
     * Return enabled artwork offers using a merchandise product.
     */
    public function enabledForProduct(int $productId)
    {
        return $this->model->newQuery()
            ->where('product_id', $productId)
            ->where('enabled', true)
            ->get();
    }

    /**
     * Return every offer for authorised Studio administration.
     */
    public function allOperational()
    {
        return $this->model->newQuery()->with(['artwork', 'product'])->latest()->get();
    }
}
