{!! view_render_event('bagisto.shop.layout.header.before') !!}
<div class="dd-tinybar">{{ trans('studio::app.home.tinybar') }}</div>
<header class="dd-header">
    <div class="dd-stars" aria-hidden="true">★ ★ ★</div>
    <a class="dd-masthead" href="{{ route('shop.home.index') }}">{{ trans('studio::app.common.site-name') }}</a>
    <p class="dd-sub">{{ trans('studio::app.home.strapline') }}</p>
</header>
<div class="dd-welcome" aria-label="{{ trans('studio::app.home.announcement') }}">
    <span aria-hidden="true">{{ trans('studio::app.home.announcement') }}</span>
</div>
<div class="dd-navigation">
    <details class="dd-site-menu" open>
        <summary class="dd-button">{{ trans('studio::app.home.site-menu') }}</summary>
        <nav class="dd-nav" aria-label="{{ trans('studio::app.common.primary-navigation') }}">
            @foreach (['shop.home.index' => 'home', 'studio.drawings.index' => 'shop', 'studio.archive.index' => 'archive', 'studio.timeline.index' => 'timeline', 'studio.journal.index' => 'journal'] as $route => $label)
                <a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif>{{ trans('studio::app.common.'.$label) }}</a>
            @endforeach
            <a href="{{ route('shop.home.index') }}#about">{{ trans('studio::app.common.who-is-richard') }}</a>
            <a href="{{ route('shop.cms.page', 'contact') }}">{{ trans('studio::app.common.contact-richard') }}</a>
        </nav>
    </details>
    <div class="dd-tools">
        <form method="GET" action="{{ route('shop.search.index') }}" class="dd-search" role="search">
            <label class="sr-only" for="dd-search">{{ trans('studio::app.common.search') }}</label>
            <input id="dd-search" name="query" type="search" value="{{ request('query') }}" placeholder="{{ trans('studio::app.common.search') }}">
            <button type="submit" class="dd-button">{{ trans('studio::app.common.search') }}</button>
        </form>
        @if (request()->routeIs('shop.checkout.*') && ! auth('customer')->check())
            @include('shop::checkout.login')
        @else
            <a class="dd-button" href="{{ auth('customer')->check() ? route('shop.customers.account.index') : route('shop.customer.session.index') }}">{{ trans(auth('customer')->check() ? 'studio::app.common.my-account' : 'studio::app.common.sign-in') }}</a>
        @endif
        @include('shop::checkout.cart.mini-cart')
    </div>
</div>
{!! view_render_event('bagisto.shop.layout.header.after') !!}
