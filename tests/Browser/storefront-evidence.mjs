import { mkdir, writeFile } from 'node:fs/promises';

const webdriver = process.env.WEBDRIVER_URL ?? 'http://127.0.0.1:9515';
const storefront = process.env.STOREFRONT_URL ?? 'http://127.0.0.1:8791';
const output = process.env.SCREENSHOT_DIR ?? 'docs/screenshots';

async function command(path, method = 'GET', body) {
    const response = await fetch(`${webdriver}${path}`, {
        method,
        headers: { 'content-type': 'application/json' },
        body: body === undefined ? undefined : JSON.stringify(body),
    });
    const payload = await response.json();

    if (!response.ok || payload.value?.error) {
        throw new Error(`${method} ${path}: ${JSON.stringify(payload.value)}`);
    }

    return payload.value;
}

const session = await command('/session', 'POST', {
    capabilities: {
        alwaysMatch: {
            browserName: 'chrome',
            'goog:chromeOptions': {
                binary: '/usr/bin/chromium',
                args: ['--headless=new', '--no-sandbox', '--disable-gpu', '--hide-scrollbars'],
            },
        },
    },
});
const sessionId = session.sessionId;
const run = (path, method = 'GET', body) => command(`/session/${sessionId}${path}`, method, body);
const pause = (milliseconds) => new Promise((resolve) => setTimeout(resolve, milliseconds));

async function evaluate(script, args = []) {
    return run('/execute/sync', 'POST', { script, args });
}

async function visit(path) {
    await run('/url', 'POST', { url: `${storefront}${path}` });
    await pause(900);
}

async function capture(name, expectedText) {
    const page = await evaluate(`
        return {
            title: document.title,
            url: location.href,
            text: document.body.innerText,
            overflow: document.documentElement.scrollWidth - document.documentElement.clientWidth,
        };
    `);

    if (!`${page.title}\n${page.text}`.includes(expectedText)) {
        throw new Error(`${name} did not contain expected text: ${expectedText}`);
    }

    if (page.overflow > 1) {
        const offenders = await evaluate(`
            return [...document.querySelectorAll('*')].map((element) => {
                const rect = element.getBoundingClientRect();
                return { tag: element.tagName, className: String(element.className), parentClass: String(element.parentElement?.className), src: element.getAttribute('src'), left: rect.left, right: rect.right, width: rect.width };
            }).filter((rect) => rect.left < -1 || rect.right > document.documentElement.clientWidth + 1).slice(0, 8);
        `);
        throw new Error(`${name} has ${page.overflow}px horizontal overflow: ${JSON.stringify(offenders)}`);
    }

    await writeFile(`${output}/${name}.png`, Buffer.from(await run('/screenshot'), 'base64'));
    process.stdout.write(`${name}: ${page.title} | overflow=${page.overflow}px | ${page.url}\n`);
}

try {
    await mkdir(output, { recursive: true });
    await run('/window/rect', 'POST', { width: 1440, height: 1100 });

    await visit('/');
    await capture('home-desktop', 'Richard Doodle');

    await run('/actions', 'POST', {
        actions: [{
            type: 'key',
            id: 'keyboard',
            actions: Array.from({ length: 8 }, () => ({ type: 'keyDown', value: '\uE004' }))
                .flatMap((action) => [action, { type: 'keyUp', value: '\uE004' }]),
        }],
    });
    const focus = await evaluate(`
        const style = getComputedStyle(document.activeElement);
        return {
            tag: document.activeElement?.tagName,
            text: document.activeElement?.innerText?.trim(),
            indicator: style.outlineStyle !== 'none' || style.boxShadow !== 'none',
        };
    `);
    if (!focus.tag || focus.tag === 'BODY') throw new Error('Keyboard navigation did not move focus');
    if (!focus.indicator) throw new Error('Keyboard focus has no visible indicator');
    process.stdout.write(`keyboard-focus: ${focus.tag} ${focus.text ?? ''}\n`);

    await visit('/long-meg-no-3');
    await capture('product-desktop', 'Long Meg No. 3');
    const addResult = await evaluate(`
        const buttons = [...document.querySelectorAll('button')];
        const button = buttons.find((candidate) =>
            candidate.textContent.replace(/\\s/g, '').includes('AddToCart') && !candidate.disabled
        );
        if (!button) return { clicked: false, buttons: buttons.map((candidate) => ({
            text: candidate.textContent.trim(),
            title: candidate.title,
            disabled: candidate.disabled,
        })) };
        button.click();
        return { clicked: true };
    `);
    if (!addResult.clicked) throw new Error(`Could not find an enabled Add To Cart button: ${JSON.stringify(addResult.buttons)}`);
    await pause(1800);

    await visit('/checkout/cart');
    await capture('cart-desktop', 'Long Meg No. 3');
    await visit('/checkout/onepage');
    await capture('checkout-desktop', 'Checkout');
    await visit('/archive');
    await capture('archive-desktop', 'SOLD-WORK ARCHIVE');

    await run('/window/rect', 'POST', { width: 390, height: 844 });
    const mobilePages = [
        ['/', 'home-mobile', 'Richard Doodle'],
        ['/long-meg-no-3', 'product-mobile', 'Long Meg No. 3'],
        ['/checkout/cart', 'cart-mobile', 'Long Meg No. 3'],
        ['/checkout/onepage', 'checkout-mobile', 'Checkout'],
        ['/archive', 'archive-mobile', 'SOLD-WORK ARCHIVE'],
    ];

    for (const [path, name, text] of mobilePages) {
        await visit(path);
        await capture(name, text);
    }

    for (const width of [360, 768, 1024]) {
        await run('/window/rect', 'POST', { width, height: 900 });
        for (const [path] of mobilePages) {
            await visit(path);
            const overflow = await evaluate('return document.documentElement.scrollWidth - document.documentElement.clientWidth;');
            if (overflow > 1) {
                const offenders = await evaluate(`
                    return [...document.querySelectorAll('*')].map((element) => {
                        const rect = element.getBoundingClientRect();
                        return { tag: element.tagName, className: String(element.className), parentClass: String(element.parentElement?.className), src: element.getAttribute('src'), left: rect.left, right: rect.right, width: rect.width };
                    }).filter((rect) => rect.left < -1 || rect.right > document.documentElement.clientWidth + 1).slice(0, 8);
                `);
                throw new Error(`${path} has ${overflow}px overflow at ${width}px: ${JSON.stringify(offenders)}`);
            }
        }
        process.stdout.write(`responsive-${width}: five public routes | overflow=0px\n`);
    }

    await run('/goog/cdp/execute', 'POST', {
        cmd: 'Emulation.setEmulatedMedia',
        params: { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] },
    });
    await visit('/');
    const animation = await evaluate("return getComputedStyle(document.querySelector('.dd-welcome span')).animationName;");
    if (animation !== 'none') throw new Error(`Reduced-motion announcement still animates: ${animation}`);
    process.stdout.write('reduced-motion: announcement animation disabled\n');

    await run('/window/rect', 'POST', { width: 1440, height: 1100 });
    await visit('/customer/login');
    const submitted = await evaluate(`
        const form = document.querySelector('form[action*="customer/login"]');
        if (!form) return false;
        form.querySelector('[name="email"]').value = 'browser-evidence@example.test';
        form.querySelector('[name="password"]').value = 'Evidence-Only-42!';
        form.submit();
        return true;
    `);
    if (!submitted) throw new Error('Customer login form was not found');
    await pause(1400);
    await visit('/customer/account/artworks');
    await capture('owner-artwork-desktop', 'Long Meg No. 3');

    await run('/window/rect', 'POST', { width: 390, height: 844 });
    await visit('/customer/account/artworks');
    await capture('owner-artwork-mobile', 'Long Meg No. 3');
} finally {
    await command(`/session/${sessionId}`, 'DELETE').catch(() => {});
}
