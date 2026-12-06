<x-shop::layouts.account>
    <x-slot:title>{{ $entitlement->artwork->title }}</x-slot>

    <div class="mx-4"><x-shop::layouts.account.navigation /></div>

    <section class="dd-panel dd-account-content">
        <p><a href="{{ route('studio.owners.index') }}">&larr; @lang('studio::app.owner.title')</a></p>
        <h1>{{ $entitlement->artwork->title }}</h1>
        <p>{{ $entitlement->artwork->archive_number }} · {{ $entitlement->artwork->medium }} · {{ $entitlement->artwork->dimensions }}</p>

        @foreach ($entitlement->certificates->whereNull('superseded_at') as $certificate)
            <p><a class="dd-button" href="{{ route('studio.owners.certificate', [$entitlement->id, $certificate->id]) }}">@lang('studio::app.owner.certificate')</a></p>
        @endforeach

        <h2>@lang('studio::app.owner.merchandise')</h2>
        @forelse ($offers as $offer)
            <p><a href="{{ route('shop.product_or_category.index', $offer->product->url_key) }}">{{ $offer->product->name }}</a></p>
        @empty
            <p>@lang('studio::app.owner.no-merchandise')</p>
        @endforelse
    </section>
</x-shop::layouts.account>
