<x-shop::layouts :has-feature="false">
    <x-slot:title>@lang('studio::app.timeline.title')</x-slot>

    <section class="dd-panel dd-content">
        <h1>@lang('studio::app.timeline.title')</h1>
        <p>@lang('studio::app.timeline.intro')</p>

        <div class="dd-table-wrap">
            <table class="dd-table">
                <thead><tr><th>@lang('studio::app.timeline.when')</th><th>@lang('studio::app.timeline.what')</th></tr></thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr><td>{{ $entry->date_label }}</td><td><strong>{{ $entry->title }}</strong><br>{{ $entry->summary }}</td></tr>
                    @empty
                        <tr><td colspan="2">@lang('studio::app.common.empty')</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-shop::layouts>
