<?php

return [
    'configuration' => [
        'index' => [
            'matomo' => [
                'title' => 'Statistiche Matomo',
                'info' => 'Tracciamento web e analisi e-commerce con Matomo.',
                'settings' => [
                    'title' => 'Impostazioni',
                    'info' => 'Configurazione del tracciamento Matomo.',
                    'tracking' => [
                        'title' => 'Tracciamento',
                        'info' => 'Configura il tracciamento e gli eventi del carrello.',
                        'enabled' => 'Abilita tracciamento Matomo',
                        'url' => 'URL base Matomo',
                        'site-id' => 'ID sito Matomo',
                        'enable-cart-tracking' => 'Abilita tracciamento carrelli e ordini',
                    ],
                ],
            ],
        ],
    ],
];
