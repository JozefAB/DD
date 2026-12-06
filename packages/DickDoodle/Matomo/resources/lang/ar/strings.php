<?php

return [
    'configuration' => [
        'index' => [
            'matomo' => [
                'title' => 'تحليلات Matomo',
                'info' => 'تتبع الويب وتحليلات التجارة الإلكترونية باستخدام Matomo.',
                'settings' => [
                    'title' => 'الإعدادات',
                    'info' => 'إعدادات تتبع Matomo.',
                    'tracking' => [
                        'title' => 'التتبع',
                        'info' => 'إعداد المتتبع وأحداث سلة التسوق.',
                        'enabled' => 'تفعيل تتبع Matomo',
                        'url' => 'عنوان Matomo الأساسي',
                        'site-id' => 'معرّف الموقع في Matomo',
                        'enable-cart-tracking' => 'تفعيل تتبع السلة والطلبات',
                    ],
                ],
            ],
        ],
    ],
];
