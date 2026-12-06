<?php

return [
    'configuration' => [
        'index' => [
            'matomo' => [
                'title' => 'Analítica Matomo',
                'info' => 'Seguiment web i analítica de comerç electrònic amb Matomo.',
                'settings' => [
                    'title' => 'Configuració',
                    'info' => 'Configuració del seguiment Matomo.',
                    'tracking' => [
                        'title' => 'Seguiment',
                        'info' => 'Configureu el seguiment i els esdeveniments de la cistella.',
                        'enabled' => 'Activa el seguiment Matomo',
                        'url' => 'URL base de Matomo',
                        'site-id' => 'Identificador del lloc Matomo',
                        'enable-cart-tracking' => 'Activa el seguiment de cistelles i comandes',
                    ],
                ],
            ],
        ],
    ],
];
