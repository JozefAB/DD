<x-admin::layouts>
    <x-slot:title>@lang('studio::app.admin.title')</x-slot>

    <div class="flex items-center justify-between gap-4">
        <h1 class="text-2xl font-semibold dark:text-white">@lang('studio::app.admin.title')</h1>
        <a class="primary-button" href="{{ route('admin.studio.newsletter.csv') }}">@lang('studio::app.admin.download-csv')</a>
    </div>

    <div class="mt-6 grid gap-4 md:grid-cols-3">
        <div class="rounded bg-white p-5 shadow dark:bg-gray-900 dark:text-white"><strong>@lang('studio::app.admin.artworks')</strong><div class="text-3xl">{{ $artworks->count() }}</div></div>
        <div class="rounded bg-white p-5 shadow dark:bg-gray-900 dark:text-white"><strong>@lang('studio::app.admin.subscribers')</strong><div class="text-3xl">{{ $subscriberCount }}</div></div>
        <div class="rounded bg-white p-5 shadow dark:bg-gray-900 dark:text-white"><strong>@lang('studio::app.admin.visitors')</strong><div class="text-3xl">{{ $visitorCount }}</div></div>
    </div>

    <section class="mt-8 grid gap-5 rounded bg-white p-5 shadow dark:bg-gray-900 dark:text-white md:grid-cols-2">
        <div>
            <h2 class="text-xl font-semibold">@lang('studio::app.admin.visitor-days')</h2>
            <dl class="mt-3 grid grid-cols-2 gap-2">
                @forelse ($visitorDays as $day)
                    <dt>{{ $day->visited_on }}</dt><dd>{{ $day->total }}</dd>
                @empty
                    <dt>@lang('studio::app.admin.none')</dt><dd>0</dd>
                @endforelse
            </dl>
        </div>
        <div>
            <h2 class="text-xl font-semibold">@lang('studio::app.admin.subscribers-list')</h2>
            <form class="mt-3 flex gap-2" method="GET">
                <label class="grow">@lang('studio::app.admin.search')<input class="w-full rounded border p-2 dark:bg-gray-950" type="search" name="subscriber_search" value="{{ request('subscriber_search') }}"></label>
                <button class="secondary-button self-end" type="submit">@lang('studio::app.admin.search')</button>
            </form>
            <ul class="mt-3">
                @forelse ($subscribers as $subscriber)
                    <li>{{ $subscriber->email }} — {{ ucfirst($subscriber->status) }}</li>
                @empty
                    <li>@lang('studio::app.admin.none')</li>
                @endforelse
            </ul>
            {{ $subscribers->links() }}
        </div>
    </section>

    <section class="mt-8 rounded bg-white p-5 shadow dark:bg-gray-900 dark:text-white">
        <h2 class="text-xl font-semibold">@lang('studio::app.admin.reservations')</h2>
        @forelse ($reservations as $reservation)
            <form class="mt-4 grid items-end gap-3 md:grid-cols-[1fr_2fr_auto]" method="POST" action="{{ route('admin.studio.reservations.release', $reservation->id) }}">
                @csrf
                <span>#{{ $reservation->id }} — {{ $reservation->expires_at }}</span>
                <label>@lang('studio::app.admin.reason')<input class="w-full rounded border p-2 dark:bg-gray-950" name="reason" required maxlength="1000"></label>
                <button class="secondary-button" type="submit">@lang('studio::app.admin.release')</button>
            </form>
        @empty
            <p class="mt-3">@lang('studio::app.admin.none')</p>
        @endforelse
    </section>

    <section class="mt-8 rounded bg-white p-5 shadow dark:bg-gray-900 dark:text-white">
        <h2 class="text-xl font-semibold">@lang('studio::app.admin.production')</h2>
        @forelse ($jobs as $job)
            <form class="mt-4 flex flex-wrap items-center gap-3" method="POST" action="{{ route('admin.studio.production.update', $job->id) }}">
                @csrf
                <span>#{{ $job->id }} — {{ $job->artwork_snapshot['title'] ?? $job->artwork_id }}</span>
                <select class="rounded border p-2 dark:bg-gray-950" name="status">
                    @foreach (['pending', 'asset_ready', 'in_production', 'dispatched', 'cancelled'] as $status)
                        <option value="{{ $status }}" @selected($job->status === $status)>{{ str($status)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>
                <button class="secondary-button" type="submit">@lang('studio::app.admin.update')</button>
            </form>
        @empty
            <p class="mt-3">@lang('studio::app.admin.none')</p>
        @endforelse
        <div class="mt-4">{{ $jobs->links() }}</div>
    </section>

    <section class="mt-8 rounded bg-white p-5 shadow dark:bg-gray-900 dark:text-white">
        <h2 class="text-xl font-semibold">@lang('studio::app.admin.entitlements')</h2>
        @forelse ($entitlements as $entitlement)
            <div class="mt-5 border-t pt-5">
                <form class="grid items-end gap-3 md:grid-cols-[1fr_1fr_1fr_2fr_auto]" method="POST" action="{{ route('admin.studio.entitlements.update', $entitlement->id) }}">
                    @csrf
                    <span>#{{ $entitlement->id }} — {{ $entitlement->artwork->archive_number }}</span>
                    <label>@lang('studio::app.admin.customer-id')<input class="w-full rounded border p-2 dark:bg-gray-950" type="number" min="1" name="customer_id" value="{{ $entitlement->customer_id }}"></label>
                    <label>@lang('studio::app.admin.status')<select class="w-full rounded border p-2 dark:bg-gray-950" name="status">@foreach (['pending', 'active', 'revoked'] as $status)<option value="{{ $status }}" @selected($entitlement->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
                    <label>@lang('studio::app.admin.reason')<input class="w-full rounded border p-2 dark:bg-gray-950" name="reason" required maxlength="1000"></label>
                    <button class="secondary-button" type="submit">@lang('studio::app.admin.update')</button>
                </form>
                @if ($entitlement->certificates->whereNull('superseded_at')->isNotEmpty())
                    <form class="mt-3 flex flex-wrap items-end gap-3" method="POST" action="{{ route('admin.studio.certificates.replace', $entitlement->id) }}">
                        @csrf
                        <label class="grow">@lang('studio::app.admin.reason')<input class="w-full rounded border p-2 dark:bg-gray-950" name="reason" required maxlength="1000"></label>
                        <button class="secondary-button" type="submit">@lang('studio::app.admin.replace-certificate')</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="mt-3">@lang('studio::app.admin.none')</p>
        @endforelse
    </section>

    <section class="mt-8 rounded bg-white p-5 shadow dark:bg-gray-900 dark:text-white">
        <h2 class="text-xl font-semibold">@lang('studio::app.admin.artworks')</h2>
        @foreach ($artworks as $artwork)
            <div class="mt-5 grid gap-3 border-t pt-5 lg:grid-cols-2">
                <div>
                    <strong>{{ $artwork->archive_number }} — {{ $artwork->title }}</strong>
                    <p>{{ ucfirst($artwork->status) }}</p>
                    @if ($artwork->status === 'sold')
                        <form class="mt-2 flex items-end gap-3" method="POST" action="{{ route('admin.studio.artworks.relist', $artwork->id) }}">
                            @csrf
                            <label class="grow">@lang('studio::app.admin.reason')<input class="w-full rounded border p-2 dark:bg-gray-950" name="reason" required maxlength="1000"></label>
                            <button class="secondary-button" type="submit">@lang('studio::app.admin.relist')</button>
                        </form>
                    @endif
                </div>
                <form class="flex flex-wrap items-end gap-3" method="POST" enctype="multipart/form-data" action="{{ route('admin.studio.production-assets.store', $artwork->id) }}">
                    @csrf
                    <label>@lang('studio::app.admin.production-asset')<input class="block w-full rounded border p-2 dark:bg-gray-950" type="file" name="asset" accept=".tif,.tiff,.png,.jpg,.jpeg,.pdf" required></label>
                    <label class="grow">@lang('studio::app.admin.reason')<input class="w-full rounded border p-2 dark:bg-gray-950" name="reason" required maxlength="1000"></label>
                    <button class="secondary-button" type="submit">@lang('studio::app.admin.upload-asset')</button>
                    @if ($artwork->production_asset_path)
                        <a class="secondary-button" href="{{ route('admin.studio.production-assets.show', $artwork->id) }}">@lang('studio::app.admin.download-asset')</a>
                    @endif
                </form>
            </div>
        @endforeach
    </section>

    <section class="mt-8 rounded bg-white p-5 shadow dark:bg-gray-900 dark:text-white">
        <h2 class="text-xl font-semibold">@lang('studio::app.admin.merchandise-offers')</h2>
        <form class="mt-4 grid items-end gap-3 md:grid-cols-3 lg:grid-cols-6" method="POST" action="{{ route('admin.studio.merchandise-offers.store') }}">
            @csrf
            <label>@lang('studio::app.admin.artwork-id')<input class="w-full rounded border p-2 dark:bg-gray-950" type="number" min="1" name="artwork_id" required></label>
            <label>@lang('studio::app.admin.product-id')<input class="w-full rounded border p-2 dark:bg-gray-950" type="number" min="1" name="product_id" required></label>
            <label>@lang('studio::app.admin.discount-basis-points')<input class="w-full rounded border p-2 dark:bg-gray-950" type="number" min="0" max="10000" name="discount_basis_points" value="0" required></label>
            <label class="flex items-center gap-2"><input type="checkbox" name="enabled" value="1" checked> @lang('studio::app.admin.enabled')</label>
            <label>@lang('studio::app.admin.reason')<input class="w-full rounded border p-2 dark:bg-gray-950" name="reason" required maxlength="1000"></label>
            <button class="secondary-button" type="submit">@lang('studio::app.admin.save-offer')</button>
        </form>
        <ul class="mt-4">
            @forelse ($merchandiseOffers as $offer)
                <li>#{{ $offer->id }} — {{ $offer->artwork->archive_number }} / {{ $offer->product->name }} / {{ $offer->discount_basis_points / 100 }}% / {{ $offer->enabled ? trans('studio::app.admin.enabled') : trans('studio::app.admin.status') }}</li>
            @empty
                <li>@lang('studio::app.admin.none')</li>
            @endforelse
        </ul>
    </section>
</x-admin::layouts>
