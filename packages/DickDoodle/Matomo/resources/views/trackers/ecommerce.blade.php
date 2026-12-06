<script>
    (function () {
        const tracker = window.dickDoodleMatomo;
        if (!tracker || window.__MATOMO_ECOMMERCE_LOADED__) return;
        window.__MATOMO_ECOMMERCE_LOADED__ = true;

        const product = @json($product);
        const enableCartTracking = @json($enable_cart_tracking);
        let pageViewFired = false;
        let timer;
        let revision = 0;
        let lastCart = null;

        tracker.onConsent(function () {
            if (pageViewFired) return;
            pageViewFired = true;
            if (product) tracker.push(['setEcommerceView', product.sku, product.name, null, product.price]);
            tracker.push(['trackPageView']);
        });

        function scheduleCartUpdate() {
            if (!tracker.hasConsent() || window.__MATOMO_ORDER_PAGE__) return;
            const currentRevision = ++revision;
            clearTimeout(timer);
            timer = setTimeout(async function () {
                try {
                    const response = await fetch(@js(route('matomo.cart', [], false)), {
                        credentials: 'same-origin',
                        cache: 'no-store',
                        headers: { Accept: 'application/json' },
                    });
                    if (!response.ok) return;
                    const cart = await response.json();
                    if (currentRevision !== revision || !tracker.hasConsent()) return;
                    const signature = JSON.stringify(cart);
                    if (signature === lastCart) return;
                    lastCart = signature;
                    tracker.push(['clearEcommerceCart']);
                    for (const item of cart.items) {
                        tracker.push(['addEcommerceItem', item.sku, item.name, null, Number(item.price), Number(item.quantity)]);
                    }
                    tracker.push(['trackEcommerceCartUpdate', Number(cart.grand_total)]);
                } catch {}
            }, 150);
        }

        window.addEventListener('matomo:consent-revoked', function () {
            ++revision;
            clearTimeout(timer);
            lastCart = null;
        });

        function requestMethod(config) {
            let data = config.data;
            if (typeof data === 'string') {
                try { data = JSON.parse(data); } catch { data = new URLSearchParams(data); }
            }
            return String((typeof data?.get === 'function' ? data.get('_method') : data?._method) || config.method || 'get').toLowerCase();
        }

        function attach() {
            if (!enableCartTracking || window.__MATOMO_ORDER_PAGE__) return true;
            const properties = window.app?.config?.globalProperties;
            const axios = properties?.$axios || window.axios;
            const emitter = properties?.$emitter;

            if (axios && !axios.__matomoCartInterceptor) {
                axios.__matomoCartInterceptor = true;
                axios.interceptors.response.use(function (response) {
                    try {
                        const config = response.config || {};
                        const path = new URL(config.url || '', location.href).pathname.replace(/\/$/, '');
                        const method = requestMethod(config);
                        const mutation = (path.endsWith('/api/checkout/cart') && ['post', 'put', 'delete'].includes(method))
                            || (path.endsWith('/api/checkout/cart/selected') && method === 'delete');
                        if (mutation && tracker.hasConsent()) {
                            const action = method === 'post' ? 'Add to Cart' : method === 'put' ? 'Update Cart Quantity' : 'Remove from Cart';
                            tracker.push(['trackEvent', 'Ecommerce', action]);
                            scheduleCartUpdate();
                        }
                    } catch {}
                    return response;
                });
            }
            if (emitter && !emitter.__matomoCartListener) {
                emitter.__matomoCartListener = true;
                emitter.on('update-mini-cart', scheduleCartUpdate);
            }
            return Boolean(axios && emitter);
        }

        function ready() {
            if (attach()) return;
            let tries = 0;
            const poll = setInterval(function () {
                if (attach() || ++tries >= 100) clearInterval(poll);
            }, 50);
        }

        attach();
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ready);
        else ready();
    })();
</script>
