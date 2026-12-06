<?php

namespace DickDoodle\Studio\Repositories;

use DickDoodle\Studio\Contracts\Certificate;
use Webkul\Core\Eloquent\Repository;

class CertificateRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return Certificate::class;
    }

    /**
     * Find a public certificate record by UUID.
     */
    public function findByUuid(string $uuid): ?object
    {
        return $this->model->newQuery()->with('entitlement.artwork')->where('uuid', $uuid)->first();
    }

    /**
     * Find the current certificate for an entitlement.
     */
    public function currentForEntitlement(int $entitlementId): ?object
    {
        return $this->model->newQuery()
            ->where('entitlement_id', $entitlementId)
            ->whereNull('superseded_at')
            ->first();
    }
}
