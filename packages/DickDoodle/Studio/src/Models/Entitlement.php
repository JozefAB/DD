<?php

namespace DickDoodle\Studio\Models;

use DickDoodle\Studio\Contracts\Entitlement as EntitlementContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Entitlement extends Model implements EntitlementContract
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'studio_entitlements';

    /**
     * The attributes that are mass assignable.
     *
     * @var string[]
     */
    protected $fillable = [
        'artwork_id', 'customer_id', 'order_id', 'order_reference',
        'guest_email', 'status', 'activated_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = ['activated_at' => 'datetime'];

    /**
     * Artwork represented by the entitlement.
     */
    public function artwork(): BelongsTo
    {
        return $this->belongsTo(ArtworkProxy::modelClass());
    }

    /**
     * Certificates issued for the entitlement.
     */
    public function certificates(): HasMany
    {
        return $this->hasMany(CertificateProxy::modelClass());
    }
}
