<?php

namespace DickDoodle\Studio\Repositories;

use DickDoodle\Studio\Contracts\Artwork;
use Webkul\Core\Eloquent\Repository;

class ArtworkRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return Artwork::class;
    }

    /**
     * Return a locked artwork row inside an active transaction.
     */
    public function findForUpdate(int $id): ?object
    {
        return $this->model->newQuery()->lockForUpdate()->find($id);
    }

    /**
     * Return publicly visible archive records.
     */
    public function publicArchive()
    {
        return $this->model->newQuery()
            ->with('product')
            ->whereNotNull('published_at')
            ->where('status', 'sold')
            ->orderByDesc('completion_date')
            ->get();
    }

    /**
     * Return all published works for homepage and administration.
     */
    public function published()
    {
        return $this->model->newQuery()
            ->with('product')
            ->whereNotNull('published_at')
            ->orderByDesc('completion_date')
            ->get();
    }

    /**
     * Return available artworks for the storefront.
     */
    public function available(?string $medium = null)
    {
        return $this->model->newQuery()
            ->with('product')
            ->where('status', 'available')
            ->when($medium, fn ($query) => $query->where('medium', $medium))
            ->orderByDesc('published_at')
            ->get();
    }

    /**
     * Find an artwork by its Bagisto product identifier.
     */
    public function findByProductId(int $productId): ?object
    {
        return $this->model->newQuery()->where('product_id', $productId)->first();
    }

    /**
     * Create an original's lifecycle record without replacing an existing state.
     */
    public function createForProduct(int $productId, array $data): object
    {
        return $this->model->newQuery()->firstOrCreate(['product_id' => $productId], $data);
    }
}
