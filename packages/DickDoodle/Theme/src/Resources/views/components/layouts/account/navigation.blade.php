<aside class="dd-account-menu">
    <h2>{{ trans('studio::app.common.my-account') }}</h2>
    <p>{{ auth('customer')->user()->first_name }}</p>
    <nav aria-label="{{ trans('studio::app.common.my-account') }}">
        @foreach (menu()->getItems('customer') as $menuItem)
            @foreach ($menuItem->getChildren() as $item)
                @unless (str_contains($item->getUrl(), 'wishlist'))
                    <a href="{{ $item->getUrl() }}" @if($item->isActive()) aria-current="page" @endif>{{ $item->getName() }}</a>
                @endunless
            @endforeach
        @endforeach
    </nav>
</aside>
