@php
    $artwork = app(\DickDoodle\Studio\Repositories\ArtworkRepository::class)->findByProductId((int) $product->id);
    $offers = $artwork
        ? app(\DickDoodle\Studio\Repositories\MerchandiseOfferRepository::class)->enabledForArtwork($artwork->id)
        : collect();
@endphp

@if ($artwork?->status === 'available' && $offers->isNotEmpty())
    <aside class="dd-panel mt-4">
        <h2>@lang('studio::app.merchandise.offers-title')</h2>
        <p>@lang('studio::app.merchandise.offers-copy')</p>
        <ul>
            @foreach ($offers as $offer)
                <li>
                    <a href="{{ route('shop.product_or_category.index', $offer->product->url_key) }}?studio_artwork_id={{ $artwork->id }}">{{ $offer->product->name }}</a>
                    @if ($offer->discount_basis_points)
                        — @lang('studio::app.merchandise.discount', ['percent' => $offer->discount_basis_points / 100])
                    @endif
                </li>
            @endforeach
        </ul>
    </aside>
@endif
