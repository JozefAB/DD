@props(['hasHeader' => true, 'hasFeature' => true, 'hasFooter' => true])
@php
    $checkout = request()->routeIs('shop.checkout.*');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ core()->getCurrentLocale()->direction }}">
    <head>
        {!! view_render_event('bagisto.shop.layout.head.before') !!}
        <meta charset="UTF-8">
        <meta http-equiv="content-language" content="{{ app()->getLocale() }}">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="base-url" content="{{ url()->to('/') }}">
        <meta name="currency" content="{{ core()->getCurrentCurrency()->toJson() }}">
        <title>{{ $title ?? trans('studio::app.common.site-name') }}</title>
        @stack('meta')
        <link rel="icon" href="{{ core()->getCurrentChannel()->favicon_url ?? bagisto_asset('images/favicon.ico') }}">
        @bagistoVite(['src/Resources/assets/css/app.css', 'src/Resources/assets/js/app.js'])
        @stack('styles')
        <style>{!! core()->getConfigData('general.content.custom_scripts.custom_css') !!}</style>
        {!! view_render_event('bagisto.shop.layout.head.after') !!}
    </head>
    <body class="dd-storefront {{ $checkout ? 'dd-checkout' : '' }} {{ request()->routeIs('shop.home.index') ? 'dd-is-home' : 'dd-interior' }}">
        {!! view_render_event('bagisto.shop.layout.body.before') !!}
        <a class="dd-skip" href="#main">{{ trans('studio::app.theme.skip') }}</a>
        <div id="app">
            <x-shop::flash-group />
            <x-shop::modal.confirm />
            <x-shop::layouts.header />
            @if (core()->getConfigData('general.gdpr.settings.enabled') && core()->getConfigData('general.gdpr.cookie.enabled'))
                <x-shop::layouts.cookie />
            @endif
            {!! view_render_event('bagisto.shop.layout.content.before') !!}
            <main id="main" tabindex="-1">{{ $slot }}</main>
            {!! view_render_event('bagisto.shop.layout.content.after') !!}
            <x-shop::layouts.footer />
        </div>
        {!! view_render_event('bagisto.shop.layout.body.after') !!}
        @stack('scripts')
        {!! view_render_event('bagisto.shop.layout.vue-app-mount.before') !!}
        <script>
            function mountApp() { app.mount('#app'); }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', mountApp);
            } else {
                mountApp();
            }
        </script>
        {!! view_render_event('bagisto.shop.layout.vue-app-mount.after') !!}
        <script>{!! core()->getConfigData('general.content.custom_scripts.custom_javascript') !!}</script>
    </body>
</html>
