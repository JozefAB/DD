<x-shop::layouts :has-feature="false">
    <x-slot:title>@lang('studio::app.claims.resend')</x-slot>

    <section class="dd-panel dd-content">
        <h1>@lang('studio::app.claims.resend')</h1>
        <p>@lang('studio::app.claims.resend-copy')</p>
        <form method="POST" action="{{ route('studio.claims.resend') }}">
            @csrf
            <label for="claim-order">@lang('studio::app.claims.order-reference')</label>
            <input id="claim-order" name="order_reference" value="{{ old('order_reference') }}" required maxlength="255">
            <label for="claim-email">@lang('studio::app.claims.email')</label>
            <input id="claim-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255">
            <button class="dd-button" type="submit">@lang('studio::app.claims.resend-button')</button>
        </form>
    </section>
</x-shop::layouts>
