@php
    $image = product_image()->getProductBaseImage($product);
    $url = route('shop.product_or_category.index', $product->url_key);
    $details = array_filter([$product->artwork_medium, $product->artwork_dimensions]);
@endphp

<article class="dd-product" data-product-sku="{{ $product->sku }}">
    <a href="{{ $url }}"><img src="{{ $image['medium_image_url'] }}" alt="{{ $image['alt'] }}" loading="lazy"></a>
    <div class="dd-product-copy">
        <h2><a href="{{ $url }}">{{ $product->name }}</a></h2>
        <p>
            @if ($details)
                {{ implode(' · ', $details) }}<br>
            @endif
            {{ $product->archive_number ?: $product->sku }}
        </p>
        <div class="dd-price">{!! $product->getTypeInstance()->getPriceHtml() !!}</div>
        @if (! $product->isSaleable())
            <p>{{ trans('studio::app.home.out-of-stock') }}</p>
        @endif
        <a class="dd-button" href="{{ $url }}">{{ trans('studio::app.home.view-product') }}</a>
    </div>
</article>
