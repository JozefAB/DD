<?php

return [
    'configuration' => [
        'index' => [
            'matomo' => [
                'title' => 'Analityka Matomo',
                'info' => 'Śledzenie witryny i analityka e-commerce w Matomo.',
                'settings' => [
                    'title' => 'Ustawienia',
                    'info' => 'Konfiguracja śledzenia Matomo.',
                    'tracking' => [
                        'title' => 'Śledzenie',
                        'info' => 'Skonfiguruj śledzenie i zdarzenia koszyka.',
                        'enabled' => 'Włącz śledzenie Matomo',
                        'url' => 'Bazowy adres URL Matomo',
                        'site-id' => 'Identyfikator witryny Matomo',
                        'enable-cart-tracking' => 'Włącz śledzenie koszyków i zamówień',
                    ],
                ],
            ],
        ],
    ],
];
