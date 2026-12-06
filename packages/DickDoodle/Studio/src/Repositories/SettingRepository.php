<?php

namespace DickDoodle\Studio\Repositories;

use DickDoodle\Studio\Models\Setting;
use Webkul\Core\Eloquent\Repository;

class SettingRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return Setting::class;
    }

    /**
     * Return a setting value with a fallback.
     */
    public function value(string $key, mixed $default = null): mixed
    {
        return $this->model->newQuery()->where('key', $key)->value('value') ?? $default;
    }
}
