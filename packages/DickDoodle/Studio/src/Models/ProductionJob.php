<?php

namespace DickDoodle\Studio\Models;

use Illuminate\Database\Eloquent\Model;

class ProductionJob extends Model
{
    /** @var string */
    protected $table = 'studio_production_jobs';

    /** @var string[] */
    protected $fillable = [
        'artwork_id', 'order_id', 'order_item_id', 'status',
        'artwork_snapshot', 'dispatched_at',
    ];

    /** @var array<string, string> */
    protected $casts = ['artwork_snapshot' => 'array', 'dispatched_at' => 'datetime'];
}
