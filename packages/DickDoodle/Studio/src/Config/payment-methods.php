<?php

use DickDoodle\Studio\Payments\PayPalSmartButton;
use DickDoodle\Studio\Payments\Stripe;

return [
    'stripe' => [
        'class' => Stripe::class,
        'code' => 'stripe',
        'title' => 'Stripe',
        'description' => 'Secure card payment with Stripe Checkout',
        'active' => false,
        'sandbox' => true,
        'api_test_key' => env('STRIPE_TEST_SECRET_KEY'),
        'api_test_publishable_key' => env('STRIPE_TEST_PUBLISHABLE_KEY'),
        'api_key' => env('STRIPE_LIVE_SECRET_KEY'),
        'api_publishable_key' => env('STRIPE_LIVE_PUBLISHABLE_KEY'),
        'sort' => 1,
    ],
    'paypal_smart_button' => [
        'class' => PayPalSmartButton::class,
        'code' => 'paypal_smart_button',
        'title' => 'PayPal',
        'description' => 'Pay securely with PayPal',
        'active' => false,
        'accepted_currencies' => 'GBP',
        'sandbox' => true,
        'sort' => 2,
    ],
];
