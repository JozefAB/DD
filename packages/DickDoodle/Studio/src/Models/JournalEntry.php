<?php

namespace DickDoodle\Studio\Models;

use DickDoodle\Studio\Contracts\JournalEntry as JournalEntryContract;
use Illuminate\Database\Eloquent\Model;

class JournalEntry extends Model implements JournalEntryContract
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'studio_journal_entries';

    /**
     * The attributes that are mass assignable.
     *
     * @var string[]
     */
    protected $fillable = [
        'locale', 'slug', 'title', 'excerpt', 'body', 'author',
        'hero_image_path', 'hero_alt', 'status', 'published_at',
        'seo_title', 'seo_description', 'feature_on_homepage',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'published_at' => 'datetime',
        'feature_on_homepage' => 'boolean',
    ];
}
