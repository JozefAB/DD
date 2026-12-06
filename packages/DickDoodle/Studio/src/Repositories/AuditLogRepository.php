<?php

namespace DickDoodle\Studio\Repositories;

use DickDoodle\Studio\Models\AuditLog;
use Webkul\Core\Eloquent\Repository;

class AuditLogRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return AuditLog::class;
    }
}
