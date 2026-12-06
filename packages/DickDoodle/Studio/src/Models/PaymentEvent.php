<?php

namespace DickDoodle\Studio\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentEvent extends Model
{
    /** @var string */
    protected $table = 'studio_payment_events';

    /** @var string[] */
    protected $fillable = [
        'provider', 'provider_event_id', 'payload_checksum', 'status',
        'processed_at', 'failure_message',
    ];

    /** @var array<string, string> */
    protected $casts = ['processed_at' => 'datetime'];
}
