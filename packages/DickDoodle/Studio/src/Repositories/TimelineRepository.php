<?php

namespace DickDoodle\Studio\Repositories;

use DickDoodle\Studio\Models\TimelineEntry;
use Webkul\Core\Eloquent\Repository;

class TimelineRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return TimelineEntry::class;
    }

    /**
     * Return published timeline entries in configured order.
     */
    public function published(string $locale)
    {
        return $this->model->newQuery()
            ->where('locale', $locale)
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->get();
    }
}
