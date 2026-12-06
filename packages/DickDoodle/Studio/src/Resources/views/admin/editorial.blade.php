<x-admin::layouts>
    <x-slot:title>@lang('studio::app.admin.editorial-title')</x-slot>

    @php
        $input = 'w-full rounded border px-3 py-2 dark:bg-gray-950';
    @endphp

    <h1 class="text-2xl font-semibold dark:text-white">@lang('studio::app.admin.editorial-title')</h1>

    <section class="mt-6 rounded bg-white p-5 shadow dark:bg-gray-900 dark:text-white">
        <h2 class="text-xl font-semibold">@lang('studio::app.admin.homepage-settings')</h2>
        <form class="mt-4 grid gap-4 md:grid-cols-2" method="POST" action="{{ route('admin.studio.settings.update') }}">
            @csrf
            <label>@lang('studio::app.admin.visitor-offset')<input class="{{ $input }}" type="number" min="0" name="visitor_legacy_offset" value="{{ old('visitor_legacy_offset', $visitorOffset) }}" required></label>
            <label>@lang('studio::app.admin.site-updated-at')<input class="{{ $input }}" type="datetime-local" name="site_last_updated_at" value="{{ old('site_last_updated_at', $lastUpdated ? \Illuminate\Support\Carbon::parse($lastUpdated)->format('Y-m-d\TH:i') : '') }}" required></label>
            <label class="md:col-span-2">@lang('studio::app.admin.whats-new-override')<textarea class="{{ $input }}" name="whats_new_override" maxlength="2000">{{ old('whats_new_override', $whatsNewOverride) }}</textarea></label>
            <button class="primary-button justify-self-start" type="submit">@lang('studio::app.admin.save-settings')</button>
        </form>
    </section>

    <section class="mt-6 rounded bg-white p-5 shadow dark:bg-gray-900 dark:text-white">
        <h2 class="text-xl font-semibold">@lang('studio::app.admin.timeline-entries')</h2>
        @foreach ($timelineEntries->prepend(new \DickDoodle\Studio\Models\TimelineEntry(['locale' => 'en', 'sort_order' => $timelineEntries->count() + 1])) as $entry)
            <form class="mt-5 grid gap-3 border-t pt-5 md:grid-cols-2" method="POST" action="{{ $entry->exists ? route('admin.studio.timeline.update', $entry->id) : route('admin.studio.timeline.store') }}">
                @csrf
                <label>@lang('studio::app.admin.locale')<input class="{{ $input }}" name="locale" value="{{ $entry->locale }}" required></label>
                <label>@lang('studio::app.admin.date-label')<input class="{{ $input }}" name="date_label" value="{{ $entry->date_label }}" required></label>
                <label>@lang('studio::app.admin.entry-title')<input class="{{ $input }}" name="title" value="{{ $entry->title }}" required></label>
                <label>@lang('studio::app.admin.sort-order')<input class="{{ $input }}" type="number" min="0" name="sort_order" value="{{ $entry->sort_order }}" required></label>
                <label class="md:col-span-2">@lang('studio::app.admin.summary')<textarea class="{{ $input }}" name="summary" required>{{ $entry->summary }}</textarea></label>
                <label class="md:col-span-2">@lang('studio::app.admin.body')<textarea class="{{ $input }}" rows="5" name="body" required>{{ $entry->body }}</textarea></label>
                <label>@lang('studio::app.admin.image-path')<input class="{{ $input }}" name="image_path" value="{{ $entry->image_path }}"></label>
                <label>@lang('studio::app.admin.source-notes')<textarea class="{{ $input }}" name="source_notes">{{ $entry->source_notes }}</textarea></label>
                <label>@lang('studio::app.admin.seo-title')<input class="{{ $input }}" name="seo_title" value="{{ $entry->seo_title }}"></label>
                <label>@lang('studio::app.admin.seo-description')<input class="{{ $input }}" name="seo_description" value="{{ $entry->seo_description }}"></label>
                <label class="flex items-center gap-2"><input type="checkbox" name="is_published" value="1" @checked($entry->is_published)> @lang('studio::app.admin.published')</label>
                <button class="primary-button justify-self-start" type="submit">{{ $entry->exists ? trans('studio::app.admin.save-entry') : trans('studio::app.admin.add-entry') }}</button>
            </form>
            @if ($entry->exists)
                <form class="mt-2 flex gap-3" method="POST" action="{{ route('admin.studio.timeline.delete', $entry->id) }}">
                    @csrf @method('DELETE')
                    <label class="grow">@lang('studio::app.admin.delete-reason')<input class="{{ $input }}" name="reason" required maxlength="1000"></label>
                    <button class="secondary-button self-end" type="submit">@lang('studio::app.admin.delete-entry')</button>
                </form>
            @endif
        @endforeach
    </section>

    <section class="mt-6 rounded bg-white p-5 shadow dark:bg-gray-900 dark:text-white">
        <h2 class="text-xl font-semibold">@lang('studio::app.admin.journal-entries')</h2>
        @foreach ($journalEntries->prepend(new \DickDoodle\Studio\Models\JournalEntry(['locale' => 'en', 'status' => 'draft', 'author' => 'Richard Doodle'])) as $entry)
            <form class="mt-5 grid gap-3 border-t pt-5 md:grid-cols-2" method="POST" action="{{ $entry->exists ? route('admin.studio.journal.update', $entry->id) : route('admin.studio.journal.store') }}">
                @csrf
                <label>@lang('studio::app.admin.locale')<input class="{{ $input }}" name="locale" value="{{ $entry->locale }}" required></label>
                <label>@lang('studio::app.admin.slug')<input class="{{ $input }}" name="slug" value="{{ $entry->slug }}" required></label>
                <label>@lang('studio::app.admin.entry-title')<input class="{{ $input }}" name="title" value="{{ $entry->title }}" required></label>
                <label>@lang('studio::app.admin.author')<input class="{{ $input }}" name="author" value="{{ $entry->author }}" required></label>
                <label class="md:col-span-2">@lang('studio::app.admin.summary')<textarea class="{{ $input }}" name="excerpt" required>{{ $entry->excerpt }}</textarea></label>
                <label class="md:col-span-2">@lang('studio::app.admin.body')<textarea class="{{ $input }}" rows="7" name="body" required>{{ $entry->body }}</textarea></label>
                <label>@lang('studio::app.admin.image-path')<input class="{{ $input }}" name="hero_image_path" value="{{ $entry->hero_image_path }}"></label>
                <label>@lang('studio::app.admin.hero-alt')<input class="{{ $input }}" name="hero_alt" value="{{ $entry->hero_alt }}"></label>
                <label>@lang('studio::app.admin.status')<select class="{{ $input }}" name="status"><option value="draft" @selected($entry->status === 'draft')>Draft</option><option value="scheduled" @selected($entry->status === 'scheduled')>Scheduled</option><option value="published" @selected($entry->status === 'published')>Published</option></select></label>
                <label>@lang('studio::app.admin.published-at')<input class="{{ $input }}" type="datetime-local" name="published_at" value="{{ $entry->published_at?->format('Y-m-d\TH:i') }}"></label>
                <label>@lang('studio::app.admin.seo-title')<input class="{{ $input }}" name="seo_title" value="{{ $entry->seo_title }}"></label>
                <label>@lang('studio::app.admin.seo-description')<input class="{{ $input }}" name="seo_description" value="{{ $entry->seo_description }}"></label>
                <label class="flex items-center gap-2"><input type="checkbox" name="feature_on_homepage" value="1" @checked($entry->feature_on_homepage)> @lang('studio::app.admin.feature-homepage')</label>
                <button class="primary-button justify-self-start" type="submit">{{ $entry->exists ? trans('studio::app.admin.save-entry') : trans('studio::app.admin.add-entry') }}</button>
            </form>
            @if ($entry->exists)
                <form class="mt-2 flex gap-3" method="POST" action="{{ route('admin.studio.journal.delete', $entry->id) }}">
                    @csrf @method('DELETE')
                    <label class="grow">@lang('studio::app.admin.delete-reason')<input class="{{ $input }}" name="reason" required maxlength="1000"></label>
                    <button class="secondary-button self-end" type="submit">@lang('studio::app.admin.delete-entry')</button>
                </form>
            @endif
        @endforeach
    </section>
</x-admin::layouts>
