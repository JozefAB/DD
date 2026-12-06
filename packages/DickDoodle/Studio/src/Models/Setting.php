<?php

namespace DickDoodle\Studio\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    /** @var string */
    protected $table = 'studio_settings';

    /** @var string[] */
    protected $fillable = ['key', 'value'];
}
