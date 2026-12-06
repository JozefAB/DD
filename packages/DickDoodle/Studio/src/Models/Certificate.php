<?php

namespace DickDoodle\Studio\Models;

use DickDoodle\Studio\Contracts\Certificate as CertificateContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificate extends Model implements CertificateContract
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'studio_certificates';

    /**
     * The attributes that are mass assignable.
     *
     * @var string[]
     */
    protected $fillable = [
        'entitlement_id', 'uuid', 'snapshot', 'private_path', 'checksum',
        'issued_at', 'supersedes_id', 'superseded_at', 'superseded_reason',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'snapshot' => 'array',
        'issued_at' => 'datetime',
        'superseded_at' => 'datetime',
    ];

    /**
     * Entitlement represented by the certificate.
     */
    public function entitlement(): BelongsTo
    {
        return $this->belongsTo(EntitlementProxy::modelClass());
    }
}
