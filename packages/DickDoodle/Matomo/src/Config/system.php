<?php

return [
    [
        'key' => 'matomo',
        'name' => 'matomo::strings.configuration.index.matomo.title',
        'info' => 'matomo::strings.configuration.index.matomo.info',
        'sort' => 64,
    ], [
        'key' => 'matomo.settings',
        'name' => 'matomo::strings.configuration.index.matomo.settings.title',
        'info' => 'matomo::strings.configuration.index.matomo.settings.info',
        'sort' => 1,
    ], [
        'key' => 'matomo.settings.tracking',
        'name' => 'matomo::strings.configuration.index.matomo.settings.tracking.title',
        'info' => 'matomo::strings.configuration.index.matomo.settings.tracking.info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'enabled',
                'title' => 'matomo::strings.configuration.index.matomo.settings.tracking.enabled',
                'type' => 'boolean',
                'default' => false,
                'channel_based' => true,
            ], [
                'name' => 'url',
                'title' => 'matomo::strings.configuration.index.matomo.settings.tracking.url',
                'type' => 'text',
                'default' => '',
                'validation' => 'nullable|url:http,https',
                'channel_based' => true,
            ], [
                'name' => 'site_id',
                'title' => 'matomo::strings.configuration.index.matomo.settings.tracking.site-id',
                'type' => 'text',
                'default' => '',
                'validation' => 'nullable|integer|min:1',
                'channel_based' => true,
            ], [
                'name' => 'enable_cart_tracking',
                'title' => 'matomo::strings.configuration.index.matomo.settings.tracking.enable-cart-tracking',
                'type' => 'boolean',
                'default' => true,
                'channel_based' => true,
            ],
        ],
    ],
];
