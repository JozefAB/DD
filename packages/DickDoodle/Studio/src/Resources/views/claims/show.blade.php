<x-shop::layouts :has-feature="false">
    <x-slot:title>@lang('studio::app.claims.title')</x-slot>

    <section class="dd-panel dd-content">
        <h1>@lang('studio::app.claims.title')</h1>
        <p>@lang('studio::app.claims.copy')</p>

        @auth('customer')
            <form method="POST" action="{{ route('studio.claims.store', $token) }}">
                @csrf
                <button class="dd-button" type="submit">@lang('studio::app.claims.button')</button>
            </form>
        @else
            <a class="dd-button" href="{{ route('shop.customer.session.index', ['redirect' => url()->current()]) }}">
                @lang('studio::app.claims.sign-in')
            </a>
        @endauth
    </section>
</x-shop::layouts>
