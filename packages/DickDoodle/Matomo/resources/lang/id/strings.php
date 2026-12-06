<?php

return [
    'configuration' => [
        'index' => [
            'matomo' => [
                'title' => 'Analitik Matomo',
                'info' => 'Pelacakan web dan analitik niaga elektronik dengan Matomo.',
                'settings' => [
                    'title' => 'Pengaturan',
                    'info' => 'Konfigurasi pelacakan Matomo.',
                    'tracking' => [
                        'title' => 'Pelacakan',
                        'info' => 'Konfigurasikan pelacak dan peristiwa keranjang.',
                        'enabled' => 'Aktifkan Pelacakan Matomo',
                        'url' => 'URL Dasar Matomo',
                        'site-id' => 'ID Situs Matomo',
                        'enable-cart-tracking' => 'Aktifkan Pelacakan Keranjang dan Pesanan',
                    ],
                ],
            ],
        ],
    ],
];
