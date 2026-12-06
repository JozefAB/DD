
@push('meta')
    <meta name="title" content="{{ $page->meta_title }}" />

    <meta name="description" content="{{ $page->meta_description }}" />

    <meta name="keywords" content="{{ $page->meta_keywords }}" />
@endPush


<x-shop::layouts>
    
    <x-slot:title>
        {{ $page->meta_title }}
    </x-slot>

    
    <div class="dd-panel dd-content dd-prose">
        {!! $page->html_content !!}
    </div>
</x-shop::layouts>
