<?php

use DickDoodle\Matomo\TrackingConfiguration;
use Illuminate\Support\Arr;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Webkul\Checkout\Facades\Cart;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Sales\Repositories\OrderItemRepository;
use Webkul\Theme\ViewRenderEventManager;

/**
 * Set transaction-scoped channel configuration through the core repository.
 */
function matomoSetting(string $field, mixed $value): void
{
    app(CoreConfigRepository::class)->updateOrCreate([
        'code' => $field,
        'channel_code' => core()->getCurrentChannel()->code,
        'locale_code' => ! empty(core()->getConfigField($field)['locale_based']) ? app()->getLocale() : null,
    ], ['value' => (string) $value]);
}

beforeEach(function () {
    config(['responsecache.enabled' => false]);
    foreach (['enabled' => 0, 'url' => 'https://matomo.example.test/analytics/', 'site_id' => 7, 'enable_cart_tracking' => 1] as $field => $value) {
        matomoSetting('matomo.settings.tracking.'.$field, $value);
    }
});

it('registers channel settings and defaults to no tracking', function () {
    expect(collect(config('core'))->firstWhere('key', 'matomo.settings.tracking')['fields'])->toHaveCount(4);
    expect(app(TrackingConfiguration::class)->options())->toBeNull();
    $this->get('/')->assertOk()->assertDontSee('window.dickDoodleMatomo', false);
    $this->getJson('/matomo/cart')->assertNotFound();
});

it('rejects incomplete or unsafe tracker settings consistently', function (string $url, string $id) {
    matomoSetting('matomo.settings.tracking.enabled', 1);
    matomoSetting('matomo.settings.tracking.url', $url);
    matomoSetting('matomo.settings.tracking.site_id', $id);

    expect(app(TrackingConfiguration::class)->options())->toBeNull();
    $this->get('/')->assertOk()->assertDontSee('window.dickDoodleMatomo', false);
    $this->getJson('/matomo/cart')->assertNotFound();
})->with([
    ['', '7'], ['javascript:alert(1)', '7'], ['https://matomo.example.test', '0'],
    ['https://matomo.example.test', '-3'], ['https://matomo.example.test', '7oops'],
    ['https://user:password@matomo.example.test', '7'], ['https://matomo.example.test/?token=secret', '7'],
]);

it('renders one tracker and a matching product sku in the custom theme', function () {
    matomoSetting('matomo.settings.tracking.enabled', 1);
    $product = app(ProductRepository::class)->findOneByField('sku', 'RD847');
    $response = $this->get('/'.$product->url_key)->assertOk();

    expect(substr_count($response->getContent(), 'const requiresConsent ='))->toBe(1);
    $response->assertSee('setTrackerUrl', false)->assertSee('setEcommerceView', false)->assertSee('RD847');
    expect(app(TrackingConfiguration::class)->options()['matomo_url'])->toBe('https://matomo.example.test/analytics');
});

it('uses the storefront consent setting', function () {
    matomoSetting('matomo.settings.tracking.enabled', 1);
    matomoSetting('general.gdpr.settings.enabled', 1);
    matomoSetting('general.gdpr.cookie.enabled', 1);

    expect(app(TrackingConfiguration::class)->options()['requires_consent'])->toBeTrue();
    $this->get('/')->assertOk()->assertSee('const requiresConsent = true', false)->assertDontSee('rememberConsentGiven', false);
});

it('returns only the active session cart with canonical skus and no buyer fields', function () {
    matomoSetting('matomo.settings.tracking.enabled', 1);
    $product = app(ProductRepository::class)->findOneByField('sku', 'RD847');
    Cart::addProduct($product, ['product_id' => $product->id, 'quantity' => 1]);

    $response = $this->getJson('/matomo/cart')->assertOk()->assertJsonPath('items.0.sku', 'RD847');
    expect(array_keys($response->json()))->toBe(['grand_total', 'items']);
    expect(array_keys($response->json('items.0')))->toBe(['sku', 'name', 'price', 'quantity']);
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('returns an empty cart without leaking another cart', function () {
    matomoSetting('matomo.settings.tracking.enabled', 1);
    $this->getJson('/matomo/cart')->assertOk()->assertExactJson(['grand_total' => 0, 'items' => []]);
});

it('honours the cart and order switch without disabling page tracking', function () {
    matomoSetting('matomo.settings.tracking.enabled', 1);
    matomoSetting('matomo.settings.tracking.enable_cart_tracking', 0);
    $this->get('/')->assertOk()->assertSee('const enableCartTracking = false', false);
    $this->getJson('/matomo/cart')->assertNotFound();
    $event = new ViewRenderEventManager;
    $event->handleRenderEvent('bagisto.shop.checkout.success.image.before', ['order' => (object) ['id' => 123]]);
    expect($event->getTemplates())->toBeEmpty();
});

it('renders executable order tracking without querying from Blade or exposing buyer details', function () {
    matomoSetting('matomo.settings.tracking.enabled', 1);
    $order = (object) [
        'id' => 123, 'increment_id' => 'TEST-123', 'grand_total' => 200, 'sub_total' => 185,
        'tax_amount' => 0, 'shipping_amount' => 15, 'discount_amount' => 0,
        'checkout_message' => null, 'customer_email' => 'private@example.test',
    ];
    $this->mock(OrderItemRepository::class)->shouldReceive('findWhere')->with(['order_id' => 123])->andReturn(collect([
        (object) ['parent_id' => null, 'sku' => 'RD847', 'name' => 'Long Meg No. 3', 'price' => 185, 'qty_ordered' => 1],
        (object) ['parent_id' => 456, 'sku' => 'CHILD', 'name' => 'Child', 'price' => 185, 'qty_ordered' => 1],
    ]));

    view()->share('errors', (new ViewErrorBag)->put('default', new MessageBag));
    $html = view('shop::checkout.success', ['order' => $order])->render();
    expect($html)->toContain('const order = {', 'TEST-123', 'trackEcommerceOrder');
    expect($html)->not->toContain('private@example.test', 'CHILD', '&lt;script&gt;');
});

it('has synchronized translation keys in all 22 locales', function () {
    $files = glob(dirname(__DIR__, 2).'/resources/lang/*/strings.php');
    expect($files)->toHaveCount(22);
    $canonical = array_keys(Arr::dot(require dirname(__DIR__, 2).'/resources/lang/en/strings.php'));
    foreach ($files as $file) {
        expect(array_keys(Arr::dot(require $file)))->toBe($canonical);
    }
});
