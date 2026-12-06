<?php

namespace DickDoodle\Studio\Listeners;

use DickDoodle\Studio\Repositories\ArtworkRepository;

class CatalogProduct
{
    /**
     * Create a product listener instance.
     */
    public function __construct(protected ArtworkRepository $artworks) {}

    /**
     * Connect completed original-product saves to the Studio lifecycle.
     */
    public function saved(object $product): void
    {
        if ($product->parent_id || ! $product->is_original_work) {
            return;
        }

        $data = [
            'archive_number' => $product->archive_number,
            'title' => $product->name,
            'medium' => $product->artwork_medium,
            'dimensions' => $product->artwork_dimensions,
            'completion_date' => $product->completion_date,
        ];

        if (collect($data)->contains(fn ($value) => blank($value))) {
            return;
        }

        $artwork = $this->artworks->findByProductId($product->id);

        if ($artwork?->status === 'sold') {
            return;
        }

        $data += [
            'is_original' => true,
            'is_signed' => (bool) $product->is_signed,
            'is_dated' => (bool) $product->is_dated,
            'is_numbered' => (bool) $product->is_numbered,
            'certificate_status' => $product->certificate_status ?: 'pending',
            'public_image_path' => $product->images->first()?->path ?: $product->public_artwork_photograph,
            'published_at' => $artwork?->published_at ?? ($product->status ? now() : null),
        ];

        if ($artwork) {
            $this->artworks->update($data, $artwork->id);
        } else {
            $this->artworks->createForProduct($product->id, $data + ['status' => 'available']);
        }
    }
}
