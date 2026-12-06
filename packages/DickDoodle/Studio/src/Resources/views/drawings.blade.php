<x-shop::layouts :has-feature="false">
    <x-slot:title>@lang('studio::app.common.shop')</x-slot>

    <section class="dd-panel dd-content">
        <h1>@lang('studio::app.common.shop')</h1>
        <div class="dd-filters"><strong>@lang('studio::app.home.show-me')</strong> <a class="dd-button" href="{{ route('studio.drawings.index') }}">@lang('studio::app.home.all')</a> <a class="dd-button" href="{{ route('studio.drawings.index', ['medium' => 'Graphite']) }}">@lang('studio::app.home.pencil')</a> <a class="dd-button" href="{{ route('studio.drawings.index', ['medium' => 'Charcoal']) }}">@lang('studio::app.home.charcoal')</a> <a class="dd-button" href="{{ route('studio.drawings.index', ['medium' => 'colour']) }}">@lang('studio::app.home.colour')</a></div>
        <div class="dd-products">
            @forelse ($products as $product)
                @include('studio::products.catalogue-card', ['product' => $product])
            @empty
                <p>@lang('studio::app.common.empty')</p>
            @endforelse
        </div>
        {{ $products->links() }}
    </section>
</x-shop::layouts>
