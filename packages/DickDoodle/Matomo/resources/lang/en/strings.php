<?php

return [
    'configuration' => [
        'index' => [
            'matomo' => [
                'title' => 'Matomo Analytics',
                'info' => 'Matomo web tracking and ecommerce analytics.',
                'settings' => [
                    'title' => 'Settings',
                    'info' => 'Matomo tracking configuration.',
                    'tracking' => [
                        'title' => 'Tracking',
                        'info' => 'Configure the Matomo tracker and ecommerce cart events.',
                        'enabled' => 'Enable Matomo Tracking',
                        'url' => 'Matomo Base URL',
                        'site-id' => 'Matomo Site ID',
                        'enable-cart-tracking' => 'Enable Cart/Order Tracking',
                    ],
                ],
            ],
        ],
    ],
];
