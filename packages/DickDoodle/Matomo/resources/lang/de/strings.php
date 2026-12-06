<?php

return [
    'configuration' => [
        'index' => [
            'matomo' => [
                'title' => 'Matomo-Analyse',
                'info' => 'Webtracking und E-Commerce-Analyse mit Matomo.',
                'settings' => [
                    'title' => 'Einstellungen',
                    'info' => 'Einstellungen für Matomo-Tracking.',
                    'tracking' => [
                        'title' => 'Tracking',
                        'info' => 'Tracker und Warenkorbereignisse konfigurieren.',
                        'enabled' => 'Matomo-Tracking aktivieren',
                        'url' => 'Matomo-Basis-URL',
                        'site-id' => 'Matomo-Website-ID',
                        'enable-cart-tracking' => 'Warenkorb- und Bestelltracking aktivieren',
                    ],
                ],
            ],
        ],
    ],
];
