<?php

namespace DickDoodle\Studio\Repositories;

use DickDoodle\Studio\Models\ProductionJob;
use Webkul\Core\Eloquent\Repository;

class ProductionJobRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return ProductionJob::class;
    }

    /**
     * Return production jobs in operational order.
     */
    public function queue()
    {
        return $this->model->newQuery()->orderBy('created_at')->paginate(25);
    }

    /**
     * Create a production job once for an order line.
     */
    public function createForOrderItem(array $data): object
    {
        return $this->model->newQuery()->firstOrCreate(
            ['order_item_id' => $data['order_item_id']],
            $data,
        );
    }
}
