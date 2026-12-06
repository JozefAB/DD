<?php

namespace DickDoodle\Studio\Repositories;

use DickDoodle\Studio\Models\VisitorSession;
use Webkul\Core\Eloquent\Repository;

class VisitorRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return VisitorSession::class;
    }

    /**
     * Record a session once and return whether it was new.
     */
    public function recordOnce(array $data): bool
    {
        return $this->model->newQuery()->insertOrIgnore($data) === 1;
    }

    /**
     * Return the all-time unique session count.
     */
    public function total(): int
    {
        return $this->model->newQuery()->count();
    }

    /**
     * Return recent daily unique-session counts.
     */
    public function daily(int $days = 30)
    {
        return $this->model->newQuery()
            ->selectRaw('visited_on, COUNT(*) as total')
            ->where('visited_on', '>=', now()->subDays($days)->toDateString())
            ->groupBy('visited_on')
            ->orderByDesc('visited_on')
            ->get();
    }
}
