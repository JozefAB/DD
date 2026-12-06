# Richard Doodle shop

Production-oriented Bagisto storefront and studio operations foundation for original Richard Doodle artworks. The implementation preserves the supplied early personal-homepage design while using real Bagisto catalogue, search, cart, checkout, customer, inventory, order and email systems.

Project-owned code is isolated in:

- `packages/DickDoodle/Theme` — responsive child theme, storefront views and Vite assets.
- `packages/DickDoodle/Studio` — provenance, one-of-one reservations, ownership, claims, certificates, merchandise access, editorial content, newsletter, statistics, shipping and admin tools.

The locked stack is Bagisto 2.4.10, Laravel 12.62.0, PHP 8.4.12, Composer 2.8.11, Node 22.22.2, npm 10.9.7 and Vite 6.4.3.

Start with [Setup](docs/SETUP.md), then read [Architecture](docs/ARCHITECTURE.md) and [Verification](docs/VERIFICATION.md). Browser evidence is in [docs/screenshots](docs/screenshots).

No live payment credentials are included and payment methods remain disabled until an authorised administrator configures and enables them.
