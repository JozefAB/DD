@php
    $channel = core()->getCurrentChannel();
    $cartCount = cart()->getCart()?->items_count ?? 0;
    $updatedAt = $studioLastUpdated ? \Illuminate\Support\Carbon::parse($studioLastUpdated) : now();
@endphp

@push('meta')
    <meta name="description" content="{{ $channel->home_seo['meta_description'] ?? trans('studio::app.home.intro-two') }}">
@endpush

@push('scripts')
    <script id="dd-initial-cart" type="application/json">{!! json_encode(['items_qty' => $cartCount]) !!}</script>
@endpush

<x-shop::layouts :has-header="false" :has-feature="false" :has-footer="false">
    <x-slot:title>{{ $channel->home_seo['meta_title'] ?? trans('studio::app.common.site-name') }}</x-slot>

    <div class="dd-home">
        <div class="dd-layout">
            <aside class="dd-sidebar" aria-label="@lang('studio::app.common.site-information')">
                <section class="dd-sidebox">
                    <h2>@lang('studio::app.home.site-menu')</h2>
                    <ul>
                        <li><a href="{{ route('studio.drawings.index') }}">@lang('studio::app.common.pictures-for-sale')</a></li>
                        <li><a href="#about">@lang('studio::app.common.who-is-richard')</a></li>
                        <li><a href="{{ route('studio.timeline.index') }}">@lang('studio::app.common.long-tradition')</a></li>
                        <li><a href="#postage">@lang('studio::app.common.post-packing')</a></li>
                        <li><a href="{{ route('shop.cms.page', 'contact') }}">@lang('studio::app.common.contact-richard')</a></li>
                    </ul>
                </section>

                <section class="dd-sidebox">
                    <h2>@lang('studio::app.home.visitors')</h2>
                    <div><strong>@lang('studio::app.home.visitor-number')</strong><span class="dd-counter">{{ $studioVisitor }}</span></div>
                </section>

                <section class="dd-sidebox">
                    <h2>@lang('studio::app.home.whats-new')</h2>
                    <div>
                        @forelse ($studioNews as $entry)
                            <p><a href="{{ $entry['url'] }}">{{ $entry['date']->format('j/n') }} — {{ $entry['title'] }}</a></p>
                        @empty
                            <p>@lang('studio::app.common.empty')</p>
                        @endforelse
                    </div>
                </section>
            </aside>

            <div class="dd-main" id="main-content">
                <h1>@lang('studio::app.home.title')</h1>

                <div class="dd-intro" id="about">
                    <figure>
                        <img src="{{ bagisto_asset('images/richard-amateur.webp', 'dick-doodle') }}" alt="@lang('studio::app.home.portrait-alt')">
                        <figcaption class="dd-caption">@lang('studio::app.home.portrait-caption')</figcaption>
                    </figure>
                    <div class="dd-hello">
                        <p><strong><u>@lang('studio::app.home.hello-title')</u></strong> @lang('studio::app.home.intro-one')</p>
                        <p>@lang('studio::app.home.intro-two')</p>
                        <p>@lang('studio::app.home.intro-three')</p>
                        <p>@lang('studio::app.home.intro-four')</p>
                        <div class="dd-signature">@lang('studio::app.home.signature')</div>
                    </div>
                </div>

                <div class="dd-divider" aria-hidden="true">◆ ◆ ◆ ◆ ◆</div>
                <div class="dd-notice"><strong>@lang('studio::app.home.important')</strong> @lang('studio::app.home.original-notice')</div>

                <h2 class="dd-shop-title">@lang('studio::app.common.shop')</h2>
                <div class="dd-filters"><strong>@lang('studio::app.home.show-me')</strong> <a class="dd-button" href="{{ route('studio.drawings.index') }}">@lang('studio::app.home.all')</a> <a class="dd-button" href="{{ route('studio.drawings.index', ['medium' => 'Graphite']) }}">@lang('studio::app.home.pencil')</a> <a class="dd-button" href="{{ route('studio.drawings.index', ['medium' => 'Charcoal']) }}">@lang('studio::app.home.charcoal')</a> <a class="dd-button" href="{{ route('studio.drawings.index', ['medium' => 'colour']) }}">@lang('studio::app.home.colour')</a></div>

                <div class="dd-products">
                    @forelse ($studioProducts as $product)
                        @include('studio::products.catalogue-card', ['product' => $product])
                    @empty
                        <p>@lang('studio::app.common.empty')</p>
                    @endforelse
                </div>

                <h2>@lang('studio::app.timeline.title')</h2>
                <p>@lang('studio::app.timeline.intro')</p>
                <div class="dd-table-wrap">
                    <table class="dd-table">
                        <thead><tr><th>@lang('studio::app.timeline.when')</th><th>@lang('studio::app.timeline.what')</th></tr></thead>
                        <tbody>
                            @foreach ($studioTimeline as $entry)
                                <tr><td>{{ $entry->date_label }}</td><td><strong>{{ $entry->title }}</strong><br>{{ $entry->summary }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <h2 id="postage">@lang('studio::app.home.postage-title')</h2>
                <div class="dd-packing">
                    <img src="{{ bagisto_asset('images/packing-amateur.webp', 'dick-doodle') }}" alt="@lang('studio::app.home.postage-alt')">
                    <div>
                        <p>@lang('studio::app.home.postage-copy')</p>
                        <ul><li>@lang('studio::app.home.postage-free')</li><li>@lang('studio::app.home.postage-tracked')</li><li>@lang('studio::app.home.postage-certificate')</li><li>@lang('studio::app.home.postage-days')</li></ul>
                        <p><em>@lang('studio::app.home.postage-caption')</em></p>
                    </div>
                </div>

                <section class="dd-newsletter" id="contact">
                    <h2>@lang('studio::app.newsletter.title')</h2>
                    <p>@lang('studio::app.newsletter.copy')</p>
                    <form class="dd-emailrow" method="POST" action="{{ route('studio.newsletter.store') }}">
                        @csrf
                        <label class="sr-only" for="dd-newsletter-email">@lang('studio::app.newsletter.email')</label>
                        <input id="dd-newsletter-email" name="email" type="email" placeholder="@lang('studio::app.newsletter.placeholder')" autocomplete="email" required>
                        <button type="submit">@lang('studio::app.newsletter.join')</button>
                    </form>
                </section>
            </div>
        </div>


    </div>
</x-shop::layouts>
