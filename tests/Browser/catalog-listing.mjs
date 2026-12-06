import assert from 'node:assert/strict';
import { mkdir, readFile, writeFile } from 'node:fs/promises';

const base = process.env.STOREFRONT_URL || 'http://127.0.0.1:8791';
const driver = process.env.WEBDRIVER_URL || 'http://127.0.0.1:9515';
const sku = process.env.PRODUCT_SKU || 'DD-TEST-1';
const slug = process.env.PRODUCT_SLUG || 'dd-test-1';
const name = process.env.PRODUCT_NAME || 'DD TEST 1';
const output = process.env.SCREENSHOT_DIR || '/tmp/dd-catalog-listing';
const cartView = await readFile('packages/DickDoodle/Theme/src/Resources/views/checkout/cart/mini-cart.blade.php', 'utf8');
const cartImageClass = cartView.match(/class="(dd-cart-thumbnail[^"]*)"/)[1];
const checkoutView = await readFile('packages/Webkul/Shop/src/Resources/views/checkout/onepage/summary.blade.php', 'utf8');
const checkoutImageClass = checkoutView.match(/<img\s+class="([^"]*)"/)[1];
const reviewsView = await readFile('packages/Webkul/Shop/src/Resources/views/customers/account/reviews/index.blade.php', 'utf8');
const reviewImageClass = reviewsView.match(/<x-shop::media.images.lazy\s+class="([^"]*)"/)[1];
if (!['localhost', '127.0.0.1', '[::1]'].includes(new URL(base).hostname)) throw Error('Catalogue checks are restricted to localhost.');
let session;

async function command(path, method = 'GET', body) {
    const response = await fetch(driver + path, { method, headers: { 'Content-Type': 'application/json' }, body: body === undefined ? undefined : JSON.stringify(body) });
    const payload = await response.json();
    if (!response.ok || payload.value?.error) throw Error(JSON.stringify(payload));
    return payload.value;
}

const run = (path, method = 'GET', body) => command(`/session/${session.sessionId}${path}`, method, body);
const evaluate = (script, args = []) => run('/execute/sync', 'POST', { script, args });

async function until(script, args = []) {
    for (let attempt = 0; attempt < 60; attempt++) {
        if (await evaluate(script, args)) return;
        await new Promise(resolve => setTimeout(resolve, 100));
    }
    throw Error(`Browser assertion timed out: ${script}`);
}

try {
    await mkdir(output, { recursive: true });
    session = await command('/session', 'POST', { capabilities: { alwaysMatch: { browserName: 'chrome', 'goog:chromeOptions': { binary: '/usr/bin/chromium', args: ['--headless=new', '--no-sandbox', '--disable-dev-shm-usage'] }, 'goog:loggingPrefs': { browser: 'ALL' } } } });
    await run('/goog/cdp/execute', 'POST', { cmd: 'Page.addScriptToEvaluateOnNewDocument', params: { source: "const append=Element.prototype.appendChild;Element.prototype.appendChild=function(el){if(el.tagName==='SCRIPT'&&el.src?.includes('matomo.js'))return el;return append.call(this,el);};" } });

    for (const width of [360, 390, 768, 1024, 1440]) {
        await run('/goog/cdp/execute', 'POST', { cmd: 'Emulation.setDeviceMetricsOverride', params: { width, height: 1000, deviceScaleFactor: 1, mobile: false } });
        for (const path of ['/', '/drawings', '/drawings?medium=Graphite', '/' + slug, '/search?query=' + encodeURIComponent(name), '/search?mode=list&query=' + encodeURIComponent(name)]) {
            await run('/url', 'POST', { url: base + path });
            await until("return !!document.querySelector('#app[data-v-app]') && document.querySelector('#main')?.innerText.includes(arguments[0])", [name]);
            await evaluate("document.querySelectorAll('.cookieButton button')[1]?.click()");
            if (path === '/' || path.startsWith('/drawings')) {
                await until("return !!document.querySelector('[data-product-sku=\"'+arguments[0]+'\"]')", [sku]);
                await evaluate("document.querySelector('[data-product-sku=\"'+arguments[0]+'\"]').scrollIntoView({block:'center',behavior:'instant'})", [sku]);
                await until("const img=document.querySelector('[data-product-sku=\"'+arguments[0]+'\"] img');return img.complete && img.naturalWidth>0", [sku]);
                assert.equal(await evaluate("return document.querySelector('[data-product-sku=\"'+arguments[0]+'\"] img').src.includes('placeholder')", [sku]), false);
                assert.equal(await evaluate("return document.querySelector('[data-product-sku=\"'+arguments[0]+'\"] a').getAttribute('href').endsWith('/'+arguments[1])", [sku, slug]), true);
                if (path === '/drawings') await writeFile(`${output}/drawings-${width}.png`, Buffer.from(await run('/screenshot'), 'base64'));
            }
            if (path.startsWith('/search')) {
                await until("return [...document.querySelectorAll('.dd-catalogue-card, .dd-catalogue-row')].some(el=>el.innerText.includes(arguments[0]))", [name]);
            }
            assert.equal(await evaluate('return document.documentElement.scrollWidth > innerWidth'), false, `${width}/${path}: horizontal overflow`);
            const imageShapes = await evaluate(`return [...document.querySelectorAll('.dd-product img, .dd-gallery-image, .dd-thumbnails img, .dd-catalogue-card img, .dd-catalogue-row img')].filter(img=>img.getClientRects().length).map(img=>{const rect=img.getBoundingClientRect();return {width:rect.width,height:rect.height,src:img.currentSrc||img.src};})`);
            assert.ok(imageShapes.length > 0, `${width}/${path}: product images present`);
            assert.ok(imageShapes.every(shape => Math.abs(shape.width - shape.height) < 1), `${width}/${path}: square product images: ${JSON.stringify(imageShapes)}`);
            const errors = (await run('/log', 'POST', { type: 'browser' })).filter(entry => entry.level === 'SEVERE');
            assert.deepEqual(errors, [], `${width}/${path}: browser errors`);
        }
        const thumbnailShapes = await evaluate(`const source=document.querySelector('.dd-catalogue-row img').src;
            const fixture=document.createElement('section');fixture.id='square-image-fixtures';
            fixture.innerHTML='<div class="dd-owned-artwork"><img></div><div class="dd-gallery"><div class="dd-thumbnails"><button><img></button></div></div><div class="dd-window-content"><img></div><div class="dd-page-checkout-onepage-index"><img width="110" height="110"></div><div class="dd-account-page"><img></div>';
            const images=[...fixture.querySelectorAll('img')];images[2].className=arguments[0];images[3].className=arguments[1];images[4].className=arguments[2];
            images.forEach(img=>{img.src=source;img.alt='Product image layout test';});document.querySelector('#app').append(fixture);
            return images.map(img=>{const rect=img.getBoundingClientRect();return {width:rect.width,height:rect.height};});`, [cartImageClass, checkoutImageClass, reviewImageClass]);
        assert.ok(thumbnailShapes.every(shape => shape.width > 0 && Math.abs(shape.width - shape.height) < 1), `${width}px: owner/gallery/cart/checkout image fixtures: ${JSON.stringify(thumbnailShapes)}`);
        console.log(`Catalogue ${width}px passed: six storefront pages plus square owner/gallery/cart/checkout image fixtures.`);
    }
} finally {
    if (session) await run('', 'DELETE');
}
