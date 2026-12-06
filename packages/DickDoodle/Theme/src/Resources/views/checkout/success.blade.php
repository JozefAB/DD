<x-shop::layouts
	:has-header="true"
	:has-feature="false"
	:has-footer="true"
>
    
    <x-slot:title>
		@lang('shop::app.checkout.success.thanks')
    </x-slot>
<div class="dd-page dd-page-checkout-success">
    <h1 class="dd-page-title">{{ trans('shop::app.checkout.success.thanks') }}</h1>

	<div class="container mt-8 px-[60px] max-lg:px-8">
		<div class="grid place-items-center gap-y-5 max-md:gap-y-2.5">
			{!! view_render_event('bagisto.shop.checkout.success.image.before', ['order' => $order]) !!}

			<img
				class="max-md:h-[100px] max-md:w-[100px]"
				src="{{ bagisto_asset('images/thank-you.png') }}"
				alt="@lang('shop::app.checkout.success.thanks')"
				title="@lang('shop::app.checkout.success.thanks')"
                loading="lazy"
                decoding="async"
			>

			{!! view_render_event('bagisto.shop.checkout.success.image.after', ['order' => $order]) !!}

			<p class="text-xl max-md:text-sm">
				@if (auth()->guard('customer')->user())
					@lang('shop::app.checkout.success.order-id-info', [
						'order_id' => '<a class="text-blue-700" href="'.route('shop.customers.account.orders.view', $order->id).'">'.$order->increment_id.'</a>'
					])
				@else
					@lang('shop::app.checkout.success.order-id-info', ['order_id' => $order->increment_id])
				@endif
			</p>

			<p class="font-medium md:text-2xl">
				@lang('shop::app.checkout.success.thanks')
			</p>

			<p class="text-xl text-zinc-500 max-md:text-center max-md:text-xs">
				@if (! empty($order->checkout_message))
					{!! nl2br($order->checkout_message) !!}
				@else
					@lang('shop::app.checkout.success.info')
				@endif
			</p>

			{!! view_render_event('bagisto.shop.checkout.success.continue-shopping.before', ['order' => $order]) !!}

			<a href="{{ route('shop.home.index') }}">
				<div class="dd-button">
             		@lang('shop::app.checkout.cart.index.continue-shopping')
				</div>
			</a>

			{!! view_render_event('bagisto.shop.checkout.success.continue-shopping.after', ['order' => $order]) !!}
		</div>
	</div>
</div>
</x-shop::layouts>
