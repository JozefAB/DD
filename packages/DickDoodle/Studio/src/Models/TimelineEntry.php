<?php

namespace DickDoodle\Studio\Models;

use Illuminate\Database\Eloquent\Model;

class TimelineEntry extends Model
{
    /** @var string */
    protected $table = 'studio_timeline_entries';

    /** @var string[] */
    protected $fillable = [
        'locale', 'date_label', 'title', 'summary', 'body', 'image_path',
        'source_notes', 'seo_title', 'seo_description', 'is_published', 'sort_order',
    ];

    /** @var array<string, string> */
    protected $casts = ['is_published' => 'boolean'];
}
