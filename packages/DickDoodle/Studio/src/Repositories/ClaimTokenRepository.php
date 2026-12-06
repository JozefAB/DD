<?php

namespace DickDoodle\Studio\Repositories;

use DickDoodle\Studio\Models\ClaimToken;
use Webkul\Core\Eloquent\Repository;

class ClaimTokenRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return ClaimToken::class;
    }

    /**
     * Find and lock an unused claim token.
     */
    public function lockUnused(string $tokenHash): ?object
    {
        return $this->model->newQuery()
            ->with('entitlement')
            ->where('token_hash', $tokenHash)
            ->whereNull('used_at')
            ->lockForUpdate()
            ->first();
    }

    /**
     * Find and lock a claim token, including an already-used token.
     */
    public function lockByHash(string $tokenHash): ?object
    {
        return $this->model->newQuery()
            ->with('entitlement')
            ->where('token_hash', $tokenHash)
            ->lockForUpdate()
            ->first();
    }

    /**
     * Revoke unused tokens for an entitlement.
     */
    public function revokeUnused(int $entitlementId): int
    {
        return $this->model->newQuery()
            ->where('entitlement_id', $entitlementId)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);
    }
}
