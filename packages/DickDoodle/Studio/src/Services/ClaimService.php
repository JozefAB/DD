<?php

namespace DickDoodle\Studio\Services;

use DickDoodle\Studio\Repositories\ClaimTokenRepository;
use DickDoodle\Studio\Repositories\EntitlementRepository;
use DomainException;
use Illuminate\Support\Facades\DB;

class ClaimService
{
    /**
     * Create a new service instance.
     */
    public function __construct(
        protected ClaimTokenRepository $tokens,
        protected EntitlementRepository $entitlements,
    ) {}

    /**
     * Issue a single-use claim token and return its plaintext once.
     */
    public function issue(int $entitlementId): string
    {
        $token = bin2hex(random_bytes(32));

        DB::transaction(function () use ($entitlementId, $token) {
            $this->tokens->revokeUnused($entitlementId);
            $this->tokens->create([
                'entitlement_id' => $entitlementId,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addDays(30),
            ]);
        });

        return $token;
    }

    /**
     * Attach an entitlement to the authenticated customer exactly once.
     */
    public function claim(string $token, int $customerId): object
    {
        return DB::transaction(function () use ($token, $customerId) {
            $claim = $this->tokens->lockByHash(hash('sha256', $token));

            if (! $claim || ($claim->expires_at->isPast() && ! $claim->used_at)) {
                throw new DomainException(trans('studio::app.claims.invalid'));
            }

            $entitlement = $claim->entitlement;

            if ($claim->used_at && (int) $entitlement->customer_id === $customerId) {
                return $entitlement;
            }

            if ($claim->used_at) {
                throw new DomainException(trans('studio::app.claims.invalid'));
            }

            if ($entitlement->customer_id && (int) $entitlement->customer_id !== $customerId) {
                throw new DomainException(trans('studio::app.claims.already-owned'));
            }

            $this->entitlements->update([
                'customer_id' => $customerId,
                'guest_email' => null,
                'status' => 'active',
                'activated_at' => $entitlement->activated_at ?? now(),
            ], $entitlement->id);
            $this->tokens->update(['used_at' => now()], $claim->id);

            return $this->entitlements->find($entitlement->id);
        }, 3);
    }
}
