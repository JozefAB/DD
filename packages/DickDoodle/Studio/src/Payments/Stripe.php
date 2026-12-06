<?php

namespace DickDoodle\Studio\Payments;

use Webkul\Stripe\Payment\Stripe as BagistoStripe;

class Stripe extends BagistoStripe
{
    /**
     * Prefer Bagisto's channel-aware setting, with the environment as a safe
     * fallback for deployments that keep credentials outside the database.
     */
    public function getApiKey(): ?string
    {
        return parent::getApiKey() ?: config('studio.stripe.secret_key');
    }

    /**
     * Use the environment-backed publishable key configured for Studio.
     */
    public function getPublishableKey(): ?string
    {
        return parent::getPublishableKey() ?: config('studio.stripe.publishable_key');
    }

    /**
     * Keep Stripe unavailable until both environment values are present.
     */
    public function hasValidCredentials(): bool
    {
        return filled($this->getApiKey()) && filled($this->getPublishableKey());
    }
}
