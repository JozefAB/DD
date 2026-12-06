<x-shop::layouts :has-feature="false">
    <x-slot:title>{{ trans("shop::app.errors.{$errorCode}.title") }}</x-slot>
    <section class="dd-panel dd-content dd-error" role="status">
        <h1>{{ $errorCode }} — {{ trans("shop::app.errors.{$errorCode}.title") }}</h1>
        <p>{{ $errorCode === 503 && core()->getCurrentChannel()->maintenance_mode_text ? core()->getCurrentChannel()->maintenance_mode_text : trans("shop::app.errors.{$errorCode}.description") }}</p>
        <a class="dd-button" href="{{ route('shop.home.index') }}">{{ trans('studio::app.common.home') }}</a>
        <a href="{{ route('studio.drawings.index') }}">{{ trans('studio::app.common.shop') }}</a>
    </section>
</x-shop::layouts>
