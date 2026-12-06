<script>
    (function () {
        const tracker = window.dickDoodleMatomo;
        if (!tracker) return;
        window.__MATOMO_ORDER_PAGE__ = true;
        const order = @json($measurement);
        const orders = window.__MATOMO_ORDERS__ = window.__MATOMO_ORDERS__ || new Set();

        tracker.onConsent(function () {
            if (orders.has(order.id) || !tracker.hasConsent()) return;
            orders.add(order.id);
            tracker.push(['clearEcommerceCart']);
            for (const item of order.items) {
                tracker.push(['addEcommerceItem', item.sku, item.name, null, item.price, item.quantity]);
            }
            tracker.push(['trackEcommerceOrder', order.id, order.grand_total, order.sub_total, order.tax, order.shipping, order.discount]);
            tracker.push(['clearEcommerceCart']);
        });
    })();
</script>
