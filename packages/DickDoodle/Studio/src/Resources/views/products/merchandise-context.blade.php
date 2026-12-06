@php
    $artworkId = (int) request('studio_artwork_id');
    $offer = $artworkId
        ? app(\DickDoodle\Studio\Repositories\MerchandiseOfferRepository::class)->findEnabled((int) $product->id, $artworkId)
        : null;
    $cart = \Webkul\Checkout\Facades\Cart::getCart();
    $cartArtworkIds = $cart
        ? $cart->items->map(fn ($item) => app(\DickDoodle\Studio\Repositories\ArtworkRepository::class)->findByProductId((int) $item->product_id)?->id)->filter()->map(fn ($id) => (int) $id)->all()
        : [];
    $allowed = $offer && app(\DickDoodle\Studio\Services\MerchandiseAccessService::class)->allows(
        (int) $product->id,
        $artworkId,
        auth()->guard('customer')->id() ? (int) auth()->guard('customer')->id() : null,
        $cartArtworkIds,
    );
@endphp

@if ($allowed)
    <input type="hidden" name="studio_artwork_id" value="{{ $artworkId }}">
    <p class="dd-notice">@lang('studio::app.merchandise.context', ['title' => $offer->artwork->title, 'archive' => $offer->artwork->archive_number])</p>
@endif
