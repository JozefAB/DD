import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { createServer } from 'node:http';

const fixtures = JSON.parse(execFileSync('php84', ['packages/DickDoodle/Matomo/tests/render-trackers.php'], { encoding: 'utf8' }));
const driver = process.env.WEBDRIVER_URL || 'http://127.0.0.1:9515';
let cart = { grand_total: 185, items: [{ sku: 'RD847', name: 'Long Meg No. 3', price: 185, quantity: 1 }] };
let session;
let cartRequests = 0;
const stub = `<script>
window.trackerLoads = [];
window.interceptors = [];
const append = document.head.appendChild.bind(document.head);
document.head.appendChild = element => {
    if (element.src && element.src.includes('matomo.example.test')) { trackerLoads.push(element.src); return element; }
    return append(element);
};
window.axios = { interceptors: { response: { use(callback) { interceptors.push(callback); } } } };
window.app = { config: { globalProperties: { $axios: window.axios, $emitter: { on() {} } } } };
</script>`;
const server = createServer((request, response) => {
    if (request.url === '/matomo/cart') {
        cartRequests++;
        response.writeHead(200, { 'Content-Type': 'application/json', 'Cache-Control': 'no-store' });
        response.end(JSON.stringify(cart));
        return;
    }
    response.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
    response.end(`<!DOCTYPE html><html><head><title>Matomo local test</title>${stub}${fixtures.consent}</head><body><h1>Local analytics fixture</h1>${request.url === '/order' ? fixtures.order : ''}${fixtures.ecommerce}</body></html>`);
});
async function command(path, method = 'GET', body) {
    const response = await fetch(driver + path, { method, headers: { 'Content-Type': 'application/json' }, body: body === undefined ? undefined : JSON.stringify(body) });
    const payload = await response.json();
    if (!response.ok || payload.value?.error) throw Error(JSON.stringify(payload));
    return payload.value;
}
const run = (path, method = 'GET', body) => command(`/session/${session.sessionId}${path}`, method, body);
const evaluate = script => run('/execute/sync', 'POST', { script, args: [] });
async function until(script) {
    for (let attempt = 0; attempt < 30; attempt++) {
        if (await evaluate(script)) return;
        await new Promise(resolve => setTimeout(resolve, 100));
    }
    throw Error(`Browser assertion timed out: ${script}`);
}
try {
    await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
    const base = `http://127.0.0.1:${server.address().port}`;
    session = await command('/session', 'POST', { capabilities: { alwaysMatch: { browserName: 'chrome', 'goog:chromeOptions': { binary: '/usr/bin/chromium', args: ['--headless=new', '--no-sandbox', '--disable-dev-shm-usage'] }, 'goog:loggingPrefs': { browser: 'ALL' } } } });
    await run('/url', 'POST', { url: base });
    assert.equal(await evaluate("return trackerLoads.length + _paq.filter(c=>c[0]==='trackPageView').length"), 0);
    await evaluate("document.cookie='cookie-consent=1;path=/'");
    await until("return trackerLoads.length === 1 && _paq.filter(c=>c[0]==='trackPageView').length === 1");
    await evaluate("interceptors[0]({config:{url:'/api/checkout/cart',method:'post',data:'{}'},data:{}})");
    await until("return _paq.some(c=>c[0]==='trackEcommerceCartUpdate'&&c[1]===185)");
    assert.deepEqual(await evaluate("return _paq.find(c=>c[0]==='addEcommerceItem')"), ['addEcommerceItem', 'RD847', 'Long Meg No. 3', null, 185, 1]);
    cart = { grand_total: 0, items: [] };
    await evaluate("interceptors[0]({config:{url:'/api/checkout/cart',method:'post',data:JSON.stringify({_method:'DELETE'})},data:{}})");
    await until("return _paq.some(c=>c[0]==='trackEcommerceCartUpdate'&&c[1]===0)");
    assert.equal(await evaluate("return _paq.filter(c=>c[0]==='trackEvent').at(-1)[2]"), 'Remove from Cart');
    const requestCount = cartRequests;
    await evaluate("document.cookie='cookie-consent=;max-age=0;path=/'");
    await until("return _paq.some(c=>c[0]==='forgetConsentGiven')");
    await evaluate("interceptors[0]({config:{url:'/api/checkout/cart',method:'post',data:'{}'},data:{}})");
    await new Promise(resolve => setTimeout(resolve, 300));
    assert.equal(cartRequests, requestCount);
    await run('/url', 'POST', { url: base + '/order' });
    assert.equal(await evaluate("return _paq.filter(c=>c[0]==='trackEcommerceOrder').length"), 0);
    await evaluate("document.cookie='cookie-consent=1;path=/'");
    await until("return _paq.filter(c=>c[0]==='trackEcommerceOrder').length === 1");
    assert.deepEqual(await evaluate("return _paq.find(c=>c[0]==='trackEcommerceOrder')"), ['trackEcommerceOrder', 'TEST-123', 200, 185, 0, 15, 0]);
    assert.equal((await run('/log', 'POST', { type: 'browser' })).filter(entry=>entry.level==='SEVERE').length, 0);
    console.log('Browser tracking smoke passed: consent, product, cart add/remove, consent withdrawal and order; no external analytics requests.');
} finally {
    try { if (session) await run('', 'DELETE'); }
    finally { await new Promise(resolve => server.close(resolve)); }
}
