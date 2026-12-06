<?php

return [
    'configuration' => [
        'index' => [
            'matomo' => [
                'title' => 'Statistiques Matomo',
                'info' => 'Suivi web et analyse du commerce électronique avec Matomo.',
                'settings' => [
                    'title' => 'Paramètres',
                    'info' => 'Configuration du suivi Matomo.',
                    'tracking' => [
                        'title' => 'Suivi',
                        'info' => 'Configurer le suivi et les événements du panier.',
                        'enabled' => 'Activer le suivi Matomo',
                        'url' => 'URL de base Matomo',
                        'site-id' => 'Identifiant du site Matomo',
                        'enable-cart-tracking' => 'Activer le suivi des paniers et commandes',
                    ],
                ],
            ],
        ],
    ],
];
