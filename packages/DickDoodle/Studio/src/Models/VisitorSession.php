<?php

namespace DickDoodle\Studio\Models;

use Illuminate\Database\Eloquent\Model;

class VisitorSession extends Model
{
    /** @var string */
    protected $table = 'studio_visitor_sessions';

    /** @var string[] */
    protected $fillable = ['session_hash', 'visited_on', 'user_agent_family'];

    /** @var array<string, string> */
    protected $casts = ['visited_on' => 'date'];
}
