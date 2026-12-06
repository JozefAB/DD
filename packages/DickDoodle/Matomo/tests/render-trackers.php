<?php

use Illuminate\Contracts\Console\Kernel;

require dirname(__DIR__, 4).'/vendor/autoload.php';
$application = require dirname(__DIR__, 4).'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

$settings = ['matomo_url' => 'https://matomo.example.test', 'site_id' => 7, 'requires_consent' => true];
$product = ['sku' => 'RD847', 'name' => 'Long Meg No. 3', 'price' => 185];
$measurement = [
    'id' => 'TEST-123', 'grand_total' => 200, 'sub_total' => 185, 'tax' => 0, 'shipping' => 15, 'discount' => 0,
    'items' => [['sku' => 'RD847', 'name' => 'Long Meg No. 3', 'price' => 185, 'quantity' => 1]],
];

echo json_encode([
    'consent' => view('matomo::trackers.tracker', $settings)->render(),
    'noConsent' => view('matomo::trackers.tracker', array_replace($settings, ['requires_consent' => false]))->render(),
    'ecommerce' => view('matomo::trackers.ecommerce', ['product' => $product, 'enable_cart_tracking' => true])->render(),
    'noCart' => view('matomo::trackers.ecommerce', ['product' => null, 'enable_cart_tracking' => false])->render(),
    'order' => view('matomo::trackers.order', ['measurement' => $measurement])->render(),
], JSON_THROW_ON_ERROR);
