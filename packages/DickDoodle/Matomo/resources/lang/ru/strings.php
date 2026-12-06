<?php

return [
    'configuration' => [
        'index' => [
            'matomo' => [
                'title' => 'Аналитика Matomo',
                'info' => 'Отслеживание сайта и аналитика электронной торговли с Matomo.',
                'settings' => [
                    'title' => 'Настройки',
                    'info' => 'Настройка отслеживания Matomo.',
                    'tracking' => [
                        'title' => 'Отслеживание',
                        'info' => 'Настройте отслеживание и события корзины.',
                        'enabled' => 'Включить отслеживание Matomo',
                        'url' => 'Базовый URL Matomo',
                        'site-id' => 'Идентификатор сайта Matomo',
                        'enable-cart-tracking' => 'Включить отслеживание корзин и заказов',
                    ],
                ],
            ],
        ],
    ],
];
