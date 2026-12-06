<?php

return [
    [
        'key' => 'sales.carriers.dick_doodle_tracked',
        'name' => 'studio::app.shipping.title',
        'info' => 'studio::app.shipping.info',
        'sort' => 3,
        'fields' => [
            ['name' => 'active', 'title' => 'studio::app.shipping.active', 'type' => 'boolean', 'channel_based' => true],
            ['name' => 'title', 'title' => 'studio::app.shipping.method-title', 'type' => 'text', 'channel_based' => true, 'locale_based' => true],
            ['name' => 'description', 'title' => 'studio::app.shipping.description', 'type' => 'textarea', 'channel_based' => true, 'locale_based' => true],
            ['name' => 'europe_countries', 'title' => 'studio::app.shipping.europe-countries', 'type' => 'textarea', 'channel_based' => true],
            ['name' => 'europe_rate', 'title' => 'studio::app.shipping.europe-rate', 'type' => 'text', 'validation' => 'numeric|min:0', 'channel_based' => true],
            ['name' => 'world_rate', 'title' => 'studio::app.shipping.world-rate', 'type' => 'text', 'validation' => 'numeric|min:0', 'channel_based' => true],
        ],
    ],
];
