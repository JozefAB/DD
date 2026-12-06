<?php

use DickDoodle\Studio\Repositories\ArtworkRepository;
use DickDoodle\Studio\Repositories\EntitlementRepository;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Webkul\Customer\Repositories\CustomerRepository;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$application = require dirname(__DIR__, 2).'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

if (! app()->environment('local', 'testing')) {
    throw new RuntimeException('Browser fixtures are restricted to local and testing environments.');
}

$customers = app(CustomerRepository::class);
$artworks = app(ArtworkRepository::class);
$entitlements = app(EntitlementRepository::class);

if (($argv[1] ?? '') === 'cleanup') {
    $fixture = json_decode($argv[2], true, flags: JSON_THROW_ON_ERROR);
    $customer = $customers->find($fixture['customer']);
    $artwork = $artworks->find($fixture['artwork']);

    if ($customer?->email !== $fixture['email'] || ! str_starts_with($customer->email, 'theme-audit-') || $artwork?->archive_number !== $fixture['archive']) {
        throw new RuntimeException('The browser fixture identity does not match.');
    }

    $entitlements->delete($fixture['entitlement']);
    $artworks->delete($fixture['artwork']);
    $customers->delete($fixture['customer']);
    echo json_encode(['removed' => true]);

    exit;
}

$suffix = Str::lower(Str::random(12));
$password = Str::random(32);
$email = 'theme-audit-'.$suffix.'@example.test';
$reference = $artworks->findOneByField('archive_number', 'RD847');
$customer = $customers->create([
    'first_name' => 'Alex', 'last_name' => 'Collector', 'email' => $email,
    'password' => Hash::make($password), 'status' => 1, 'is_verified' => 1,
    'customer_group_id' => 2, 'channel_id' => core()->getCurrentChannel()->id,
]);
$artwork = $artworks->create([
    'archive_number' => 'THEME-'.$suffix, 'title' => 'Study from the drawing table',
    'medium' => 'Graphite', 'dimensions' => '21 × 15 cm', 'completion_date' => '2026-07-28',
    'status' => 'sold', 'public_image_path' => $reference?->public_image_path,
]);
$entitlement = $entitlements->create([
    'artwork_id' => $artwork->id, 'customer_id' => $customer->id, 'order_id' => 0,
    'order_reference' => 'THEME-'.$suffix, 'status' => 'active', 'activated_at' => now(),
]);

echo json_encode([
    'customer' => $customer->id, 'artwork' => $artwork->id, 'entitlement' => $entitlement->id,
    'email' => $email, 'password' => $password, 'archive' => $artwork->archive_number,
], JSON_THROW_ON_ERROR);
