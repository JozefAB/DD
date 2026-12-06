{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0"><channel>
    <title>{{ config('app.name') }} — @lang('studio::app.common.journal')</title>
    <link>{{ route('studio.journal.index') }}</link>
    <description>@lang('studio::app.journal.title')</description>
    @foreach ($entries as $entry)
        <item>
            <title><![CDATA[{{ $entry->title }}]]></title>
            <link>{{ route('studio.journal.show', $entry->slug) }}</link>
            <guid>{{ route('studio.journal.show', $entry->slug) }}</guid>
            <pubDate>{{ $entry->published_at->toRfc2822String() }}</pubDate>
            <description><![CDATA[{{ $entry->excerpt }}]]></description>
        </item>
    @endforeach
</channel></rss>
