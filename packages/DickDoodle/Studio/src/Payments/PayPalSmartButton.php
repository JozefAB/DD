<?php

namespace DickDoodle\Studio\Payments;

use Webkul\Paypal\Payment\SmartButton as BagistoPayPalSmartButton;

class PayPalSmartButton extends BagistoPayPalSmartButton
{
    /**
     * Initialize the official SDK from environment-backed Studio config.
     */
    protected function initialize(): void
    {
        $this->clientId = (string) config('studio.paypal.client_id');
        $this->clientSecret = (string) config('studio.paypal.client_secret');
    }
}
