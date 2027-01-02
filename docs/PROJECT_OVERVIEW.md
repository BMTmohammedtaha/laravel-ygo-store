# Yu-Gi-Oh! Online Store — Project Overview

> Status: Approved by owner 2026-12-30. Phase 00 baseline remediation complete; no store feature
> code modified yet. Decisions O-01…O-07 resolved (see `DECISIONS.md`).
> Last updated: 2026-12-30

## 1. Purpose

Transform the existing Laravel + React starter application into a professional, production-ready,
single-vendor **Yu-Gi-Oh! Trading Card Game online store** with the catalog depth and shopping
experience of a specialist TCG retailer (TCGplayer is a functional reference, not a visual copy).

The store is **single-vendor**: one store owner manages all inventory and orders. There are no
sellers, payouts, commissions, or multi-vendor marketplace features.

## 2. Business Scope

### 2.1 Product types

| Type (`ProductType`) | Storefront catalog | Specialized data |
|---|---|---|
| `single` | Singles / card listings | Card printing (card, set, set code, card number, rarity, language, edition), condition, SKU, price, stock |
| `deck` | Decks | Deck composition: main / extra / side zones with card quantities |
| `set` | Sets | Link to `card_sets`, cards included, total cards, release date, set code |
| `sealed` | Sealed products | Set association, sealed product type, language, edition, release date, manufacturer |
| `lot` | Lots | Card count, composition (structured items + free text), condition, language |
| `accessory` | Playmats, Sleeves, Other accessories | Accessory type (playmat / sleeves / deck_box / binder / dice / other), brand, model, color, dimensions |

A single Yu-Gi-Oh! card (`cards`) can have many printings (`card_printings`). Each printing can
produce multiple sellable listings (different condition, price, stock). In the catalog, **one
`sellable product` row = one SKU**. A single card with Near Mint and Lightly Played copies is two
`products` rows of type `single`, both pointing at the same or different printings.

### 2.2 Product status model

Persisted status: `draft`, `active`, `archived`. Stock availability is derived:
`in_stock`, `low_stock`, `out_of_stock`. The admin UI exposes "Out of Stock" as a status filter
(active products with zero stock) so the required status vocabulary is preserved without storing
a redundant, easily-desynchronised `out_of_stock` state (see DECISIONS D-019).

### 2.3 Order lifecycle

Order statuses: `pending → confirmed → processing → packed → shipped → delivered`; plus `cancelled`
and `refunded` terminal states. Payment statuses: `pending`, `authorized`, `paid`, `failed`,
`partially_refunded`, `refunded`. **Submitting checkout never marks an order as paid.** Payment
capture is recorded explicitly by an admin or a verified gateway callback.

## 3. Users and Roles

| Area | Who | Access |
|---|---|---|
| Public storefront | Guests and customers | `/`, catalogs, product/card details, search, static pages, cart, checkout start |
| Customer panel | Authenticated customers | `/account/*` (dashboard, orders, addresses, profile, wishlist); existing `/settings/*` retained |
| Administration | Users with admin access | `/admin/*` (dashboard, catalog, cards, orders, customers, marketing, content, settings, users, roles, reports, activity log) |

Authorization uses a global RBAC layer (roles + permissions) that is independent of the starter's
workspace `TeamRole`. Existing Teams functionality (`/{current_team}/dashboard`, team settings,
invitations) is retained for backward compatibility and is not part of the store domain.

## 4. Required Capabilities (Summary)

- **Storefront**: homepage (hero, featured, new arrivals, best sellers, popular cards, featured sets,
  sealed promotions, accessories, recently added, banners, category navigation), catalogs for every
  product type, unified product detail, card detail with all listings, advanced filters + sorting +
  pagination, global search with suggestions, cart, checkout, order confirmation, static pages
  (about, contact, FAQ, shipping/return/privacy/terms).
- **Customer panel**: registration, login, password reset, email verification, profile/addresses,
  order history/details/tracking, wishlist, cart management, account settings, password change.
- **Administration**: dashboard KPIs and revenue chart, product CRUD per type, multi-image uploads,
  inventory ledger, card database + sets + rarities + archetypes + languages + conditions, import /
  export / bulk update / YGOPRODeck-assisted queued bulk product creation with batch status, orders
  (status, payment, tracking, cancel, refund, invoice, packing slip), customers, coupons, banners,
  homepage sections, pages, shipping, tax, store settings, admin users, roles/permissions, activity
  logs, reports.
- **Non-functional**: server-side validation and pricing, transactional inventory (no overselling),
  immutable order snapshots, indexes for filtering/search, rate limiting, secure uploads, caching,
  image optimization, automated tests, production deployment documentation.

## 5. Existing Project Baseline (Facts Discovered)

| Aspect | Finding |
|---|---|
| Framework | Laravel **13.50.0** (`laravel/framework ^13.50`), PHP requirement `^8.3` (local runtime PHP 8.5.14) |
| Frontend | Inertia Laravel 3.8 / `@inertiajs/react ^3.0`, React 19.2, TypeScript 5.7, Tailwind CSS v4, shadcn/ui (new-york) + Radix primitives, lucide-react, sonner |
| Build tooling | `vite-plus` (`vp` CLI), `@laravel/vite-plugin-wayfinder` (typed route helpers), `@inertiajs/vite`, Inertia SSR configured (`config/inertia.php`), `npm run build:ssr` exists |
| Backend packages | Laravel Fortify 1.45 (registration, password reset, email verification, 2FA, passkeys, password confirmation), Laravel Wayfinder, Laravel Chisel markers, Laravel Tinker. **No Sanctum, no Spatie packages, no media library, no image package** |
| Auth | Fortify session auth; `User` implements `MustVerifyEmail` + `PasskeyUser`; registration creates a personal Team and logs into `/{current_team}/dashboard` |
| Teams feature | `teams`, `team_members`, `team_invitations`, `users.current_team_id`, `TeamRole` (owner/admin/member), `TeamPermission`, policies, invitations UI, team switcher |
| Database | Local `.env`: **SQLite** (`database/database.sqlite`), 7 migrations run, 0 users, 0 teams. MySQL connection is configured and `pdo_mysql` is available. Test suite uses SQLite `:memory:` |
| Frontend inventory | ~45 `components/ui` primitives; app layouts: sidebar (default), header, auth (simple/card/split), settings; pages: welcome, dashboard (placeholder pattern), auth/*, settings/*, teams/*; Wayfinder generated files not yet present |
| Tests / QA | PHPUnit 12.5 (96 test methods across Auth, Settings, Teams, Dashboard, Example), Larastan level 7, Pint, `composer ci:check` = `npm run check` + `npm run types:check` + `composer test` |
| Environment gaps | `node_modules/` missing, `public/build/manifest.json` missing, `public/storage` link missing, no git repository, no README, PHP `redis` extension has an API-mismatch warning (cache/queue/session use database driver) |
| Baseline test result | Feature tests that render Inertia pages currently fail with `ViteManifestNotFoundException` because frontend assets are not built. This is an environment/build gap, not an application logic failure; solve in Phase 00/01 (`withoutVite()` in base TestCase + build assets) |

## 6. Architectural Direction (Proposed — See DECISIONS.md)

1. **Keep the Inertia monolith**: Laravel controllers + Inertia pages, session auth via Fortify.
   No separate SPA/API unless a real client requires it. JSON only for small endpoints (search
   suggestions).
2. **New global RBAC** for admin access; keep starter Teams untouched for compatibility.
3. **Unified products table + type-specific 1:1 detail tables**; card data normalized into
   `cards → card_printings → products (single)`.
4. **Integer minor-unit money** (`*_cents`); all totals recalculated server-side.
5. **Stock on `products.stock_quantity` + append-only `inventory_movements` ledger**; every stock
   change goes through `InventoryService` inside DB transactions with row locks.
6. **Order snapshots** preserve names, SKUs, card attributes, prices, addresses and totals even if
   products later change or are deleted.
7. **Modular payments**: `PaymentGateway` contract with manual bank transfer and cash on delivery
   implementations in v1; card gateways can be added without changing checkout/order code.
8. **Checkout requires an authenticated account** in v1 (guest cart works; cart merges on login).
   Guest checkout is flagged as an open decision.

## 7. Documentation Map

Global documents (`docs/`):

- `PROJECT_OVERVIEW.md` — this file.
- `ARCHITECTURE.md` — as-is and target architecture, routes, frontend structure, flows, conventions.
- `DATABASE_DESIGN.md` — full schema dictionary, ERD, indexes, invariants, migration order.
- `DEVELOPMENT_ROADMAP.md` — phase plan, milestones, dependencies, risks, definition of done.
- `PROGRESS.md` — live status tracker.
- `DECISIONS.md` — accepted architecture decision records and resolved owner questions O-01…O-07.

Per-phase documents (`docs/development/phase-XX-name/`):

- `PLAN.md` — objective, scope, approach, deliverables, dependencies, exit criteria.
- `TASKS.md` — granular checklist with status.
- `TECHNICAL_NOTES.md` — schema changes, packages, implementation notes, pitfalls.
- `TESTING.md` — automated test plan and measurable acceptance criteria.

## 8. Out of Scope (v1)

Multi-vendor marketplace, seller accounts/payouts, multi-currency conversion, live card-price market
data feeds, automated external card API dependency (adapter interface only), AI deck builder,
auctions/offers, subscriptions, mobile apps, loyalty points, advanced warehouse/inventory
multi-location, real payment gateway credentials, email/SMS marketing automation, international
tax engines (single configurable tax rate in v1), translating catalog/product/page content (UI
chrome is localized in English, French, and Arabic per Phase 19; card languages are catalog data).

## 9. Assumptions

- Store currency is single and configurable (default `USD`); prices stored in integer minor units.
- Shipping is rule-based (flat rate and free-over-threshold) in v1; weight-based shipping deferred.
- Tax is one configurable rate with include/exclude setting in v1.
- Card images are supplied by the admin (upload or URL stored during import). External card data
  licensing/availability is the operator's responsibility; no external API is assumed available.
- Local development uses SQLite for convenience; **MySQL 8+ is the production target** and all
  migrations/queries must work on both.
- Admin users are created via a CLI command/seeder; no public admin registration.
- Checkout requires a customer account (approved O-01). Customers land on the storefront after
  login; admins land on `/admin` (approved O-05).

## 10. Success Criteria

- A guest can browse, filter, sort, search, view cards/products, manage a cart, and complete checkout
  after registering/logging in; totals and stock are always validated server-side.
- An admin can manage every product type, card reference data, inventory, orders, customers,
  coupons, content and settings through real, working screens (no placeholders or fake data).
- Stock can never go negative; concurrent checkouts cannot oversell.
- Historical orders are immutable with respect to later product changes.
- Customers cannot access admin routes or other customers' data.
- Every business-critical rule has automated tests; `composer ci:check` is green in CI.
- Production deployment runbook, environment template, backup/restore plan and acceptance checklist
  are complete.
