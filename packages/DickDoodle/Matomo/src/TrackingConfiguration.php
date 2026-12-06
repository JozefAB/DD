<?php

namespace DickDoodle\Matomo;

class TrackingConfiguration
{
    /**
     * Return validated channel settings, or disable every tracking entrypoint.
     */
    public function options(): ?array
    {
        if (! core()->getConfigData('matomo.settings.tracking.enabled')) {
            return null;
        }

        $url = rtrim(trim((string) core()->getConfigData('matomo.settings.tracking.url')), '/');
        $siteId = filter_var(core()->getConfigData('matomo.settings.tracking.site_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $parts = parse_url($url);

        if (! $siteId || ! filter_var($url, FILTER_VALIDATE_URL) || ! in_array($parts['scheme'] ?? '', ['https', 'http'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            return null;
        }

        return [
            'matomo_url' => $url,
            'site_id' => $siteId,
            'requires_consent' => (bool) core()->getConfigData('general.gdpr.settings.enabled') && (bool) core()->getConfigData('general.gdpr.cookie.enabled'),
            'enable_cart_tracking' => (bool) (core()->getConfigData('matomo.settings.tracking.enable_cart_tracking') ?? true),
        ];
    }
}
