<?php

return [
    'stripe' => [
        'secret_key' => env('STRIPE_TEST_SECRET_KEY'),
        'publishable_key' => env('STRIPE_TEST_PUBLISHABLE_KEY'),
        'live_secret_key' => env('STRIPE_LIVE_SECRET_KEY'),
        'live_publishable_key' => env('STRIPE_LIVE_PUBLISHABLE_KEY'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    'paypal' => [
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'client_secret' => env('PAYPAL_CLIENT_SECRET'),
        'webhook_id' => env('PAYPAL_WEBHOOK_ID'),
        'sandbox' => env('PAYPAL_SANDBOX', true),
    ],
];
