<?php

namespace DickDoodle\Studio\Services;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
use Webkul\Product\Contracts\Product;
use Webkul\Product\Models\ProductImageProxy;
use Webkul\Product\ProductImage;

class ArtworkProductImage extends ProductImage
{
    /**
     * Use the public artwork photograph when the standard gallery is empty.
     *
     * @param  Product|null  $product
     * @return array
     */
    public function getGalleryImages($product)
    {
        return parent::getGalleryImages($this->withPublicArtworkImage($product));
    }

    /**
     * Keep catalogue, cart, API and gallery image selection consistent.
     *
     * @param  Product|JsonResource|null  $product
     * @return array|null
     */
    public function getProductBaseImage($product, ?array $galleryImages = null)
    {
        return parent::getProductBaseImage($this->withPublicArtworkImage($product), $galleryImages);
    }

    /**
     * Supply a transient gallery image without changing saved product media.
     */
    protected function withPublicArtworkImage(?object $product): ?object
    {
        if ($product instanceof JsonResource) {
            $product = $product->resource;
        }

        if (! $product || $product->images->isNotEmpty()) {
            return $product;
        }

        $path = $product->public_artwork_photograph;

        if (
            ! is_string($path)
            || ! str_starts_with($path, 'product/'.$product->id.'/')
            || basename($path) !== substr($path, strlen('product/'.$product->id.'/'))
            || ! in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg', 'webp', 'gif', 'bmp'], true)
            || ! Storage::exists($path)
        ) {
            return $product;
        }

        $copy = clone $product;
        $imageClass = ProductImageProxy::modelClass();
        $copy->setRelation('images', $product->newCollection([
            new $imageClass(['path' => $path, 'alt_text' => $product->name]),
        ]));

        return $copy;
    }
}
