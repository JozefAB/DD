import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import vm from 'node:vm';

const fixtures = JSON.parse(execFileSync('php84', ['packages/DickDoodle/Matomo/tests/render-trackers.php'], { encoding: 'utf8' }));
let assertions = 0;
function check(value, expected) { assert.deepEqual(JSON.parse(JSON.stringify(value)), expected); assertions++; }
function browser() {
    const listeners = new Map();
    const timeouts = new Map();
    const intervals = new Map();
    const scripts = [];
    const interceptors = [];
    const emissions = new Map();
    let sequence = 0;
    const state = { cart: { grand_total: 185, items: [{ sku: 'RD847', name: 'Long Meg No. 3', price: 185, quantity: 1 }] }, requests: 0 };
    const axios = { interceptors: { response: { use(callback) { interceptors.push(callback); } } } };
    const context = vm.createContext({
        URL, URLSearchParams, Set,
        location: new URL('https://store.example.test/claim/secret-token?email=buyer%40example.test&utm_source=letter'),
        document: {
            cookie: '', readyState: 'complete', referrer: 'https://store.example.test/customer/reset-password/secret?token=abc',
            head: { appendChild(script) { scripts.push(script); } },
            createElement() { return {}; },
        },
        setTimeout(callback) { const id = ++sequence; timeouts.set(id, callback); return id; },
        clearTimeout(id) { timeouts.delete(id); },
        setInterval(callback) { const id = ++sequence; intervals.set(id, callback); return id; },
        clearInterval(id) { intervals.delete(id); },
        CustomEvent: class { constructor(type) { this.type = type; } },
        addEventListener(type, callback, options) {
            const entries = listeners.get(type) || [];
            entries.push({ callback, once: options?.once });
            listeners.set(type, entries);
        },
        dispatchEvent(event) {
            const entries = listeners.get(event.type) || [];
            listeners.set(event.type, entries.filter(entry => !entry.once));
            for (const entry of entries) entry.callback(event);
        },
        axios,
        app: { config: { globalProperties: { $axios: axios, $emitter: { on(name, callback) { emissions.set(name, callback); } } } } },
        async fetch(url) {
            assert.equal(url, '/matomo/cart');
            state.requests++;
            return { ok: true, async json() { return state.cart; } };
        },
    });
    context.window = context;
    const run = name => vm.runInContext(fixtures[name].replace(/^\s*<script[^>]*>/, '').replace(/<\/script>\s*$/, ''), context);
    const commands = name => context._paq.filter(command => command[0] === name);
    const mutation = (method, data, path = '/api/checkout/cart') => {
        const response = { config: { url: path, method, data }, data: { data: state.cart } };
        for (const interceptor of interceptors) assert.equal(interceptor(response), response);
    };
    return {
        context, state, scripts, interceptors, emissions, run, commands, mutation,
        consent(value) { context.document.cookie = value ? 'cookie-consent=1' : ''; for (const callback of intervals.values()) callback(); },
        async flush() { const callbacks = [...timeouts.values()]; timeouts.clear(); for (const callback of callbacks) await callback(); },
    };
}

const denied = browser();
denied.run('consent');
denied.run('ecommerce');
check(denied.scripts.length, 0);
check(denied.commands('trackPageView').length, 0);
denied.mutation('post', '{}');
await denied.flush();
check(denied.commands('trackEvent').length, 0);
check(denied.state.requests, 0);
denied.consent(true);
check(denied.scripts.length, 1);
check(denied.scripts[0].referrerPolicy, 'no-referrer');
check(denied.commands('setConsentGiven').length, 1);
check(denied.commands('trackPageView').length, 1);
check(denied.commands('setEcommerceView')[0], ['setEcommerceView', 'RD847', 'Long Meg No. 3', null, 185]);
check(denied.commands('setCustomUrl')[0][1], 'https://store.example.test/claim/redacted?utm_source=letter');
check(denied.commands('setReferrerUrl')[0][1], 'https://store.example.test/customer/reset-password/redacted');
denied.run('ecommerce');
check(denied.interceptors.length, 1);
denied.mutation('post', JSON.stringify({ product_id: 1 }));
denied.emissions.get('update-mini-cart')(denied.state.cart);
await denied.flush();
check(denied.state.requests, 1);
check(denied.commands('trackEcommerceCartUpdate'), [['trackEcommerceCartUpdate', 185]]);
check(denied.commands('addEcommerceItem')[0], ['addEcommerceItem', 'RD847', 'Long Meg No. 3', null, 185, 1]);
denied.mutation('put', '{}');
await denied.flush();
check(denied.commands('trackEvent').at(-1), ['trackEvent', 'Ecommerce', 'Update Cart Quantity']);
check(denied.commands('trackEcommerceCartUpdate').length, 1);
denied.state.cart = { grand_total: 0, items: [] };
denied.mutation('post', JSON.stringify({ _method: 'DELETE' }));
await denied.flush();
check(denied.commands('trackEvent').at(-1), ['trackEvent', 'Ecommerce', 'Remove from Cart']);
check(denied.commands('trackEcommerceCartUpdate').at(-1), ['trackEcommerceCartUpdate', 0]);
denied.mutation('post', new URLSearchParams({ _method: 'DELETE' }), '/api/checkout/cart/selected');
await denied.flush();
check(denied.commands('trackEvent').at(-1), ['trackEvent', 'Ecommerce', 'Remove from Cart']);
const eventCount = denied.commands('trackEvent').length;
denied.mutation('post', '{}', '/api/unrelated');
check(denied.commands('trackEvent').length, eventCount);
denied.consent(false);
denied.mutation('post', '{}');
await denied.flush();
check(denied.commands('trackEvent').length, eventCount);
check(denied.commands('forgetConsentGiven').length, 1);
denied.consent(true);
check(denied.scripts.length, 1);
check(denied.commands('trackPageView').length, 1);

const order = browser();
order.run('consent');
order.run('order');
order.run('ecommerce');
check(order.commands('trackEcommerceOrder').length, 0);
check(order.interceptors.length, 0);
order.consent(true);
order.run('order');
check(order.commands('trackEcommerceOrder'), [['trackEcommerceOrder', 'TEST-123', 200, 185, 0, 15, 0]]);
check(order.commands('addEcommerceItem').length, 1);

const basic = browser();
basic.run('noConsent');
basic.run('noCart');
check(basic.scripts.length, 1);
check(basic.commands('trackPageView').length, 1);
check(basic.interceptors.length, 0);
check(basic.commands('requireConsent').length, 0);

console.log(`${assertions} Matomo JavaScript assertions passed; no external requests were made.`);
