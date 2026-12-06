# Verification record

## Storefront theme overhaul — 5 September 2026

The homepage design is now the shared storefront shell rather than a homepage-only template. Implementation stays in `DickDoodle/Theme`, with small Studio view/localization changes; no Webkul package, payment configuration, customer record or original artwork ownership was changed as part of the design work.

### Assessment and implementation

| Area | Mismatch addressed | Implemented treatment |
|---|---|---|
| Shared shell | Interior pages inherited the default shop branding and wide layout | Narrow centred page, tiled blue background, Richard's masthead, yellow announcement, navy headings, policy links and homemade footer on all storefront layouts |
| Navigation | Modern off-canvas menu, image search and unnecessary shopping icons | Inline native “Site Menu” disclosure on mobile; bevelled text links, text search, account link and live shopping bag; wishlist/compare entrypoints removed without deleting their backend or saved data |
| Listings and search | Floating modern cards, hover-only controls, inconsistent filters | Framed catalogue cards, red prices, permanently visible purchase buttons, grid/list controls and keyboard-operable filter/sort windows |
| Product detail | Generic retail gallery, broad spacing and unrelated actions | Framed artwork photograph, compact artwork record, archive number/medium/dimensions, authenticity notice and clear purchase control; original works retain quantity one |
| Bag and checkout | Generic drawers, standalone branding and inconsistent forms | Grey/navy window-style bag, branded cart, quieter compact checkout masthead, inset form fields and numbered address/delivery/payment sections |
| Authentication and account | Separate logos, giant profile navigation and unstyled account content | Shared site shell, bordered forms, compact account navigation and consistent profile, address, order, review and owner-artwork presentation |
| Editorial and CMS | Content templates did not share a complete site shell | Archive, timeline, journal, policy/contact, newsletter and ownership-related pages inherit the same header/footer and content-panel rules |
| Dialogs and states | Rounded overlays, stock illustrations and unrelated error screens | Ridge-bordered dialogs and notices, native close controls, branded 404/success layouts and quieter empty states |
| Responsive/accessibility | Narrow-screen overflow, hidden filter initialization and incomplete keyboard interactions | Layout corrections at 360/390/768/1024/1440 px, skip link, visible focus, native controls, Escape/focus restoration, focus containment and reduced-motion support |

Theme overrides preserve Bagisto's existing cart, checkout, product-option and account behaviour. Larger Blade overrides are limited to templates whose structure or controls had to change; shared styles cover inherited pages. No image search service, generated imagery or new dependency was introduced.

### Local verification

- Native PHP 8.4.24 and the existing MariaDB development database; no Docker required for this run.
- Studio Pest suite: **32 passed, 142 assertions**, including 13 new theme coverage tests.
- Bagisto cart and mini-cart Pest suites: **47 passed, 530 assertions**.
- Laravel Pint, Node syntax check and Vite production build passed; Vite transformed 149 modules.
- Bagisto translation checker: **315 locale/package checks passed**. The three new Studio theme strings were also checked separately across all **22 locales**, because the upstream checker does not discover this custom package.
- Browser coverage: **138 visual/interaction states passed**, including public pages, populated cart/checkout and account pages across all five target widths. Results and screenshots are in `docs/screenshots/theme-overhaul/coverage.json` and adjacent PNG files. The browser run checks a mounted Vue app, a single branded header/footer, no horizontal overflow, no visible wishlist/compare/header-image-search entrypoints, loaded images and browser errors. It also checks search results, real add-to-cart/removal, drawer focus restoration, reduced motion and visible keyboard focus.
- After the final image-fallback and filter-spacing refinements, **six additional rebuilt-asset checks passed** for product, search grid and search list at 1440 and 360 px, including loaded image fallback and 30 px filter-input clearance. Evidence is in `docs/screenshots/theme-overhaul/final-assets.json` and the `final-*.png` screenshots. An earlier browser rerun encountered a temporary local storage/server timeout; the complete rerun above passed after the server recovered without a restart.

The browser fixture creates its own temporary local customer, synthetic artwork and entitlement, and removes them after the run. It does not transfer an existing artwork or place an order. Screenshot customer information is synthetic. Adding/removing an original exercises the normal reservation flow and releases the test cart's hold afterwards.

The upstream Playwright suite was **not run**: its dependencies are not installed in this workspace, and its stock-shop assumptions include the deliberately removed wishlist/compare UI. The repository's ChromeDriver-based browser approach was extended instead. This is not a claim that the upstream Playwright gate passed. Hosted Stripe/PayPal success/failure journeys, populated historic orders and every configurable merchandise variant still require their own integration fixtures/credentials; no live payment method was enabled. The full upstream PHP suite and a formal accessibility audit were not run.

### Repeating the checks

With the native storefront already running at `http://127.0.0.1:8791`, build from `packages/DickDoodle/Theme`:

```bash
node node_modules/vite/bin/vite.js build
```

Then, from the repository root:

```bash
php84 artisan view:clear
php84 artisan responsecache:clear
php84 artisan test --compact packages/DickDoodle/Studio/tests
php84 artisan test --compact packages/Webkul/Shop/tests/Feature/Checkout/CartTest.php packages/Webkul/Shop/tests/Feature/API/MiniCartTest.php
php84 artisan bagisto:translations:check
php84 vendor/bin/pint --test packages/DickDoodle/Theme packages/DickDoodle/Studio tests/Browser/theme-fixture.php
```

Start a matching local ChromeDriver if one is not already running, then run the browser check in another terminal:

```bash
chromedriver --port=9515 --allowed-ips=127.0.0.1
node tests/Browser/theme-coverage.mjs
```

The runner defaults to port 8791; `STOREFRONT_URL`, `WEBDRIVER_URL` and `SCREENSHOT_DIR` can override the defaults. The storefront URL must be local. `INTERACTIONS_ONLY=1` skips the public-page matrix for a quicker interaction-only rerun. Do not rebuild assets while tests or browser captures are running: Vite replaces hashed files, and full-page response caching can otherwise serve references to the previous bundle.

## Initial foundation verification — 2 September 2026

Verification was completed locally on 2 September 2026 using the locked Docker and Node runtimes.

| Gate | Result |
|---|---|
| Clean database migration | 197 migrations, including Studio migration |
| Idempotent project seed | 4 artworks, 4 images, 6 policy pages, 5 timeline rows, 1 journal row after repeat run |
| Studio package tests | 19 passed, 66 assertions |
| Relevant Bagisto Stripe/cart tests | 69 passed, 576 assertions on isolated Bagisto-baseline DB |
| Laravel Pint | 101 files passed |
| Translation checker | 315 locale/package checks passed |
| Composer validation | Valid under strict validation |
| Composer production audit | No known security advisories |
| npm production audit | 0 vulnerabilities |
| Vite production build | Passed; 149 modules transformed |
| Browser smoke | Real add-to-cart, cart, checkout and authenticated owner view passed |
| Responsive browser checks | 360, 390, 768, 1024 and 1440 px; no horizontal overflow |
| Accessibility smoke | Keyboard focus advances with a visible indicator; reduced-motion stops the announcement |

The upstream tests are intentionally run against a Bagisto-baseline database because their transaction fixtures create Stripe configuration rows and assume no project seed rows already exist. Studio tests run against the normal project state.

## Screenshot evidence

Desktop and mobile PNGs are stored in `docs/screenshots`:

- `home-desktop.png`, `home-mobile.png`
- `product-desktop.png`, `product-mobile.png`
- `cart-desktop.png`, `cart-mobile.png`
- `checkout-desktop.png`, `checkout-mobile.png`
- `archive-desktop.png`, `archive-mobile.png`
- `owner-artwork-desktop.png`, `owner-artwork-mobile.png`

The owner screenshots use a temporary local customer and entitlement that were removed after capture. Screenshot files contain no live credentials or real purchaser data.

## Remaining owner-controlled launch work

- Approve legal/service copy and monitored contact details.
- Provide production mail, Stripe and PayPal credentials and register HTTPS webhooks.
- Confirm international shipping zones/rates, customs wording and tax configuration.
- Upload genuine private high-resolution production artwork assets.
- Choose staff accounts/roles and rotate all local installer credentials.
- Configure production DNS, TLS, backups, monitoring, queue supervision and cron.

No deployment, DNS change, live payment activation or modification of the read-only source mock-up directory was performed.
