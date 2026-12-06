<?php

namespace DickDoodle\Studio\Repositories;

use DickDoodle\Studio\Contracts\Entitlement;
use Webkul\Core\Eloquent\Repository;

class EntitlementRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return Entitlement::class;
    }

    /**
     * Return active artworks owned by a customer.
     */
    public function forCustomer(int $customerId)
    {
        return $this->model->newQuery()
            ->with(['artwork', 'certificates'])
            ->where('customer_id', $customerId)
            ->where('status', 'active')
            ->get();
    }

    /**
     * Return an active entitlement owned by a customer.
     */
    public function ownedBy(int $id, int $customerId): ?object
    {
        return $this->model->newQuery()
            ->with(['artwork', 'certificates'])
            ->whereKey($id)
            ->where('customer_id', $customerId)
            ->where('status', 'active')
            ->first();
    }

    /**
     * Find an entitlement by artwork and owner.
     */
    public function activeForArtworkAndCustomer(int $artworkId, int $customerId): ?object
    {
        return $this->model->newQuery()
            ->where('artwork_id', $artworkId)
            ->where('customer_id', $customerId)
            ->where('status', 'active')
            ->first();
    }

    /**
     * Find the entitlement created for an order.
     */
    public function findByOrderId(int $orderId): ?object
    {
        return $this->model->newQuery()->where('order_id', $orderId)->first();
    }

    /**
     * Return all entitlements created for an order.
     */
    public function forOrder(int $orderId)
    {
        return $this->model->newQuery()
            ->with(['artwork', 'certificates'])
            ->where('order_id', $orderId)
            ->get();
    }

    /**
     * Return ownership records for authorised Studio staff.
     */
    public function allOperational()
    {
        return $this->model->newQuery()
            ->with(['artwork', 'certificates'])
            ->latest()
            ->get();
    }

    /**
     * Find an unclaimed guest entitlement using both private order facts.
     */
    public function guestForReissue(string $orderReference, string $email): ?object
    {
        return $this->model->newQuery()
            ->where('order_reference', $orderReference)
            ->where('guest_email', mb_strtolower(trim($email)))
            ->whereNull('customer_id')
            ->where('status', 'active')
            ->first();
    }
}
