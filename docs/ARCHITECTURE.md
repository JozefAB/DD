# Architecture

## Package boundaries

`DickDoodle/Theme` is a registered Bagisto child theme. It keeps the supplied narrow layout, patterned background, ridge borders, hard shadows, system fonts, deadpan copy and deliberately amateur imagery. It uses Bagisto layout components and render events instead of copying large core views. Shared core assets needed by the child theme are built into its own Vite output because Bagisto does not fall back to a parent theme's compiled asset manifest.

`DickDoodle/Studio` owns all domain behavior and tables. Its service provider registers routes, views, translations, rate limiters, menu/ACL configuration, payment/shipping adapters, event listeners, commands and the reservation schedule. Concord contracts, proxies and repositories are used for the principal domain models; Bagisto repositories remain the interface to catalogue and configuration data.

No files under `vendor/` or existing Bagisto `packages/Webkul` modules are modified. The installed `Webkul/Stripe` package is the official compatible integration shipped alongside the application; project adaptations remain under `packages/DickDoodle`.

## Commerce lifecycle

An artwork is a standard Bagisto simple product with quantity one plus a `studio_artworks` provenance record. Adding an original obtains a database row lock and an atomic 20-minute reservation for the current cart. A competing cart is rejected. Removal and scheduled expiry release holds. Order creation snapshots artwork references; paid invoice/payment processing marks the artwork sold and activates the entitlement. Explicit authorised re-listing revokes ownership and restores inventory.

Merchandise offers point at normal Bagisto products and an artwork. Cart validation allows a line only when the current customer owns that artwork or the same cart contains its reserved original. The listener applies the configured decimal discount and snapshots artwork context on the order item. Removing or failing the original invalidates linked add-ons. Production jobs retain the manual state machine and use only authorised private-asset downloads.

## Ownership and certificates

Registered purchases receive active entitlements after payment. Guest purchases receive a random 32-byte claim token whose SHA-256 digest—not the raw token—is stored for 30 days. Claiming is transactionally idempotent; resend requires both order reference and normalised order email and returns a generic response.

Certificate creation snapshots provenance, buyer display name, order facts and issue time into an immutable JSON record, renders a private PDF and stores its SHA-256 checksum. Public UUID verification omits purchaser and order information. Replacement creates a new record and marks the prior record superseded; it never overwrites the old file or snapshot.

## Editorial, privacy and security

Timeline, journal and Studio settings are locale-aware admin-managed records. Scheduled journal items publish only when due. “What's New?” combines published journal entries and available artwork dates with an optional override. CMS policy pages remain editable in Bagisto.

The visitor counter stores an HMAC session digest and day, never a raw IP address. It counts once per browser session, excludes likely bots/admin/preview traffic and adds the configurable legacy offset. Newsletter addresses are normalised and use double opt-in plus signed unsubscribe URLs.

Customer ownership routes require the customer guard and verify the requested entitlement belongs to that customer. Studio admin actions use Bagisto ACL middleware and auditable reasons. Webhooks, claims, newsletter and certificate verification are rate limited. Uploads validate MIME type, extension and size; private paths are not returned publicly. Rich editorial fields are purified before raw public rendering, and ordinary output is escaped by default.

## Data tables

The single Studio migration creates artworks, reservations, entitlements, claim tokens, certificates, merchandise offers, production jobs, timeline entries, journal entries, newsletter subscribers, visitor sessions, payment events, settings and audit logs. Foreign keys preserve provenance and prevent accidental deletion of issued ownership/certificate history.
