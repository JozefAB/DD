<?php

return [
    'configuration' => [
        'index' => [
            'matomo' => [
                'title' => 'Análise Matomo',
                'info' => 'Rastreamento web e análise de comércio eletrônico com Matomo.',
                'settings' => [
                    'title' => 'Configurações',
                    'info' => 'Configuração do rastreamento Matomo.',
                    'tracking' => [
                        'title' => 'Rastreamento',
                        'info' => 'Configure o rastreamento e os eventos do carrinho.',
                        'enabled' => 'Ativar rastreamento Matomo',
                        'url' => 'URL base do Matomo',
                        'site-id' => 'ID do site no Matomo',
                        'enable-cart-tracking' => 'Ativar rastreamento de carrinhos e pedidos',
                    ],
                ],
            ],
        ],
    ],
];
