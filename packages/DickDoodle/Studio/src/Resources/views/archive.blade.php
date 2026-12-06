<x-shop::layouts :has-feature="false">
    <x-slot:title>@lang('studio::app.archive.title')</x-slot>

    <section class="dd-panel dd-content">
        <h1>@lang('studio::app.archive.title')</h1>
        <p>@lang('studio::app.archive.intro')</p>

        <div class="dd-products">
            @forelse ($artworks as $artwork)
                <article class="dd-product">
                    @if ($artwork->public_image_path)
                        <img src="{{ Storage::url($artwork->public_image_path) }}" alt="{{ $artwork->title }}">
                    @endif

                    <div class="dd-product-copy">
                        <h2>{{ $artwork->title }}</h2>
                        <dl>
                            <dt>@lang('studio::app.archive.number')</dt><dd>{{ $artwork->archive_number }}</dd>
                            <dt>@lang('studio::app.archive.medium')</dt><dd>{{ $artwork->medium }}</dd>
                            <dt>@lang('studio::app.archive.dimensions')</dt><dd>{{ $artwork->dimensions }}</dd>
                            <dt>@lang('studio::app.archive.completed')</dt><dd>{{ $artwork->completion_date->format('j F Y') }}</dd>
                        </dl>
                        <strong class="dd-sold">@lang('studio::app.common.sold')</strong>
                    </div>
                </article>
            @empty
                <p>@lang('studio::app.common.empty')</p>
            @endforelse
        </div>
    </section>
</x-shop::layouts>
