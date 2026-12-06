<x-shop::layouts :has-feature="false">
    <x-slot:title>@lang('studio::app.certificates.title')</x-slot>

    <section class="dd-panel dd-content">
        <h1>@lang('studio::app.certificates.title')</h1>
        <p class="dd-notice">@lang('studio::app.certificates.verified')</p>
        <dl class="dd-facts">
            @foreach ($snapshot as $key => $value)
                <dt>{{ str($key)->replace('_', ' ')->title() }}</dt>
                <dd>{{ $value }}</dd>
            @endforeach
            <dt>@lang('studio::app.certificates.checksum')</dt>
            <dd class="dd-checksum">{{ $certificate->checksum }}</dd>
        </dl>
        <p>@lang('studio::app.certificates.physical')</p>
        <p><small>@lang('studio::app.certificates.privacy')</small></p>
    </section>
</x-shop::layouts>
