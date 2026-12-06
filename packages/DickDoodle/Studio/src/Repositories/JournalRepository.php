<?php

namespace DickDoodle\Studio\Repositories;

use DickDoodle\Studio\Contracts\JournalEntry;
use Webkul\Core\Eloquent\Repository;

class JournalRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return JournalEntry::class;
    }

    /**
     * Return currently published entries for a locale.
     */
    public function published(string $locale, int $limit = 20)
    {
        return $this->model->newQuery()
            ->where('locale', $locale)
            ->whereIn('status', ['scheduled', 'published'])
            ->where('published_at', '<=', now())
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Find one published entry by slug.
     */
    public function publishedBySlug(string $locale, string $slug): ?object
    {
        return $this->model->newQuery()
            ->where('locale', $locale)
            ->where('slug', $slug)
            ->whereIn('status', ['scheduled', 'published'])
            ->where('published_at', '<=', now())
            ->first();
    }
}
