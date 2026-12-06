<x-shop::layouts.account>
    <x-slot:title>{{ trans('studio::app.common.my-account') }}</x-slot>
    <x-shop::layouts.account.navigation />
    <section class="dd-account-content">
        <h1>{{ trans('studio::app.common.my-account') }}</h1>
        <p>{{ auth('customer')->user()->name }}</p>
        <p><a href="{{ route('studio.owners.index') }}">{{ trans('studio::app.owner.title') }}</a></p>
        <x-shop::form method="DELETE" :action="route('shop.customer.session.destroy')">
            <button type="submit" class="dd-button">{{ trans('shop::app.components.layouts.header.desktop.bottom.logout') }}</button>
        </x-shop::form>
    </section>
</x-shop::layouts.account>
