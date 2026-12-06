<?php

namespace DickDoodle\Studio\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    /** @var string */
    protected $table = 'studio_audit_logs';

    /** @var string[] */
    protected $fillable = [
        'admin_id', 'action', 'subject_type', 'subject_id', 'reason', 'before', 'after',
    ];

    /** @var array<string, string> */
    protected $casts = ['before' => 'array', 'after' => 'array'];
}
