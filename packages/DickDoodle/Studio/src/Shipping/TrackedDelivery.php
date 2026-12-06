<?php

namespace DickDoodle\Studio\Shipping;

use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Models\CartShippingRate;
use Webkul\Shipping\Carriers\AbstractShipping;

class TrackedDelivery extends AbstractShipping
{
    /** @var string */
    protected $code = 'dick_doodle_tracked';

    /** @var string */
    protected $method = 'dick_doodle_tracked_dick_doodle_tracked';

    /**
     * Calculate a UK, European, or worldwide tracked-delivery rate.
     */
    public function calculate(): CartShippingRate|false
    {
        if (! $this->isAvailable() || ! Cart::getCart()?->shipping_address) {
            return false;
        }

        $country = strtoupper((string) Cart::getCart()->shipping_address->country);
        $europe = array_filter(array_map('trim', explode(',', (string) $this->getConfigData('europe_countries'))));
        $basePrice = $country === 'GB'
            ? 0
            : (in_array($country, $europe, true)
                ? (float) $this->getConfigData('europe_rate')
                : (float) $this->getConfigData('world_rate'));
        $rate = new CartShippingRate;
        $rate->carrier = $this->getCode();
        $rate->carrier_title = $this->getConfigData('title');
        $rate->method = $this->getMethod();
        $rate->method_title = $this->getConfigData('title');
        $rate->method_description = $this->getConfigData('description');
        $rate->base_price = $basePrice;
        $rate->price = core()->convertPrice($basePrice);

        return $rate;
    }
}
