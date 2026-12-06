<x-shop::layouts.account>
    <x-slot:title>@lang('studio::app.owner.title')</x-slot>

    <div class="mx-4"><x-shop::layouts.account.navigation /></div>

    <section class="dd-panel dd-account-content">
        <h1>@lang('studio::app.owner.title')</h1>
        <p>@lang('studio::app.owner.intro')</p>

        @forelse ($entitlements as $entitlement)
            <article class="dd-owned-artwork">
                @if ($entitlement->artwork->public_image_path)
                    <img src="{{ Storage::url($entitlement->artwork->public_image_path) }}" alt="{{ $entitlement->artwork->title }}">
                @endif
                <div>
                    <h2>{{ $entitlement->artwork->title }}</h2>
                    <p>{{ $entitlement->artwork->archive_number }} · {{ $entitlement->artwork->medium }}</p>
                    <a href="{{ route('studio.owners.show', $entitlement->id) }}">@lang('studio::app.owner.view')</a>
                </div>
            </article>
        @empty
            <p>@lang('studio::app.common.empty')</p>
        @endforelse
    </section>
</x-shop::layouts.account>
