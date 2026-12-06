<?php

namespace DickDoodle\Studio\Repositories;

use DickDoodle\Studio\Models\PaymentEvent;
use Webkul\Core\Eloquent\Repository;

class PaymentEventRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return PaymentEvent::class;
    }

    /**
     * Atomically store an event unless it has already been received.
     */
    public function recordOnce(array $data): bool
    {
        return $this->model->newQuery()->insertOrIgnore($data) === 1;
    }
}
