<?php

use DickDoodle\Studio\Shipping\TrackedDelivery;

return [
    'dick_doodle_tracked' => [
        'code' => 'dick_doodle_tracked',
        'title' => 'Tracked delivery',
        'description' => 'Tracked and insured delivery',
        'active' => true,
        'europe_countries' => 'AT,BE,BG,HR,CY,CZ,DK,EE,FI,FR,DE,GR,HU,IE,IT,LV,LT,LU,MT,NL,PL,PT,RO,SK,SI,ES,SE,IS,LI,NO,CH',
        'europe_rate' => '15.00',
        'world_rate' => '25.00',
        'class' => TrackedDelivery::class,
    ],
];
