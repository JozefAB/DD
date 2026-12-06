import { mkdir, writeFile } from 'node:fs/promises';
import { execFile } from 'node:child_process';
import { promisify } from 'node:util';

const exec = promisify(execFile);
const driver = process.env.WEBDRIVER_URL ?? 'http://127.0.0.1:9515';
const base = process.env.STOREFRONT_URL ?? 'http://127.0.0.1:8791';
const output = process.env.SCREENSHOT_DIR ?? 'docs/screenshots/theme-overhaul';
if (!['localhost', '127.0.0.1', '[::1]'].includes(new URL(base).hostname)) throw Error('Theme coverage is restricted to a local storefront.');
const reports = [];
let session;
let fixture;
let cartAdded = false;

async function command(path, method = 'GET', body) {
    const response = await fetch(driver + path, { method, headers: { 'Content-Type': 'application/json' }, body: body === undefined ? undefined : JSON.stringify(body) });
    const payload = await response.json();
    if (!response.ok || payload.value?.error) throw Error(JSON.stringify(payload));
    return payload.value;
}
const run = (path, method = 'GET', body) => command(`/session/${session.sessionId}${path}`, method, body);
const evaluate = (script, args = []) => run('/execute/sync', 'POST', { script, args });
const pause = ms => new Promise(resolve => setTimeout(resolve, ms));
async function visit(path) {
    await run('/url', 'POST', { url: base + path });
    for (let attempt = 0; attempt < 30; attempt++) {
        if (await evaluate("return !!document.querySelector('#app[data-v-app]')")) break;
        await pause(200);
    }
    await pause(500);
}
async function capture(name, expected = '') {
    for (let attempt = 0; attempt < 60; attempt++) {
        const ready = await evaluate("return `${document.title} ${document.body.innerText}`.includes(arguments[0]) && ![...document.querySelectorAll('#main .shimmer')].some(e => e.getClientRects().length)", [expected]);
        if (ready) break;
        await pause(250);
    }
    const state = await evaluate(`return {
        title: document.title, path: location.pathname, text: document.body.innerText,
        mounted: !!document.querySelector('#app[data-v-app]'),
        header: document.querySelectorAll('.dd-masthead').length,
        footer: document.querySelectorAll('.dd-footer').length,
        overflow: document.documentElement.scrollWidth - document.documentElement.clientWidth,
        forbidden: [...document.querySelectorAll('a[href*="wishlist"],a[href*="compare"],.icon-compare,.icon-heart,.dd-navigation .icon-camera')].filter(e=>e.getClientRects().length).length,
        brokenImages: [...document.images].filter(e=>e.getClientRects().length && e.complete && !e.naturalWidth).map(e=>e.src),
        products: document.querySelectorAll('.dd-catalogue-card').length,
    };`);
    if (!state.mounted || state.header !== 1 || state.footer !== 1 || state.overflow > 1 || state.forbidden || state.brokenImages.length || !`${state.title} ${state.text}`.includes(expected) || /500 Internal/.test(state.title)) throw Error(`${name}: ${JSON.stringify(state)}`);
    const logs = await run('/log', 'POST', { type: 'browser' });
    if (name.startsWith('search-empty-') && state.products !== 0) throw Error('Empty search returned products');
    if (/^search-\d/.test(name) && state.products !== 1) throw Error('Text search did not restrict the catalogue');
    const errors = logs.filter(log => log.level === 'SEVERE' && !/status of (404|422)/.test(log.message));
    if (errors.length) throw Error(`${name}: ${JSON.stringify(errors)}`);
    await writeFile(`${output}/${name}.png`, Buffer.from(await run('/screenshot'), 'base64'));
    delete state.text;
    reports.push({ name, ...state });
    console.log(`${name}: passed`);
}
async function clearBag() {
    await run('/execute/async', 'POST', { script: `const done=arguments[arguments.length-1]; window.axios.get('/api/checkout/cart').then(async response=>{for(const item of response.data.data?.items ?? []) await window.axios.post('/api/checkout/cart',{_method:'DELETE',cart_item_id:item.id});done(true)}).catch(e=>done({error:e.message}));`, args: [] });
}

try {
    await mkdir(output, { recursive: true });
    session = await command('/session', 'POST', { capabilities: { alwaysMatch: { browserName: 'chrome', pageLoadStrategy: 'eager', 'goog:chromeOptions': { binary: '/usr/bin/chromium', args: ['--headless=new', '--no-sandbox', '--disable-dev-shm-usage'] }, 'goog:loggingPrefs': { browser: 'ALL' } } } });
    await run('/timeouts', 'POST', { pageLoad: 60000, script: 15000 });
    for (const width of process.env.INTERACTIONS_ONLY ? [] : [1440, 390, 360, 768, 1024]) {
        await run('/window/rect', 'POST', { width, height: 1100 });
        for (const [path, name, expected] of [
            ['/', 'home', 'Richard'], ['/long-meg-no-3', 'product', 'Long Meg'], ['/drawings', 'drawings', 'Two Forms'],
            ['/search?query=Long', 'search', 'Long'], ['/search?query=zzz-no-artwork-zzz', 'search-empty', 'results'],
            ['/archive', 'archive', 'ARCHIVE'], ['/timeline', 'timeline', 'TRADITION'], ['/journal', 'journal', 'DRAWING TABLE'],
            ['/page/contact', 'contact', 'Contact'], ['/customer/login', 'login', 'Email'], ['/customer/register', 'register', 'Email'],
            ['/customer/forgot-password', 'forgot-password', 'Email'], ['/checkout/cart', 'cart-empty', 'Cart'],
            ['/claim-link/resend', 'claim-resend', 'order'], ['/theme-audit-not-found', 'not-found', '404'],
        ]) {
            await visit(path);
            await capture(`${name}-${width}`, expected);
        }
        if (width < 768) {
            await evaluate("document.querySelector('.dd-site-menu summary').click()");
            if (!await evaluate("return document.querySelector('.dd-site-menu').open")) throw Error('Mobile menu failed to open');
            await capture(`menu-${width}`);
        }
    }
    await run('/window/rect', 'POST', { width: 1440, height: 1100 });
    await visit('/search?query=Long&mode=list');
    await capture('catalogue-list', 'Long Meg');
    if (!await evaluate("return document.querySelectorAll('.dd-catalogue-row').length === 1")) throw Error('Catalogue list view failed');
    await run('/window/rect', 'POST', { width: 390, height: 1100 });
    await visit('/search?query=Long');
    for (const [icon, name] of [['icon-filter-1', 'filter-window-mobile'], ['icon-sort-1', 'sort-window-mobile']]) {
        await evaluate("document.querySelector('.dd-filter-bar .' + arguments[0]).closest('button').click()", [icon]);
        await pause(300);
        await capture(name);
        await run('/actions', 'POST', { actions: [{ type: 'key', id: 'keyboard', actions: [{ type: 'keyDown', value: '\uE00C' }, { type: 'keyUp', value: '\uE00C' }] }] });
        if (!await evaluate("return document.activeElement.querySelector('.' + arguments[0]) !== null", [icon])) throw Error('Filter window did not restore focus');
    }
    await run('/window/rect', 'POST', { width: 1440, height: 1100 });
    await visit('/customer/login');
    await evaluate("document.querySelector('form[action*=\"customer/login\"] button[type=submit]').click()");
    await pause(300);
    await capture('login-validation', 'required');
    await visit('/long-meg-no-3');
    const clicked = await evaluate(`const button=[...document.querySelectorAll('button')].find(e=>e.textContent.replace(/\\s/g,'').includes('AddToCart')&&!e.disabled);if(button){button.click();return true}return false;`);
    if (!clicked) throw Error('No enabled product purchase button');
    cartAdded = true;
    await pause(1000);
    await evaluate("document.querySelector('.dd-bag-toggle').click()");
    await pause(500);
    await capture('bag-drawer-desktop', 'Long Meg');
    await run('/actions', 'POST', { actions: [{ type: 'key', id: 'keyboard', actions: [{ type: 'keyDown', value: '\uE00C' }, { type: 'keyUp', value: '\uE00C' }] }] });
    if (!await evaluate("return document.activeElement.classList.contains('dd-bag-toggle')")) throw Error('Drawer focus was not restored');
    await run('/window/rect', 'POST', { width: 360, height: 1100 });
    await evaluate("document.querySelector('.dd-bag-toggle').click()");
    await capture('bag-drawer-mobile', 'Long Meg');
    await run('/actions', 'POST', { actions: [{ type: 'key', id: 'keyboard', actions: [{ type: 'keyDown', value: '\uE00C' }, { type: 'keyUp', value: '\uE00C' }] }] });
    for (const width of [1440, 390, 360, 768, 1024]) {
        await run('/window/rect', 'POST', { width, height: 1100 });
        await visit('/checkout/cart');
        await capture(`cart-full-${width}`, 'Long Meg');
        await visit('/checkout/onepage');
        await capture(`checkout-${width}`, 'Billing Address');
    }
    await clearBag();
    cartAdded = false;
    fixture = JSON.parse((await exec('php84', ['tests/Browser/theme-fixture.php'])).stdout);
    await visit('/customer/login');
    await evaluate(`const form=document.querySelector('form[action*="customer/login"]');form.querySelector('[name=email]').value=arguments[0];form.querySelector('[name=password]').value=arguments[1];form.submit();`, [fixture.email, fixture.password]);
    await pause(1200);
    for (const width of [1440, 390, 360, 768, 1024]) {
        await run('/window/rect', 'POST', { width, height: 1100 });
        for (const [path, name, expected] of [
            ['/customer/account', 'account', 'My account'],
            ['/customer/account/profile', 'profile', 'Alex'], ['/customer/account/profile/edit', 'profile-edit', 'Email'],
            ['/customer/account/addresses', 'addresses', 'Address'], ['/customer/account/addresses/create', 'address-create', 'Address'],
            ['/customer/account/orders', 'orders-empty', 'Orders'], ['/customer/account/reviews', 'reviews-empty', 'Reviews'],
            ['/customer/account/artworks', 'owned-artworks', 'Study from the drawing table'],
            [`/customer/account/artworks/${fixture.entitlement}`, 'owned-artwork', 'Study from the drawing table'],
        ]) { await visit(path); await capture(`${name}-${width}`, expected); }
    }
    await run('/goog/cdp/execute', 'POST', { cmd: 'Emulation.setEmulatedMedia', params: { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] } });
    await visit('/');
    if (await evaluate("return getComputedStyle(document.querySelector('.dd-welcome span')).animationName") !== 'none') throw Error('Reduced motion failed');
    await evaluate("document.querySelector('.dd-skip').focus()");
    if (!await evaluate("return getComputedStyle(document.activeElement).outlineStyle !== 'none'")) throw Error('Keyboard focus is not visible');
    await writeFile(`${output}/coverage.json`, JSON.stringify(reports, null, 2));
    console.log(`${reports.length} visual states passed; reduced motion and keyboard checks passed.`);
} finally {
    try {
        if (cartAdded && session) await clearBag();
    } finally {
        try {
            if (session) await run('', 'DELETE');
        } finally {
            if (fixture) await exec('php84', ['tests/Browser/theme-fixture.php', 'cleanup', JSON.stringify(fixture)]);
        }
    }
}
