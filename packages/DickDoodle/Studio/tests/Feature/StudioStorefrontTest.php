<?php

use DickDoodle\Studio\Repositories\ArtworkRepository;
use DickDoodle\Studio\Repositories\CertificateRepository;
use DickDoodle\Studio\Repositories\EntitlementRepository;
use Illuminate\Support\Str;
use Webkul\Product\Repositories\ProductRepository;

use function Pest\Laravel\get;

it('renders the branded homepage with live seeded catalogue data', function () {
    $product = app(ProductRepository::class)->findOneByField('sku', 'RD847');

    expect(app(ArtworkRepository::class)->findByProductId($product->id)->status)->toBe('available')
        ->and($product->isSaleable())->toBeTrue();

    get(route('shop.home.index'))
        ->assertOk()
        ->assertSeeText('Richard “Dick” Doodle')
        ->assertSeeText('Two Forms')
        ->assertSeeText('£240.00');
});

it('filters available drawings by medium on the server', function () {
    get(route('studio.drawings.index', ['medium' => 'Charcoal']))
        ->assertOk()
        ->assertSeeText('Two Forms')
        ->assertDontSeeText('Long Meg No. 3');
});

it('shows public certificate facts without purchaser information', function () {
    $artwork = app(ArtworkRepository::class)->firstOrCreate(
        ['archive_number' => 'RD-VERIFY'],
        ['title' => 'Verification Work', 'medium' => 'Graphite', 'dimensions' => '10 × 10 cm', 'completion_date' => now(), 'status' => 'sold'],
    );
    $entitlement = app(EntitlementRepository::class)->create([
        'artwork_id' => $artwork->id,
        'customer_id' => 501,
        'order_id' => 501,
        'order_reference' => 'ORDER-PRIVATE',
        'status' => 'active',
    ]);
    $certificate = app(CertificateRepository::class)->create([
        'entitlement_id' => $entitlement->id,
        'uuid' => (string) Str::uuid(),
        'snapshot' => [
            'certificate_uuid' => 'public-serial',
            'archive_number' => 'RD-VERIFY',
            'artwork_title' => 'Verification Work',
            'medium' => 'Graphite',
            'dimensions' => '10 × 10 cm',
            'completion_date' => '2026-01-01',
            'artist_name' => 'Richard Doodle',
            'buyer_display_name' => 'Private Person',
            'order_reference' => 'ORDER-PRIVATE',
            'issued_at' => now()->toIso8601String(),
        ],
        'private_path' => 'certificates/test.pdf',
        'checksum' => str_repeat('a', 64),
        'issued_at' => now(),
    ]);

    get(route('studio.certificates.show', $certificate->uuid))
        ->assertOk()
        ->assertSeeText('Verification Work')
        ->assertDontSeeText('Private Person')
        ->assertDontSeeText('ORDER-PRIVATE');
});

it('rejects unsigned Stripe webhook payloads', function () {
    config()->set('studio.stripe.webhook_secret', 'whsec_test');

    $this->postJson(route('studio.webhooks.stripe'), ['id' => 'evt_bad'])
        ->assertBadRequest()
        ->assertJson(['received' => false]);
});
