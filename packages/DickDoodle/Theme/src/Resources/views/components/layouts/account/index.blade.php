<x-shop::layouts :has-feature="false">
    <x-slot:title>{{ $title ?? trans('studio::app.common.my-account') }}</x-slot>
    <div class="dd-account-page">
        <x-shop::layouts.account.breadcrumb />
        <div class="dd-account-layout">{{ $slot }}</div>
    </div>
</x-shop::layouts>
