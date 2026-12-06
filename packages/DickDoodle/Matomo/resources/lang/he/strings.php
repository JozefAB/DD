<?php

return [
    'configuration' => [
        'index' => [
            'matomo' => [
                'title' => 'ניתוח Matomo',
                'info' => 'מעקב אתרים וניתוח מסחר אלקטרוני באמצעות Matomo.',
                'settings' => [
                    'title' => 'הגדרות',
                    'info' => 'הגדרות מעקב Matomo.',
                    'tracking' => [
                        'title' => 'מעקב',
                        'info' => 'הגדרת המעקב ואירועי סל הקניות.',
                        'enabled' => 'הפעלת מעקב Matomo',
                        'url' => 'כתובת הבסיס של Matomo',
                        'site-id' => 'מזהה האתר ב-Matomo',
                        'enable-cart-tracking' => 'הפעלת מעקב אחר סלים והזמנות',
                    ],
                ],
            ],
        ],
    ],
];
