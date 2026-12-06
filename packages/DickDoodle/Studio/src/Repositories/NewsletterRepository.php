<?php

namespace DickDoodle\Studio\Repositories;

use DickDoodle\Studio\Models\NewsletterSubscriber;
use Webkul\Core\Eloquent\Repository;

class NewsletterRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return NewsletterSubscriber::class;
    }

    /**
     * Find a subscriber by normalized email address.
     */
    public function findByEmail(string $email): ?object
    {
        return $this->model->newQuery()->where('email', $email)->first();
    }

    /**
     * Find a pending subscriber by a confirmation token hash.
     */
    public function findPendingByToken(string $tokenHash): ?object
    {
        return $this->model->newQuery()
            ->where('confirmation_token_hash', $tokenHash)
            ->where('status', 'pending')
            ->first();
    }

    /**
     * Count confirmed subscribers.
     */
    public function subscribedCount(): int
    {
        return $this->model->newQuery()->where('status', 'subscribed')->count();
    }

    /**
     * Return permission-protected subscribers with optional search.
     */
    public function operational(?string $search = null)
    {
        return $this->model->newQuery()
            ->when($search, fn ($query) => $query->where('email', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->latest()
            ->paginate(25)
            ->withQueryString();
    }
}
