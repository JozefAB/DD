<?php

namespace DickDoodle\Studio\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\Product\Models\ProductProxy;

class MerchandiseOffer extends Model
{
    /** @var string */
    protected $table = 'studio_merchandise_offers';

    /** @var string[] */
    protected $fillable = ['artwork_id', 'product_id', 'discount_basis_points', 'enabled'];

    /** @var array<string, string> */
    protected $casts = ['enabled' => 'boolean'];

    /**
     * Bagisto merchandise product for the offer.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(ProductProxy::modelClass());
    }

    /**
     * Artwork personalised by the offer.
     */
    public function artwork(): BelongsTo
    {
        return $this->belongsTo(Artwork::class);
    }
}
