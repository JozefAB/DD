<?php

namespace DickDoodle\Studio\Models;

use DickDoodle\Studio\Contracts\Reservation as ReservationContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model implements ReservationContract
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'studio_reservations';

    /**
     * The attributes that are mass assignable.
     *
     * @var string[]
     */
    protected $fillable = [
        'artwork_id', 'cart_id', 'uuid', 'status', 'expires_at',
        'released_at', 'release_reason',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'expires_at' => 'datetime',
        'released_at' => 'datetime',
    ];

    /**
     * Artwork protected by the reservation.
     */
    public function artwork(): BelongsTo
    {
        return $this->belongsTo(ArtworkProxy::modelClass());
    }
}
