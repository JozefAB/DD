<script>
    (function () {
        if (window.dickDoodleMatomo) return;

        const queue = window._paq = window._paq || [];
        const requiresConsent = @json($requires_consent);
        let granted = false;
        let loaded = false;

        function hasConsent() {
            return !requiresConsent || document.cookie.split(';').some(cookie => cookie.trim() === 'cookie-consent=1');
        }

        function safeUrl(value) {
            if (!value) return '';
            try {
                const url = new URL(value, location.href);
                url.hash = '';
                for (const key of [...url.searchParams.keys()]) {
                    if (!/^(utm_|mtm_|pk_)/.test(key)) url.searchParams.delete(key);
                }
                url.pathname = url.pathname.replace(/(\/(?:claim|certificate|newsletter\/(?:confirm|unsubscribe)|customer\/reset-password|customer\/account\/artworks))\/.*$/, '$1/redacted');
                return url.href;
            } catch {
                return '';
            }
        }

        if (requiresConsent) queue.push(['requireConsent']);
        queue.push(['setTrackerUrl', @js($matomo_url.'/matomo.php')]);
        queue.push(['setSiteId', @json($site_id)]);
        queue.push(['setCustomUrl', safeUrl(location.href)]);
        queue.push(['setReferrerUrl', safeUrl(document.referrer)]);
        queue.push(['enableLinkTracking']);

        window.dickDoodleMatomo = {
            hasConsent,
            push(command) {
                if (hasConsent()) window._paq.push(command);
            },
            onConsent(callback) {
                if (hasConsent()) callback();
                else window.addEventListener('matomo:consent-granted', callback, { once: true });
            },
        };

        function updateConsent() {
            const allowed = hasConsent();
            if (allowed === granted) return;
            granted = allowed;

            if (!allowed) {
                window._paq.push(['forgetConsentGiven']);
                window.dispatchEvent(new CustomEvent('matomo:consent-revoked'));
                return;
            }

            if (requiresConsent) window._paq.push(['setConsentGiven']);
            if (!loaded) {
                loaded = true;
                const script = document.createElement('script');
                script.async = true;
                script.referrerPolicy = 'no-referrer';
                script.src = @js($matomo_url.'/matomo.js');
                document.head.appendChild(script);
            }
            window.dispatchEvent(new CustomEvent('matomo:consent-granted'));
        }

        updateConsent();
        if (requiresConsent) setInterval(updateConsent, 500);
    })();
</script>
