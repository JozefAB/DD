<?php

return [
    'configuration' => [
        'index' => [
            'matomo' => [
                'title' => 'Matomo 分析',
                'info' => 'Matomo 网站跟踪与电子商务分析。',
                'settings' => [
                    'title' => '设置',
                    'info' => 'Matomo 跟踪配置。',
                    'tracking' => [
                        'title' => '跟踪',
                        'info' => '配置跟踪器和购物车事件。',
                        'enabled' => '启用 Matomo 跟踪',
                        'url' => 'Matomo 基础 URL',
                        'site-id' => 'Matomo 站点 ID',
                        'enable-cart-tracking' => '启用购物车和订单跟踪',
                    ],
                ],
            ],
        ],
    ],
];
