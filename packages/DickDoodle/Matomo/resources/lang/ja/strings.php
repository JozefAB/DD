<?php

return [
    'configuration' => [
        'index' => [
            'matomo' => [
                'title' => 'Matomo 分析',
                'info' => 'Matomo によるウェブ追跡と電子商取引分析。',
                'settings' => [
                    'title' => '設定',
                    'info' => 'Matomo 追跡の設定。',
                    'tracking' => [
                        'title' => '追跡',
                        'info' => 'トラッカーとカートイベントを設定します。',
                        'enabled' => 'Matomo 追跡を有効にする',
                        'url' => 'Matomo ベース URL',
                        'site-id' => 'Matomo サイト ID',
                        'enable-cart-tracking' => 'カートと注文の追跡を有効にする',
                    ],
                ],
            ],
        ],
    ],
];
