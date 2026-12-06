<x-shop::layouts :has-feature="false">
    <x-slot:title>{{ $entry->seo_title ?: $entry->title }}</x-slot>

    @push('meta')
        <meta name="description" content="{{ $entry->seo_description ?: $entry->excerpt }}">
    @endpush

    <article class="dd-panel dd-content dd-prose">
        <p><a href="{{ route('studio.journal.index') }}">&larr; @lang('studio::app.common.journal')</a></p>
        <h1>{{ $entry->title }}</h1>
        <p><small>{{ $entry->published_at->format('j F Y') }} — @lang('studio::app.journal.by', ['author' => $entry->author])</small></p>
        @if ($entry->hero_image_path)
            <img src="{{ Storage::url($entry->hero_image_path) }}" alt="{{ $entry->hero_alt }}">
        @endif
        {!! Purifier::clean($entry->body) !!}
    </article>
</x-shop::layouts>
