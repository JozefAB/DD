<?php

namespace DickDoodle\Studio\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClaimToken extends Model
{
    /** @var string */
    protected $table = 'studio_claim_tokens';

    /** @var string[] */
    protected $fillable = ['entitlement_id', 'token_hash', 'expires_at', 'used_at'];

    /** @var array<string, string> */
    protected $casts = ['expires_at' => 'datetime', 'used_at' => 'datetime'];

    /**
     * Entitlement claimed by this token.
     */
    public function entitlement(): BelongsTo
    {
        return $this->belongsTo(EntitlementProxy::modelClass());
    }
}
