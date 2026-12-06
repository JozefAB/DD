<?php

namespace DickDoodle\Studio\Models;

use Illuminate\Database\Eloquent\Model;

class NewsletterSubscriber extends Model
{
    /** @var string */
    protected $table = 'studio_newsletter_subscribers';

    /** @var string[] */
    protected $fillable = [
        'email', 'locale', 'status', 'confirmation_token_hash', 'consented_at',
        'consent_source', 'confirmed_at', 'unsubscribed_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'consented_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'unsubscribed_at' => 'datetime',
    ];
}
