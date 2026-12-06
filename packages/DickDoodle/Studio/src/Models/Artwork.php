<?php

namespace DickDoodle\Studio\Models;

use DickDoodle\Studio\Contracts\Artwork as ArtworkContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Webkul\Product\Models\ProductProxy;

class Artwork extends Model implements ArtworkContract
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'studio_artworks';

    /**
     * The attributes that are mass assignable.
     *
     * @var string[]
     */
    protected $fillable = [
        'product_id', 'archive_number', 'title', 'medium', 'dimensions',
        'completion_date', 'is_original', 'is_signed', 'is_dated',
        'is_numbered', 'certificate_status', 'status', 'public_image_path',
        'production_asset_path', 'published_at', 'sold_at', 'relist_authorized_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'completion_date' => 'date',
        'is_original' => 'boolean',
        'is_signed' => 'boolean',
        'is_dated' => 'boolean',
        'is_numbered' => 'boolean',
        'published_at' => 'datetime',
        'sold_at' => 'datetime',
        'relist_authorized_at' => 'datetime',
    ];

    /**
     * Reservations made for this artwork.
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(ReservationProxy::modelClass());
    }

    /**
     * Ownership entitlement for this artwork.
     */
    public function entitlement(): HasOne
    {
        return $this->hasOne(EntitlementProxy::modelClass());
    }

    /**
     * Bagisto catalogue product for the artwork.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(ProductProxy::modelClass());
    }
}
