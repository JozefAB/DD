<?php

namespace DickDoodle\Studio\Repositories;

use Illuminate\Pagination\LengthAwarePaginator;
use Webkul\Product\Repositories\ProductRepository;

class StorefrontProductRepository extends ProductRepository
{
    /**
     * Keep lifecycle and medium filtering fresh regardless of repository caching.
     *
     * @var array<string>
     */
    protected $cacheExcept = ['paginate'];

    /**
     * Medium filter for the current catalogue query.
     */
    protected ?string $medium = null;

    /**
     * List standard Bagisto products with Studio lifecycle restrictions.
     */
    public function listing(?string $medium = null): LengthAwarePaginator
    {
        $this->medium = $medium;

        try {
            return $this->setSearchEngine('database')->getAll([
                'channel_id' => core()->getCurrentChannel()->id,
                'status' => 1,
                'visible_individually' => 1,
                'sort' => 'created_at-desc',
            ]);
        } finally {
            $this->medium = null;
            $this->resetScope();
        }
    }

    /**
     * Apply Studio exclusions before Bagisto counts and paginates the results.
     *
     * @return $this
     */
    protected function applyScope()
    {
        parent::applyScope();

        $this->model = $this->model
            ->whereNull('products.parent_id')
            ->whereNotExists(fn ($query) => $query->selectRaw('1')
                ->from('studio_artworks')
                ->whereColumn('studio_artworks.product_id', 'products.id')
                ->where('studio_artworks.status', '!=', 'available'))
            ->whereNotExists(fn ($query) => $query->selectRaw('1')
                ->from('studio_merchandise_offers')
                ->whereColumn('studio_merchandise_offers.product_id', 'products.id')
                ->where('studio_merchandise_offers.enabled', true))
            ->orderByDesc('products.id');

        if ($this->medium) {
            $mediums = match (strtolower($this->medium)) {
                'graphite', 'pencil' => ['graphite', 'pencil', 'pencil on paper', 'graphite on paper'],
                'charcoal' => ['charcoal', 'charcoal on paper'],
                'colour' => ['soft pastel', 'watercolour'],
                default => [strtolower($this->medium)],
            };
            $attribute = $this->attributeRepository->findOneByField('code', 'artwork_medium');

            $this->model = $this->model->whereHas('attribute_values', fn ($query) => $query
                ->where('attribute_id', $attribute->id)
                ->whereIn('text_value', $mediums));
        }

        return $this;
    }
}
