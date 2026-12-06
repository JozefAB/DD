<x-shop::layouts :has-feature="false">
    <x-slot:title>@lang('studio::app.journal.title')</x-slot>

    <section class="dd-panel dd-content">
        <h1>@lang('studio::app.journal.title')</h1>
        <p><a href="{{ route('studio.journal.feed') }}">@lang('studio::app.journal.feed')</a></p>

        @forelse ($entries as $entry)
            <article class="dd-journal-entry">
                <h2><a href="{{ route('studio.journal.show', $entry->slug) }}">{{ $entry->title }}</a></h2>
                <p><small>{{ $entry->published_at->format('j F Y') }} — @lang('studio::app.journal.by', ['author' => $entry->author])</small></p>
                <p>{{ $entry->excerpt }}</p>
                <a href="{{ route('studio.journal.show', $entry->slug) }}">@lang('studio::app.journal.read-more')</a>
            </article>
        @empty
            <p>@lang('studio::app.common.empty')</p>
        @endforelse
    </section>
</x-shop::layouts>
