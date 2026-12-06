<?php

return [
    'configuration' => [
        'index' => [
            'matomo' => [
                'title' => 'Аналітика Matomo',
                'info' => 'Відстеження сайту та аналітика електронної торгівлі з Matomo.',
                'settings' => [
                    'title' => 'Налаштування',
                    'info' => 'Налаштування відстеження Matomo.',
                    'tracking' => [
                        'title' => 'Відстеження',
                        'info' => 'Налаштуйте відстеження та події кошика.',
                        'enabled' => 'Увімкнути відстеження Matomo',
                        'url' => 'Базова URL-адреса Matomo',
                        'site-id' => 'Ідентифікатор сайту Matomo',
                        'enable-cart-tracking' => 'Увімкнути відстеження кошиків і замовлень',
                    ],
                ],
            ],
        ],
    ],
];
