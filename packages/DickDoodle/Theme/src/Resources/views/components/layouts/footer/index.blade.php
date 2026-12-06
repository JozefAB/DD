<footer class="dd-footer">
    <div class="dd-footer-note"><a href="{{ route('shop.cms.page', 'delivery') }}">{{ trans('studio::app.common.post-packing') }}</a> · <a href="{{ route('shop.cms.page', 'authenticity') }}">{{ trans('studio::app.common.authenticity') }}</a></div>
    <div class="dd-badges" aria-hidden="true">📧 &nbsp; 🇬🇧 &nbsp; ✏️ &nbsp; ☕</div>
    <nav aria-label="{{ trans('studio::app.common.site-information') }}">
        @foreach (['privacy', 'cookies', 'delivery', 'returns', 'authenticity', 'contact'] as $page)
            <a href="{{ route('shop.cms.page', $page) }}">{{ trans('studio::app.common.'.($page === 'contact' ? 'contact-richard' : $page)) }}</a>
        @endforeach
    </nav>
    @if ($studioFooterUpdated ?? null)
        <p>{{ trans('studio::app.home.last-updated', ['date' => \Illuminate\Support\Carbon::parse($studioFooterUpdated)->timezone(config('app.timezone'))->format('j F Y')]) }}</p>
    @endif
    <p>{{ trans('studio::app.home.copyright', ['year' => now()->year]) }}</p>
</footer>
