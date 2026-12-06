<?php

use DickDoodle\Studio\Repositories\ArtworkRepository;
use DickDoodle\Studio\Repositories\MerchandiseOfferRepository;
use DickDoodle\Studio\Repositories\StorefrontProductRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Webkul\Attribute\Repositories\AttributeFamilyRepository;
use Webkul\Checkout\Facades\Cart;
use Webkul\Core\Repositories\ChannelRepository;
use Webkul\Core\Repositories\CoreConfigRepository;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\User\Repositories\AdminRepository;

/**
 * Complete a product through the same HTTP endpoints used by Catalog > Products.
 */
function createStudioCatalogueProduct(array $overrides = [], bool $original = false): object
{
    $sku = 'CATALOG-'.strtoupper(str()->random(8));
    $family = app(AttributeFamilyRepository::class)->findOneByField('code', $original ? 'original_artwork' : 'default');

    test()->postJson(route('admin.catalog.products.store'), [
        'type' => 'simple',
        'attribute_family_id' => $family->id,
        'sku' => $sku,
    ])->assertOk();

    $product = app(ProductRepository::class)->findOneByField('sku', $sku);
    $data = array_replace([
        'sku' => $sku,
        'name' => $sku.' standard product',
        'url_key' => strtolower($sku),
        'short_description' => 'Catalogue integration test.',
        'description' => '<p>Catalogue integration test.</p>',
        'price' => 15,
        'weight' => 0.25,
        'status' => 1,
        'visible_individually' => 1,
        'guest_checkout' => 1,
        'manage_stock' => 1,
        'inventories' => [1 => 0],
        'channels' => [core()->getCurrentChannel()->id],
        'categories' => [],
        'channel' => core()->getCurrentChannel()->code,
        'locale' => app()->getLocale(),
    ], $original ? [
        'is_original_work' => 1,
        'archive_number' => $sku,
        'artwork_medium' => 'Pencil on Paper',
        'artwork_dimensions' => '21 × 15 cm',
        'completion_date' => '2026-09-01',
    ] : [], $overrides);

    test()->putJson(route('admin.catalog.products.update', $product->id), $data)
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    return app(ProductRepository::class)->find($product->id);
}

beforeEach(function () {
    config(['responsecache.enabled' => false]);
    $this->actingAs(app(AdminRepository::class)->first(), 'admin');
});

it('lists products created by the standard admin workflow without requiring a Studio record or category', function () {
    $product = createStudioCatalogueProduct();

    expect(app(ArtworkRepository::class)->findByProductId($product->id))->toBeNull();
    $this->get('/')->assertOk()->assertSee('data-product-sku="'.$product->sku.'"', false)->assertSeeText($product->name);
    $this->get('/drawings')->assertOk()->assertSeeText($product->name)->assertSeeText('£15.00')
        ->assertSeeText(trans('studio::app.home.out-of-stock'))
        ->assertSee(product_image()->getProductBaseImage($product)['medium_image_url'], false);
    $this->get('/'.$product->url_key)->assertOk()->assertSeeText($product->name);
    auth()->shouldUse('customer');
    $this->getJson('/api/products?query='.$product->sku)->assertOk()->assertJsonFragment(['sku' => $product->sku]);
    expect((int) $product->inventories->sum('qty'))->toBe(0);
});

it('keeps disabled and non-individual products out of the public lists', function (array $settings) {
    $product = createStudioCatalogueProduct($settings);

    $this->get('/')->assertOk()->assertDontSeeText($product->name);
    $this->get('/drawings')->assertOk()->assertDontSeeText($product->name);
})->with([
    'disabled' => [['status' => 0]],
    'not individually visible' => [['visible_individually' => 0]],
]);

it('does not list products assigned only to a different channel', function () {
    $default = core()->getCurrentChannel();
    $channel = app(ChannelRepository::class)->create([
        'code' => 'catalog-test',
        'hostname' => 'catalog.example.test',
        'root_category_id' => $default->root_category_id,
        'default_locale_id' => $default->default_locale_id,
        'base_currency_id' => $default->base_currency_id,
        'theme' => $default->theme,
        'locales' => $default->locales->pluck('id')->all(),
        'currencies' => $default->currencies->pluck('id')->all(),
        'inventory_sources' => $default->inventory_sources->pluck('id')->all(),
        'en' => ['name' => 'Catalogue test channel', 'description' => 'Test channel'],
    ]);
    $product = createStudioCatalogueProduct(['channels' => [$channel->id]]);

    $this->get('/')->assertOk()->assertDontSeeText($product->name);
    $this->get('/drawings')->assertOk()->assertDontSeeText($product->name);
});

it('synchronizes original artwork on admin save and filters its product attributes', function () {
    $product = createStudioCatalogueProduct([], true);
    $artwork = app(ArtworkRepository::class)->findByProductId($product->id);

    expect($artwork)->not->toBeNull()
        ->and($artwork->medium)->toBe('Pencil on Paper')
        ->and($artwork->status)->toBe('available');
    $this->get('/drawings?medium=Graphite')->assertOk()->assertSeeText($product->name);
    $this->get('/drawings?medium=Charcoal')->assertOk()->assertDontSeeText($product->name);

    Event::dispatch('catalog.product.update.after', $product);
    expect(app(ArtworkRepository::class)->findWhere(['product_id' => $product->id]))->toHaveCount(1);
});

it('uses the public artwork photo as an image fallback while preferring an uploaded gallery', function (bool $gallery) {
    Storage::fake(config('filesystems.default'));
    $data = ['public_artwork_photograph' => UploadedFile::fake()->image('artwork.png')];

    if ($gallery) {
        $data['images'] = ['files' => ['image_1' => UploadedFile::fake()->image('gallery.png')]];
    }

    $product = createStudioCatalogueProduct($data, true);
    $path = $gallery ? $product->images->first()->path : $product->public_artwork_photograph;
    $image = product_image()->getProductBaseImage($product);

    expect($image['medium_image_url'])->toContain($path)
        ->and(product_image()->getGalleryImages($product)[0]['large_image_url'])->toContain($path)
        ->and($product->images)->toHaveCount($gallery ? 1 : 0)
        ->and(app(ArtworkRepository::class)->findByProductId($product->id)->public_image_path)->toBe($path);
    $this->get('/drawings')->assertOk()->assertSee($image['medium_image_url'], false);
    auth()->shouldUse('customer');
    $this->getJson('/api/products?query='.$product->sku)->assertOk()->assertJsonFragment(['medium_image_url' => $image['medium_image_url']]);
})->with([false, true]);

it('preserves reserved and sold artwork lifecycle state on later product saves', function (string $status) {
    $product = createStudioCatalogueProduct([], true);
    $repository = app(ArtworkRepository::class);
    $artwork = $repository->findByProductId($product->id);
    $repository->update(['status' => $status], $artwork->id);

    Event::dispatch('catalog.product.update.after', $product);

    expect($repository->find($artwork->id)->status)->toBe($status);
    $this->get('/')->assertOk()->assertDontSeeText($product->name);
    $this->get('/drawings')->assertOk()->assertDontSeeText($product->name);
})->with(['reserved', 'sold']);

it('reserves an admin-created original through the normal shopping cart', function () {
    $product = createStudioCatalogueProduct(['inventories' => [1 => 1]], true);
    auth()->shouldUse('customer');

    Cart::addProduct($product, ['product_id' => $product->id, 'quantity' => 1]);

    expect(app(ArtworkRepository::class)->findByProductId($product->id)->status)->toBe('reserved');
});

it('excludes owner-only merchandise before pagination', function () {
    $product = createStudioCatalogueProduct();
    $artwork = app(ArtworkRepository::class)->first();
    app(MerchandiseOfferRepository::class)->create(['artwork_id' => $artwork->id, 'product_id' => $product->id, 'enabled' => true]);

    expect(app(StorefrontProductRepository::class)->listing()->pluck('id'))->not->toContain($product->id);
    $this->get('/drawings')->assertOk()->assertDontSeeText($product->name);
});

it('renders page links and preserves the selected medium', function () {
    app(CoreConfigRepository::class)->updateOrCreate([
        'code' => 'catalog.products.storefront.products_per_page',
        'channel_code' => core()->getCurrentChannel()->code,
        'locale_code' => null,
    ], ['value' => '1']);
    $product = createStudioCatalogueProduct([], true);
    $paginator = app(StorefrontProductRepository::class)->listing('Graphite');

    expect($paginator->pluck('id'))->toContain($product->id)->toHaveCount(1);
    $response = $this->get('/drawings?medium=Graphite')->assertOk()->assertSee('medium=Graphite&amp;page=2', false);
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    $this->get('/drawings?medium=Graphite&page=2')->assertOk()->assertDontSeeText($product->name);
});
