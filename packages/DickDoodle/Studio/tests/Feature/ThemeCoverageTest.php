<?php

use Webkul\Product\Repositories\ProductRepository;

it('renders the shared storefront shell on each public page family', function (string $path) {
    $this->get($path)
        ->assertOk()
        ->assertSee('dd-masthead', false)
        ->assertSee('dd-site-menu', false)
        ->assertSee('dd-footer', false)
        ->assertDontSee('icon-compare', false)
        ->assertDontSee('icon-camera', false);
})->with([
    '/', '/drawings', '/archive', '/timeline', '/journal', '/search?query=Long',
    '/customer/login', '/customer/register', '/customer/forgot-password', '/checkout/cart', '/page/contact',
]);

it('renders the artwork record without wishlist and compare actions', function () {
    $product = app(ProductRepository::class)->findOneByField('sku', 'RD847');

    $this->get('/'.$product->url_key)
        ->assertOk()
        ->assertSee('dd-product-record', false)
        ->assertSee('dd-gallery', false)
        ->assertSee('RD847')
        ->assertDontSee('icon-heart', false)
        ->assertDontSee('icon-compare', false);
});

it('renders the branded error page for an unknown URL', function () {
    $this->get('/theme-coverage-page-does-not-exist')
        ->assertNotFound()
        ->assertSee('dd-error', false)
        ->assertSee('dd-masthead', false)
        ->assertDontSee('glow-404', false);
});
