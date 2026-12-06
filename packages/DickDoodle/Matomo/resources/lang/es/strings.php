<?php

return [
    'configuration' => [
        'index' => [
            'matomo' => [
                'title' => 'Analítica de Matomo',
                'info' => 'Seguimiento web y analítica de comercio electrónico con Matomo.',
                'settings' => [
                    'title' => 'Configuración',
                    'info' => 'Configuración del seguimiento de Matomo.',
                    'tracking' => [
                        'title' => 'Seguimiento',
                        'info' => 'Configurar el seguimiento y los eventos del carrito.',
                        'enabled' => 'Activar seguimiento de Matomo',
                        'url' => 'URL base de Matomo',
                        'site-id' => 'ID del sitio en Matomo',
                        'enable-cart-tracking' => 'Activar seguimiento de carritos y pedidos',
                    ],
                ],
            ],
        ],
    ],
];
