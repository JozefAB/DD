<?php

namespace DickDoodle\Studio\Services;

use DickDoodle\Studio\Repositories\EntitlementRepository;
use DickDoodle\Studio\Repositories\PaymentEventRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\OrderTransactionRepository;

class PaymentEventService
{
    /**
     * Create a new service instance.
     */
    public function __construct(
        protected PaymentEventRepository $events,
        protected OrderRepository $orders,
        protected OrderTransactionRepository $transactions,
        protected EntitlementRepository $entitlements,
        protected ArtworkLifecycleService $artworkLifecycle,
    ) {}

    /**
     * Record and apply a verified provider event exactly once.
     */
    public function process(string $provider, string $eventId, string $payload, ?string $transactionId, ?bool $succeeded): bool
    {
        $recorded = $this->events->recordOnce([
            'provider' => $provider,
            'provider_event_id' => $eventId,
            'payload_checksum' => hash('sha256', $payload),
            'status' => 'received',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (! $recorded) {
            return false;
        }

        $transaction = $transactionId
            ? $this->transactions->findOneByField('transaction_id', $transactionId)
            : null;

        if ($transaction && $succeeded !== null) {
            $this->orders->update([
                'status' => $succeeded ? 'processing' : 'pending_payment',
            ], $transaction->order_id);

            if (! $succeeded) {
                foreach ($this->entitlements->forOrder($transaction->order_id) as $entitlement) {
                    $this->artworkLifecycle->relist($entitlement->artwork_id);
                }
            }
        }

        $event = $this->events->findOneWhere([
            'provider' => $provider,
            'provider_event_id' => $eventId,
        ]);

        $this->events->update(['status' => 'processed', 'processed_at' => now()], $event->id);

        return true;
    }
}
