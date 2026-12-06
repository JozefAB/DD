<?php

namespace DickDoodle\Studio\Providers;

use DickDoodle\Studio\Models\Artwork;
use DickDoodle\Studio\Models\Certificate;
use DickDoodle\Studio\Models\Entitlement;
use DickDoodle\Studio\Models\JournalEntry;
use DickDoodle\Studio\Models\Reservation;
use Webkul\Core\Providers\CoreModuleServiceProvider;

class ModuleServiceProvider extends CoreModuleServiceProvider
{
    /**
     * Models registered with Concord.
     *
     * @var class-string[]
     */
    protected $models = [
        Artwork::class,
        Reservation::class,
        Entitlement::class,
        Certificate::class,
        JournalEntry::class,
    ];
}
