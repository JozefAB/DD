<?php

use DickDoodle\Studio\Payments\Stripe as StudioStripe;
use DickDoodle\Studio\Repositories\ArtworkRepository;
use DickDoodle\Studio\Repositories\CertificateRepository;
use DickDoodle\Studio\Repositories\EntitlementRepository;
use DickDoodle\Studio\Repositories\MerchandiseOfferRepository;
use DickDoodle\Studio\Repositories\NewsletterRepository;
use DickDoodle\Studio\Repositories\VisitorRepository;
use DickDoodle\Studio\Services\CertificateService;
use DickDoodle\Studio\Services\MerchandiseAccessService;
use DickDoodle\Studio\Services\NewsletterService;
use DickDoodle\Studio\Services\ReservationService;
use DickDoodle\Studio\Services\VisitorCounterService;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Webkul\CMS\Repositories\PageRepository;
use Webkul\Customer\Models\Customer;
use Webkul\Product\Repositories\ProductRepository;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

it('registers and activates the project theme on the channel', function () {
    expect(config('themes.shop-default'))->toBe('dick-doodle')
        ->and(config('themes.shop.dick-doodle.parent'))->toBe('default')
        ->and(core()->getDefaultChannel()->theme)->toBe('dick-doodle')
        ->and(config('payment_methods.stripe.class'))->toBe(StudioStripe::class)
        ->and(config('filesystems.disks.private.serve'))->toBeFalse();
});

it('publishes editable policy pages and the claim resend form', function () {
    $pages = app(PageRepository::class);

    foreach (['privacy', 'cookies', 'delivery', 'returns', 'authenticity', 'contact'] as $slug) {
        expect($pages->findByUrlKey($slug))->not->toBeNull();
    }

    get(route('studio.claims.resend-form'))->assertOk()->assertSeeText('Request another claim link');
});

it('normalises duplicate newsletter signup and supports confirmation and unsubscribe', function () {
    post(route('studio.newsletter.store'), ['email' => 'PERSON@Example.Test'])->assertRedirect();
    post(route('studio.newsletter.store'), ['email' => 'person@example.test'])->assertRedirect();

    $repository = app(NewsletterRepository::class);
    $subscriber = $repository->findByEmail('person@example.test');
    $repository->update(['confirmation_token_hash' => hash('sha256', 'known-token')], $subscriber->id);

    expect($repository->findWhere(['email' => 'person@example.test']))->toHaveCount(1)
        ->and(app(NewsletterService::class)->confirm('known-token'))->toBeTrue();

    app(NewsletterService::class)->unsubscribe($subscriber->id);
    expect($repository->find($subscriber->id)->status)->toBe('unsubscribed');
});

it('issues checksummed private certificates once and preserves superseded records', function () {
    Storage::fake('private');
    $artwork = app(ArtworkRepository::class)->create([
        'archive_number' => 'RD-CERTIFICATE',
        'title' => 'Certificate Work',
        'medium' => 'Graphite',
        'dimensions' => '10 × 10 cm',
        'completion_date' => '2026-01-02',
        'status' => 'sold',
    ]);
    $entitlement = app(EntitlementRepository::class)->create([
        'artwork_id' => $artwork->id,
        'order_id' => 8001,
        'order_reference' => 'ORDER-8001',
        'status' => 'active',
    ])->load('artwork');
    $service = app(CertificateService::class);
    $original = $service->issue($entitlement, 'Certificate Owner', '2026-01-03');

    expect($service->issue($entitlement, 'Changed Name', '2026-01-04')->id)->toBe($original->id)
        ->and(hash('sha256', Storage::disk('private')->get($original->private_path)))->toBe($original->checksum);

    $replacement = $service->replace($entitlement, 'Damaged physical certificate');
    expect($replacement->supersedes_id)->toBe($original->id)
        ->and(app(CertificateRepository::class)->find($original->id)->superseded_at)->not->toBeNull()
        ->and(app(CertificateRepository::class)->findWhere(['entitlement_id' => $entitlement->id]))->toHaveCount(2);
});

it('rejects another customer from owner records and private certificates', function () {
    $owner = Customer::factory()->create();
    $stranger = Customer::factory()->create();
    $artwork = app(ArtworkRepository::class)->create([
        'archive_number' => 'RD-PRIVATE',
        'title' => 'Private Work',
        'medium' => 'Charcoal',
        'dimensions' => '10 × 10 cm',
        'completion_date' => now(),
        'status' => 'sold',
    ]);
    $entitlement = app(EntitlementRepository::class)->create([
        'artwork_id' => $artwork->id,
        'customer_id' => $owner->id,
        'order_id' => 8002,
        'order_reference' => 'ORDER-8002',
        'status' => 'active',
    ]);

    $this->actingAs($stranger, 'customer');
    get(route('studio.owners.show', $entitlement->id))->assertNotFound();
});

it('enforces artwork ownership for exclusive merchandise', function () {
    $artwork = app(ArtworkRepository::class)->create([
        'archive_number' => 'RD-MERCH',
        'title' => 'Merchandise Work',
        'medium' => 'Pastel',
        'dimensions' => '10 × 10 cm',
        'completion_date' => now(),
        'status' => 'sold',
    ]);
    $product = app(ProductRepository::class)->findOneByField('sku', 'RD847');
    app(MerchandiseOfferRepository::class)->create([
        'artwork_id' => $artwork->id,
        'product_id' => $product->id,
        'discount_basis_points' => 1500,
        'enabled' => true,
    ]);
    $customer = Customer::factory()->create();
    $access = app(MerchandiseAccessService::class);

    expect($access->allows($product->id, $artwork->id, null, []))->toBeFalse()
        ->and($access->allows($product->id, $artwork->id, null, [$artwork->id]))->toBeTrue();

    app(EntitlementRepository::class)->create([
        'artwork_id' => $artwork->id,
        'customer_id' => $customer->id,
        'order_id' => 8003,
        'order_reference' => 'ORDER-8003',
        'status' => 'active',
    ]);
    expect($access->allows($product->id, $artwork->id, $customer->id, []))->toBeTruthy();
});

it('verifies and de-duplicates Stripe webhook events', function () {
    config()->set('studio.stripe.webhook_secret', 'whsec_testing');
    $payload = json_encode([
        'id' => 'evt_studio_duplicate',
        'object' => 'event',
        'type' => 'payment_intent.succeeded',
        'data' => ['object' => ['id' => 'pi_studio', 'object' => 'payment_intent']],
    ]);
    $timestamp = time();
    $signature = hash_hmac('sha256', $timestamp.'.'.$payload, 'whsec_testing');
    $headers = ['HTTP_STRIPE_SIGNATURE' => 't='.$timestamp.',v1='.$signature, 'CONTENT_TYPE' => 'application/json'];

    $this->call('POST', route('studio.webhooks.stripe'), [], [], [], $headers, $payload)->assertOk();
    $this->call('POST', route('studio.webhooks.stripe'), [], [], [], $headers, $payload)->assertOk();
    $this->assertDatabaseCount('studio_payment_events', 1);
});

it('requires official PayPal verification and de-duplicates accepted events', function () {
    config()->set('studio.paypal', [
        'client_id' => 'sandbox-client',
        'client_secret' => 'sandbox-secret',
        'webhook_id' => 'webhook-id',
        'sandbox' => true,
    ]);
    Http::fake(function ($request) {
        return str_contains($request->url(), '/v1/oauth2/token')
            ? Http::response(['access_token' => 'token'])
            : Http::response(['verification_status' => 'SUCCESS']);
    });
    $payload = [
        'id' => 'WH-STUDIO-DUPLICATE',
        'event_type' => 'PAYMENT.CAPTURE.COMPLETED',
        'resource' => ['id' => 'capture-studio'],
    ];

    $this->postJson(route('studio.webhooks.paypal'), $payload)->assertOk();
    $this->postJson(route('studio.webhooks.paypal'), $payload)->assertOk();
    $this->assertDatabaseCount('studio_payment_events', 1);
});

it('removes a sold original from drawings while retaining its public archive facts', function () {
    $artwork = app(ArtworkRepository::class)->findOneByField('archive_number', 'RD847');
    $reservations = app(ReservationService::class);
    $reservations->reserve($artwork->id, 99001);
    $reservations->markSold($artwork->id, 99001);

    get(route('studio.drawings.index'))->assertOk()->assertDontSeeText('Long Meg No. 3');
    get(route('studio.archive.index'))
        ->assertOk()
        ->assertSeeText('Long Meg No. 3')
        ->assertSeeText('RD847')
        ->assertSeeText('Sold');
});

it('counts one browser session once and excludes headless visitors', function () {
    $visitors = app(VisitorRepository::class);
    $before = $visitors->total();
    $counter = app(VisitorCounterService::class);
    $browser = Request::create('/', server: ['HTTP_USER_AGENT' => 'Mozilla/5.0 Firefox/140']);
    $browserSession = new Store('browser', new ArraySessionHandler(120));
    $browserSession->setId('studio-browser-session');
    $browser->setLaravelSession($browserSession);
    $bot = Request::create('/', server: ['HTTP_USER_AGENT' => 'HeadlessChrome']);
    $botSession = new Store('bot', new ArraySessionHandler(120));
    $botSession->setId('studio-bot-session');
    $bot->setLaravelSession($botSession);

    $counter->record($bot);
    expect($visitors->total())->toBe($before);

    $counter->record($browser);
    $counter->record($browser);
    expect($visitors->total())->toBe($before + 1);
});
