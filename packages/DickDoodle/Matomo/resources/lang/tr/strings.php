<?php

return [
    'configuration' => [
        'index' => [
            'matomo' => [
                'title' => 'Matomo Analizleri',
                'info' => 'Matomo web takibi ve e-ticaret analizleri.',
                'settings' => [
                    'title' => 'Ayarlar',
                    'info' => 'Matomo takip yapılandırması.',
                    'tracking' => [
                        'title' => 'Takip',
                        'info' => 'Takibi ve sepet olaylarını yapılandırın.',
                        'enabled' => 'Matomo Takibini Etkinleştir',
                        'url' => 'Matomo Temel URL Adresi',
                        'site-id' => 'Matomo Site Kimliği',
                        'enable-cart-tracking' => 'Sepet ve Sipariş Takibini Etkinleştir',
                    ],
                ],
            ],
        ],
    ],
];
