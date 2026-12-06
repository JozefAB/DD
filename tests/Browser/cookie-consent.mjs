import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFile, mkdir, writeFile } from 'node:fs/promises';
import { createServer } from 'node:http';
import { basename } from 'node:path';

const cookie = execFileSync('php84', ['tests/Browser/render-cookie-consent.php'], { encoding: 'utf8' });
const trackers = JSON.parse(execFileSync('php84', ['packages/DickDoodle/Matomo/tests/render-trackers.php'], { encoding: 'utf8' }));
const build = 'public/themes/shop/dick-doodle/build/';
const manifest = JSON.parse(await readFile(build + 'manifest.json', 'utf8'));
const css = manifest['src/Resources/assets/css/app.css'].file;
const js = manifest['src/Resources/assets/js/app.js'].file;
const driver = process.env.WEBDRIVER_URL || 'http://127.0.0.1:9515';
const output = process.env.SCREENSHOT_DIR || '/tmp/dd-cookie-consent';
let session;

const server = createServer(async (request, response) => {
    if (request.url.startsWith('/assets/')) {
        const file = basename(request.url);
        response.writeHead(200, { 'Content-Type': file.endsWith('.css') ? 'text/css' : file.endsWith('.js') ? 'text/javascript' : 'application/octet-stream' });
        response.end(await readFile(build + 'assets/' + file));
        return;
    }

    response.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8', 'Content-Security-Policy': "default-src 'self' 'unsafe-inline' 'unsafe-eval' data:" });
    response.end(`<!doctype html><html lang="en"><head><meta name="viewport" content="width=device-width,initial-scale=1"><title>Cookie consent theme test</title>
        <link rel="stylesheet" href="/${css}"><script type="module" src="/${js}"></script>
        <script>window.trackerLoads=[];const append=document.head.appendChild.bind(document.head);document.head.appendChild=element=>{if(element.src?.includes('matomo.example.test')){trackerLoads.push(element.src);return element;}return append(element);};</script>
        ${trackers.consent}</head><body class="dd-storefront">${cookie.replace('<v-cookie>', '<v-cookie ref="cookie">')}<script>document.addEventListener('DOMContentLoaded',()=>{window.cookieApp=app.mount('#app');});</script></body></html>`);
});

async function command(path, method = 'GET', body) {
    const response = await fetch(driver + path, { method, headers: { 'Content-Type': 'application/json' }, body: body === undefined ? undefined : JSON.stringify(body) });
    const payload = await response.json();
    if (!response.ok || payload.value?.error) throw Error(JSON.stringify(payload));
    return payload.value;
}

const run = (path, method = 'GET', body) => command(`/session/${session.sessionId}${path}`, method, body);
const evaluate = (script, args = []) => run('/execute/sync', 'POST', { script, args });

async function until(script) {
    for (let attempt = 0; attempt < 40; attempt++) {
        if (await evaluate(script)) return;
        await new Promise(resolve => setTimeout(resolve, 100));
    }
    throw Error(`Browser assertion timed out: ${script}`);
}

try {
    await mkdir(output, { recursive: true });
    await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
    const base = `http://127.0.0.1:${server.address().port}`;
    session = await command('/session', 'POST', { capabilities: { alwaysMatch: { browserName: 'chrome', 'goog:chromeOptions': { binary: '/usr/bin/chromium', args: ['--headless=new', '--no-sandbox', '--disable-dev-shm-usage'] }, 'goog:loggingPrefs': { browser: 'ALL' } } } });
    await run('/url', 'POST', { url: base });
    await until("return !!document.querySelector('.js-cookie-consent')?.getClientRects().length");

    for (const width of [360, 390, 768, 1024, 1440]) {
        await run('/goog/cdp/execute', 'POST', { cmd: 'Emulation.setDeviceMetricsOverride', params: { width, height: 850, deviceScaleFactor: 1, mobile: false } });
        for (const position of ['center', 'top-center', 'bottom-center', 'top-left', 'top-right', 'bottom-left', 'bottom-right']) {
            await evaluate("cookieApp.$refs.cookie.position=arguments[0];", [position]);
            const state = await evaluate(`const el=document.querySelector('.js-cookie-consent'), rect=el.getBoundingClientRect(), style=getComputedStyle(el);
                return { fits: rect.left >= 0 && rect.right <= innerWidth && rect.top >= 0 && rect.bottom <= innerHeight,
                    fullWidth: rect.left === 0 && Math.abs(rect.right - document.documentElement.clientWidth) <= 1, height: rect.height,
                    overflow: document.documentElement.scrollWidth > innerWidth, border: style.borderTopStyle, background: style.backgroundColor,
                    title: getComputedStyle(el.querySelector('.cookieTitle')).backgroundColor,
                    buttons: [...el.querySelectorAll('button')].map(button=>({width:button.getBoundingClientRect().width,height:button.getBoundingClientRect().height,border:getComputedStyle(button).borderTopStyle})) };`);
            assert.equal(state.fits, true, `${width}/${position}: viewport fit`);
            assert.equal(state.fullWidth, true, `${width}/${position}: full viewport width`);
            if (width >= 1024) assert.ok(state.height < 150, `${width}/${position}: slim desktop banner`);
            assert.equal(state.overflow, false);
            assert.equal(state.border, 'ridge');
            assert.equal(state.background, 'rgb(255, 255, 157)');
            assert.equal(state.title, 'rgb(0, 0, 128)');
            assert.equal(state.buttons[0].width, state.buttons[1].width);
            assert.ok(state.buttons.every(button => button.height >= 44 && button.border === 'outset'));
            if (position === 'center') await writeFile(`${output}/cookie-${width}.png`, Buffer.from(await run('/screenshot'), 'base64'));
        }
    }

    await run('/goog/cdp/execute', 'POST', { cmd: 'Emulation.setDeviceMetricsOverride', params: { width: 360, height: 320, deviceScaleFactor: 1, mobile: false } });
    await evaluate("cookieApp.$refs.cookie.position='center';document.querySelector('.cookieDesc p').prepend('Long configurable cookie description. '.repeat(40));");
    assert.equal(await evaluate("const el=document.querySelector('.js-cookie-consent');return el.scrollHeight>el.clientHeight && el.getBoundingClientRect().top>=0 && el.getBoundingClientRect().bottom<=innerHeight && el.scrollWidth<=el.clientWidth"), true);
    await evaluate("document.querySelector('.cookieButton > a').focus()");
    assert.equal(await evaluate("const el=document.activeElement;return el.getBoundingClientRect().bottom<=innerHeight && getComputedStyle(el).outlineStyle==='solid'"), true);

    await run('/url', 'POST', { url: base });
    await until("return !!document.querySelector('.js-cookie-consent')?.getClientRects().length");
    assert.equal(await evaluate('return trackerLoads.length'), 0);
    await evaluate("document.querySelectorAll('.cookieButton button')[1].focus()");
    await run('/actions', 'POST', { actions: [{ type: 'key', id: 'keyboard', actions: [{ type: 'keyDown', value: '\uE007' }, { type: 'keyUp', value: '\uE007' }] }] });
    assert.equal(await evaluate("return document.cookie.includes('cookie-consent=1')"), false);
    assert.equal(await evaluate("return document.querySelector('.js-cookie-consent').getClientRects().length"), 0);
    assert.equal(await evaluate('return trackerLoads.length'), 0);
    await run('/url', 'POST', { url: base });
    await until("return !!document.querySelector('.js-cookie-consent')?.getClientRects().length");
    await evaluate("document.querySelector('.cookieButton button').focus()");
    await run('/actions', 'POST', { actions: [{ type: 'key', id: 'keyboard', actions: [{ type: 'keyDown', value: '\uE007' }, { type: 'keyUp', value: '\uE007' }] }] });
    await until("return trackerLoads.length===1 && document.cookie.includes('cookie-consent=1')");
    assert.equal(await evaluate("return document.querySelector('.js-cookie-consent').getClientRects().length"), 0);
    await run('/url', 'POST', { url: base });
    await until("return !!document.querySelector('#app[data-v-app]')");
    assert.equal(await evaluate("return document.querySelector('.js-cookie-consent').getClientRects().length"), 0);
    assert.equal((await run('/log', 'POST', { type: 'browser' })).filter(entry => entry.level === 'SEVERE').length, 0);
    console.log(`Cookie consent passed: 35 responsive/position checks, long-content scrolling, keyboard accept/reject, persisted acceptance and Matomo gating. Screenshots: ${output}`);
} finally {
    try { if (session) await run('', 'DELETE'); }
    finally { await new Promise(resolve => server.close(resolve)); }
}
