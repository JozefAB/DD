# Setup and operations

## Locked runtimes

| Component | Version |
|---|---:|
| Bagisto | 2.4.10 |
| Laravel | 12.62.0 |
| PHP | 8.4.12 |
| Composer | 2.8.11 |
| Node | 22.22.2 |
| npm | 10.9.7 |
| Vite | 6.4.3 |
| MySQL | 8.4 |
| Redis | 7.4 |
| Mailpit | 1.27 |

Host PHP is not used because Bagisto 2.4 requires PHP below 8.5. The supplied application image pins PHP 8.4.12.

## First installation

1. Copy `.env.example` to `.env`. Set `APP_URL`, database, Redis, mail and a new application key. For production, `APP_URL` must be the canonical HTTPS `dick-doodle.com` URL.
2. Start infrastructure and install locked PHP dependencies:

   ```bash
   docker compose build app
   docker compose up -d mysql redis mailpit
   docker compose run --rm app composer install --no-dev --classmap-authoritative
   docker compose run --rm app php artisan key:generate
   ```

3. Run Bagisto's interactive installer. Supply the real administrator email and a strong unique password when prompted; do not add credentials to source control.

   ```bash
   docker compose run --rm app php artisan bagisto:install
   docker compose run --rm app php artisan db:seed --class=Database\\Seeders\\DickDoodleStudioSeeder --force
   ```

   The project seeder is idempotent. It activates the `dick-doodle` theme, GBP, demo catalogue/editorial content, tracked delivery and required product indexes. Stripe and PayPal stay disabled.

4. Build the custom theme with the exact Node image:

   ```bash
   docker run --rm -v "$PWD:/app" -w /app/packages/DickDoodle/Theme node:22.22.2-bookworm npm ci --no-bin-links
   docker run --rm -v "$PWD:/app" -w /app/packages/DickDoodle/Theme node:22.22.2-bookworm npm run build
   ```

5. Start the application:

   ```bash
   docker compose up -d
   ```

The development storefront is exposed on `http://127.0.0.1:8791`; Mailpit is on `http://127.0.0.1:8026`. Rotate any installer/demo administrator password before shared use.

## Admin and content

Sign in at `/admin/login` with the account created interactively. Studio operations and Editorial appear in the admin menu and are protected by Bagisto ACL entries. Assign only the required Studio permissions to operational roles.

Before launch, replace and approve the editable Privacy, Cookies, Delivery, Returns, Authenticity and Contact CMS copy. Also confirm the site-update timestamp, international rates, public contact details, tax rules and mail sender identity.

## Queue, scheduler and storage

Run a durable queue worker and Laravel's scheduler under the process manager used by the host:

```bash
php artisan queue:work --tries=3 --timeout=120
php artisan schedule:work
```

For cron-based production scheduling, execute `php artisan schedule:run` every minute. The scheduler releases expired 20-minute artwork reservations. Redis is configured for cache, sessions and queues.

Ensure the web/PHP user can write `storage`, `bootstrap/cache` and the configured public disk. Certificates and print-production originals are stored on the `private` disk under `storage/app/private`; never expose that path through the web server. This workspace's filesystem does not support symlinks, so its public disk writes directly to `public/storage`. A conventional production filesystem may instead use Laravel's standard `storage/app/public` plus `php artisan storage:link` after adjusting `config/filesystems.php`.

## Payments

Set credentials only in the deployment environment:

```dotenv
STRIPE_TEST_SECRET_KEY=
STRIPE_TEST_PUBLISHABLE_KEY=
STRIPE_LIVE_SECRET_KEY=
STRIPE_LIVE_PUBLISHABLE_KEY=
STRIPE_WEBHOOK_SECRET=
PAYPAL_CLIENT_ID=
PAYPAL_CLIENT_SECRET=
PAYPAL_WEBHOOK_ID=
PAYPAL_SANDBOX=true
```

Register these HTTPS webhook endpoints with the corresponding provider:

- Stripe: `POST /studio/webhooks/stripe`
- PayPal: `POST /studio/webhooks/paypal`

Stripe verification uses the official Stripe signing library. PayPal verification calls PayPal's official `verify-webhook-signature` API. Events are recorded by provider event ID for replay protection; success transitions are idempotent and failure events release/re-list only through the guarded artwork lifecycle. Use provider test tools to exercise success, asynchronous success, cancellation/failure and duplicate delivery before enabling a method in Admin → Configure → Sales → Payment Methods.

Do not enable live mode until the owner supplies credentials, the canonical HTTPS URL is active, webhook delivery succeeds, and test orders have been reconciled. No card data is collected or stored by this application.

## Matomo analytics

The project-owned `packages/DickDoodle/Matomo` package is registered through Composer's local PSR-4 map, Laravel's provider list and Concord. It requires no additional Composer/npm dependency or database migration and does not install a Matomo server.

In **Admin → Configure → Matomo Analytics → Settings → Tracking**, select the appropriate channel and set:

- **Matomo Base URL**: the installation root, for example `https://analytics.example.com/matomo`, without `/matomo.php`, credentials or query parameters.
- **Matomo Site ID**: the positive numeric site ID from that Matomo installation.
- **Enable Matomo Tracking**: off by default; incomplete/invalid settings also disable every tracking hook.
- **Enable Cart/Order Tracking**: controls both cart measurement and checkout-success order measurement; ordinary page/product views remain available independently.

Page views, product views, links, cart add/update/remove events and checkout-success orders are supported. The private, non-cacheable `/matomo/cart` endpoint returns only the current session's cart measurement fields, including canonical SKUs matching order items. Customer emails, addresses and ownership data are not included in ecommerce payloads. Claim/reset/newsletter/certificate tokens are redacted from measured page/referrer URLs, and non-campaign query parameters are removed.

When Bagisto's GDPR settings and cookie banner are enabled, Matomo is not loaded until `cookie-consent=1`. Removing that consent blocks further measurement. The integration uses the storefront's consent decision rather than a separate persistent Matomo consent cookie, following [Matomo's own-consent-tool guidance](https://developer.matomo.org/guides/tracking-consent). When those Bagisto settings are disabled, enabling Matomo starts tracking without the banner: review the consent configuration and the site's editable Privacy/Cookies copy before enabling it. Configure the Matomo site's ecommerce currency to match this store's GBP reporting.

No real analytics destination is configured by the integration itself. Local automated tests use a fake destination and do not send analytics externally. Confirm receipt of page/cart/order data in your own Matomo installation after configuration; browser/ad-blocker behaviour and hosted payment redirects can affect delivery. Order tracking measures the checkout success page, not a server-side payment webhook.

After copying the package to another environment, regenerate autoloading and clear caches:

```bash
php84 /usr/local/bin/composer dump-autoload --no-scripts
php84 artisan optimize:clear
php84 artisan responsecache:clear
php84 artisan test --compact packages/DickDoodle/Matomo/tests/Feature
node packages/DickDoodle/Matomo/tests/tracking.mjs
```

For the isolated browser smoke test, start a matching local ChromeDriver on port 9515, then run `node packages/DickDoodle/Matomo/tests/browser-tracking.mjs`. The test serves a temporary localhost fixture and stubs the remote Matomo script; it does not create purchases or send analytics to a real installation.

Integration verification: 15 Matomo PHP tests (81 assertions), 32 Studio regression tests (142 assertions), 33 JavaScript assertions, the ChromeDriver tracking smoke test, Pint and the production theme build passed. The standard translation checker passed its 315 package/locale checks; the custom package's 22 locale files are checked separately by its PHP suite. The upstream Playwright suite was not run; its dependencies are not installed. Real Matomo ingestion and hosted-payment return journeys remain unverified until a destination is configured.

The Composer executable path may differ on another machine. The normal project deployment asset build still applies after changes to the storefront success template. Admin configuration saves already invalidate Bagisto's full-page cache.

## Shipping

Tracked delivery is under Admin → Configure → Sales → Shipping Methods. The seeded policy is free for `GB`, £15 for the configured European ISO country list and £25 for all other countries. Edit the comma-separated European country codes and decimal rates there. Confirm exclusions, insurance limits, taxes and customs copy with the owner before launch.

## Development commands

```bash
docker compose run --rm app php artisan test --compact packages/DickDoodle/Studio/tests
docker compose run --rm app vendor/bin/pint --test packages/DickDoodle/Studio packages/DickDoodle/Theme database/seeders tests
docker compose run --rm app php artisan bagisto:translations:check
docker compose run --rm app composer audit --locked --no-dev
docker run --rm -v "$PWD:/app" -w /app/packages/DickDoodle/Theme node:22.22.2-bookworm npm audit
```

The browser evidence runner uses a matching local Chromium/ChromeDriver pair:

```bash
chromedriver --port=9515 --allowed-ips=127.0.0.1
node tests/Browser/storefront-evidence.mjs
```

It expects a deliberately temporary `browser-evidence@example.test` customer with an active entitlement when owner-area screenshots are required. Never create that fixture on production.
