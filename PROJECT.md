# Codex implementation prompt: Dick Doodle Bagisto store

  You are Codex. Build a production-ready Bagisto e-commerce foundation for dick-doodle.com, using the supplied homepage.html mock-up as
  the visual source of truth.

  Work autonomously through installation, implementation, seeding, testing and documentation. Do not stop after scaffolding. Do not
  deploy externally or configure live credentials.

  ## 1. Source material and workspace safety

  The existing design files are read-only references located at:

  - /home/josephb/Projects/WEB/DICK-DOODLE/mockups/homepage.html
  - /home/josephb/Projects/WEB/DICK-DOODLE/mockups/assets/richard-amateur.webp
  - /home/josephb/Projects/WEB/DICK-DOODLE/mockups/assets/works-amateur.webp
  - /home/josephb/Projects/WEB/DICK-DOODLE/mockups/assets/framed-amateur.webp
  - /home/josephb/Projects/WEB/DICK-DOODLE/mockups/assets/packing-amateur.webp

  Before starting:

  1. Confirm the destination workspace and available disk space.
  2. Do not install Bagisto into or modify the old DICK-DOODLE directory.
  3. Copy only the HTML reference and four WebP assets—not the PNG sources or other mock-ups.
  4. If those files are unavailable, ask for them to be attached; do not replace them with polished stock photography.
  5. Initialize source control if necessary and preserve any pre-existing user files.

  ## 2. Bagisto engineering rules

  - Install the latest stable, non-prerelease Bagisto version compatible with the destination PHP/runtime. Record and lock the exact
    Bagisto, Laravel, PHP, Composer and Node versions.

  - Consult the current official documentation before implementing each extension point. Start with:
      - Bagisto theme development
      - Custom theme packages
      - Vite-powered theme assets
      - Package development

  - Prefer current documented Bagisto conventions over assumptions from older versions.
  - Never edit vendor/ or Bagisto/Webkul core packages.
  - Do not copy and fork large core components when documented view inheritance, events, contracts, repositories or configuration will
    suffice.

  - Place project-specific functionality in isolated packages with migrations, service providers, repositories, policies, admin ACL and
    tests.

  - Use Bagisto’s existing catalogue, customer, cart, checkout, order, inventory, tax, currency, locale and email systems wherever
    suitable.

  - Use Vite through the documented Bagisto theme configuration and produce a successful production build.

  Create two project-owned packages unless current Bagisto conventions strongly favour an equivalent structure:

  - DickDoodle/Theme: storefront theme, Blade/Vue components and frontend assets.
  - DickDoodle/Studio: editorial content, artwork provenance, reservations, certificates, ownership entitlements, exclusive merchandise,
    newsletter and visitor statistics.

  Document any architectural variation and why it follows the installed Bagisto version better.

  ## 3. Brand and visual direction

  The comedy must remain entirely deadpan. Never acknowledge that the site, artist’s name or subject is a joke.

  Reproduce the visual character of homepage.html:

  - Early personal-homepage appearance.
  - Narrow centred page, tiled pale-blue background, ridge/outset borders and hard shadows.
  - Times New Roman, Arial, monospace and occasional Comic Sans-style signature text.
  - Navy headings, bright yellow notices, red emphasis, blue underlined links and grey bevelled controls.
  - Scrolling welcome announcement on wider screens.
  - Visitor counter, “What’s New?” box, site menu, update timestamp and homemade footer badges.
  - Amateur photographs must retain their flash glare, poor crops, domestic clutter and unsuitable composition.
  - Do not “improve” the design into a polished retro pastiche.

  The intentional amateurism must not reduce usability:

  - No horizontal overflow.
  - Semantic HTML, keyboard operation, visible focus, form labels and useful alt text.
  - Respect prefers-reduced-motion; replace or stop the scrolling announcement when requested.
  - Maintain readable text sizing and sufficient contrast.
  - Use responsive layouts at 360, 390, 768, 1024 and 1440 pixels.
  - Do not include the mock-up’s “Other Designs” link in production.

  Carry this visual language across the entire storefront:

  - Homepage
  - Product/category listings and search
  - Product detail pages
  - Sold-work archive
  - Timeline and journal
  - Cart drawer and cart page
  - Checkout and payment result pages
  - Authentication, account and order history
  - Customer-owned artwork and merchandise area
  - CMS/contact pages
  - Newsletter confirmation/unsubscribe pages
  - 404, validation and empty states

  Checkout may be slightly calmer for clarity, but it must still belong visibly to Richard’s site.

  ## 4. Core storefront behaviour

  Replace every simulated mock-up interaction with live Bagisto data:

  - Navigation, search, customer session and cart count.
  - Server-backed catalogue filtering by medium.
  - Product detail pages, inventory, pricing, checkout and orders.
  - Real cart drawer with line items, quantities, totals and removal controls.
  - “What’s New?” populated from recently published artworks and journal entries.
  - Visitor number generated by the statistics feature.
  - Admin-configurable site-update timestamp.
  - Newsletter form with double opt-in and unsubscribe support.
  - All text editable through appropriate Bagisto configuration, CMS or custom admin screens rather than buried in frontend JavaScript.

  Seed these demo works in GBP:

   Archive number    Title             Medium         Dimensions    Price
  ━━━━━━━━━━━━━━━━  ━━━━━━━━━━━━━━━━  ━━━━━━━━━━━━━  ━━━━━━━━━━━━  ━━━━━━━
   RD847             Long Meg No. 3    Graphite       21 × 15 cm     £185
  ────────────────  ────────────────  ─────────────  ────────────  ───────
   RD841             Two Forms         Charcoal       24 × 18 cm     £240
  ────────────────  ────────────────  ─────────────  ────────────  ───────
   RD834             First Growth      Soft pastel    20 × 15 cm     £210
  ────────────────  ────────────────  ─────────────  ────────────  ───────
   RD819             Paired Stones     Watercolour    27 × 19 cm     £265

  Use standard Bagisto simple products with inventory quantity 1 unless the installed version demonstrably requires another supported
  model. Add structured product attributes for:

  - Archive number, enforced unique
  - Medium
  - Dimensions
  - Completion date
  - Original-work flag
  - Signed, dated and numbered flags
  - Certificate status
  - Public artwork photograph
  - Private print-production asset

  Create optimised derivative crops from works-amateur.webp for the seeded catalogue while preserving the amateur appearance. Never treat
  the mock image as production-quality merchandise artwork; the admin must upload a separate private, high-resolution production file for
  real products.

  ## 5. One-of-one inventory and sold archive

  Original artworks must never be oversold.

  Implement a 20-minute reservation when an original is added to a cart:

  - Reservation must be enforced server-side and atomically.
  - A work reserved by one active cart cannot be added by another.
  - Expire holds through the scheduler and release them on removal, timeout or failed/abandoned checkout where appropriate.
  - Successful payment/order processing marks the work sold.
  - Payment retries and webhooks must be idempotent.
  - Admin must be able to inspect and release anomalous reservations.

  After sale:

  - Remove the artwork from available-product listings.
  - Keep a permanent public archive page with its title, image, medium, dimensions, completion date and archive number.
  - Display “Sold” without exposing purchaser identity or order information.
  - Re-listing a returned or cancelled work must require an explicit authorised admin action.

  ## 6. Exclusive owner merchandise

  The purchaser of an original artwork gains the sole right to order merchandise displaying that artwork.

  Support both same-checkout upsells and future owner purchases:

  ### During original-art checkout

  - Offer enabled merchandise such as T-shirts and tote bags on the product/cart journey.
  - Link each merchandise line securely to the original artwork line.
  - Allow an admin-configurable ownership discount by merchandise template or artwork.
  - If the original is removed, becomes unavailable or payment fails, its exclusive add-ons must no longer be purchasable.
  - Persist the artwork reference and artwork-image snapshot on order items.

  ### After purchase

  - Activate ownership only after the configured paid/order state.
  - Add “My Artworks” to the customer account.
  - From an owned artwork, permit access to its enabled merchandise products, sizes, colours and prices.
  - Enforce ownership through server-side policies and cart validation; hiding links is not security.
  - Prevent customers from viewing or purchasing another owner’s artwork-specific merchandise.

  ### Guest ownership claim

  Original-art guest checkout remains available.

  - Generate a cryptographically secure, hashed, single-use claim token after qualifying payment.
  - Email a signed claim link to the order address.
  - The link should allow the buyer to sign into an existing account or create one and claim the artwork.
  - Default expiry: 30 days.
  - Permit secure resend/reissue after verifying the order email.
  - Claiming is idempotent; used tokens cannot transfer ownership again.
  - Admin may reassign, revoke or restore an entitlement with an audited reason.
  - Never expose tokens, owner email or customer identity publicly.

  ### Manual production workflow

  Do not integrate a print-on-demand provider initially.

  - Admin defines ordinary configurable Bagisto merchandise templates.
  - Artwork entitlements create personalised merchandise order lines referencing the artwork and private production asset.
  - Add an admin production queue with states such as pending, asset_ready, in_production, dispatched, cancelled.
  - Authorised staff can download the private production asset and a packing/production summary.
  - Production assets must use private storage and authorised download routes.
  - Normal customers must never receive direct storage paths or access another artwork’s production files.

  ## 7. Certificates and provenance

  Every original includes:

  1. A physically signed certificate packed by Richard.
  2. A permanent PDF certificate downloadable by the verified owner.

  Generate the digital certificate once ownership/payment is finalised using immutable snapshots of:

  - Certificate UUID/serial
  - Archive number
  - Artwork title, medium, dimensions and completion date
  - Artist name
  - Acquisition/order date
  - Buyer display name
  - Original order reference
  - Certificate issue timestamp
  - Optional configured signature image
  - SHA-256 checksum

  Requirements:

  - Store the PDF privately.
  - Do not silently regenerate an issued certificate when product data changes.
  - Owner download requires authorisation.
  - Provide a public verification page using the certificate UUID or QR code, showing artwork/provenance facts but no purchaser PII.
  - Admin can mark a certificate superseded and issue a replacement with an audit trail; never overwrite the original record.

  ## 8. Editorial and site-management package

  Build admin-managed, locale-aware editorial functionality rather than hard-coding the homepage.

  ### Timeline

  Provide sortable eras with:

  - Date/range label
  - Title
  - Summary and full body
  - Optional image and source notes
  - Publication status/order
  - SEO title and description

  Seed the five periods represented in the mock-up: prehistory, ancient Egypt, Greece/Rome, Richard’s first notebook in 1974 and the
  present day.

  ### Journal and “What’s New?”

  Provide journal CRUD with:

  - Slug, title, excerpt, body, author
  - Hero image and alt text
  - Draft/scheduled/published states
  - Publication timestamp
  - SEO fields

  Create journal index/detail routes and an RSS feed. “What’s New?” should combine recent published journal items and newly available
  artworks, with an optional admin override.

  ### Newsletter

  - Store normalised email, locale, consent timestamp/source and status.
  - Use double opt-in.
  - Provide unsubscribe and resend-confirmation flows.
  - Add permission-controlled admin listing, search and CSV export.
  - Do not implement campaign sending beyond transactional confirmation unless already supported cleanly by the selected stack.
  - Do not add third-party marketing trackers.

  ### Visitor counter

  - Count privacy-conscious unique browser sessions rather than every asset request.
  - Do not store raw IP addresses.
  - Use an atomic cache/database strategy that works with concurrent requests.
  - Allow an admin-configurable legacy offset; seed 8471 for demo parity.
  - Display a zero-padded visitor number.
  - Provide basic admin daily/total reporting and exclude bots/admin previews where reasonably detectable.

  ## 9. Payments, shipping and store configuration

  Configure the store for:

  - Channel/domain: dick-doodle.com
  - Locale: British English
  - Currency: GBP
  - Timezone: Europe/London
  - Free tracked UK delivery
  - Configurable tracked international zones and rates
  - Guest checkout, with the artwork claim flow above
  - Customer accounts and order history

  Payments:

  - Support Stripe and PayPal only.
  - Use currently maintained, Bagisto-version-compatible integrations documented by Bagisto or their official providers.
  - Configure sandbox/test modes through environment variables.
  - Never commit credentials.
  - Never collect or persist raw card details.
  - Implement and test webhook signature verification, replay protection and idempotent order transitions.
  - Disable cheque, cash, money transfer, cash-on-delivery and telephone-order messaging.
  - If a compatible integration cannot be verified, stop and report the exact compatibility gap rather than inventing an unsupported
    gateway.

  Use Bagisto’s native shipping/tax configuration where adequate. Create a custom shipping package only if the documented native
  facilities cannot express the specified zones and pricing.

  ## 10. Admin and security requirements

  Add Bagisto admin ACL permissions for:

  - Editorial content
  - Timeline eras
  - Newsletter subscribers/export
  - Visitor statistics
  - Artwork entitlements
  - Claim-link reissue
  - Certificate records
  - Production assets/jobs
  - Reservation administration
  - Merchandise offers and discounts

  Also ensure:

  - CSRF protection and normal Laravel validation.
  - Authorisation policies for every customer/admin ownership resource.
  - Rate limiting on login, claim, claim-resend, newsletter and certificate-verification endpoints.
  - Private files are never placed in a public web directory.
  - Uploaded images/files are MIME-, extension- and size-validated.
  - Monetary calculations use Bagisto price services and integer/minor-unit or decimal-safe handling.
  - Escape editorial content appropriately and sanitise any rich HTML.
  - Add queue and scheduler setup instructions.
  - Add privacy, cookie, delivery, returns, authenticity and contact pages with editable placeholder copy.

  ## 11. Testing and acceptance criteria

  Add package-level feature/unit tests and browser smoke tests.

  Cover at minimum:

  - Theme registration, asset build and active-channel selection.
  - Homepage rendering from seeded/admin data.
  - Catalogue filtering, search, product pages and responsive cart.
  - Original-art reservation, expiry, release and concurrent purchase attempts.
  - Exactly one successful order for the final unit of an original.
  - Stripe and PayPal sandbox success, failure, cancellation, retry and duplicate webhook handling.
  - Sold artwork removed from the shop and retained in the archive.
  - Same-cart merchandise upsell validation and discount.
  - Guest claim creation, expiry, resend, single use and account association.
  - Unauthorised merchandise, entitlement, production-asset and certificate access rejected.
  - Owner merchandise reorder flow.
  - Certificate snapshot, checksum, download and public privacy-safe verification.
  - Journal/timeline CRUD, scheduling, locale and SEO output.
  - Newsletter confirmation, duplicate signup and unsubscribe.
  - Visitor-counter concurrency and bot/admin exclusion.
  - Admin ACL restrictions.
  - Mobile keyboard navigation, focus, reduced motion and no horizontal overflow.
  - Empty, validation, 404 and payment-failure states.

  Run and report:

  - Relevant existing Bagisto tests.
  - All custom package tests.
  - Static analysis/linting available in the installed project.
  - Production Vite build.
  - Database migration from a clean database.
  - Idempotent seed execution.
  - Browser checks at 360, 390, 768, 1024 and 1440 pixels.

  Capture screenshots of the homepage, product page, cart, checkout, sold archive and owner-artwork area on desktop and mobile.

  ## 12. Completion and hand-off

  The task is complete only when:

  - A fresh documented setup can install, migrate, seed and build successfully.
  - The entire storefront uses the homepage.html visual language.
  - All public interactions use real Bagisto functionality.
  - All custom behaviour lives outside Bagisto core.
  - No placeholder JavaScript simulates commerce.
  - No known broken links, missing assets, TODO implementations or debug output remain.
  - External secrets are represented in .env.example.
  - Stripe and PayPal are ready for sandbox credentials.
  - Production assets and certificates are private.
  - Tests and production builds pass.

  Provide a concise final hand-off containing:

  - Exact versions installed
  - Architecture/package summary
  - Setup and development commands
  - Admin login/setup procedure without committing credentials
  - Queue, scheduler and storage requirements
  - Stripe/PayPal environment variables and webhook setup
  - International shipping configuration instructions
  - Test/build results
  - Screenshots and their paths
  - Known external steps requiring the owner’s credentials
  - Confirmation that no Bagisto core/vendor files were modified

  Do not deploy, modify DNS, enable live payments or delete the old mock-up directory without explicit authorisation.
