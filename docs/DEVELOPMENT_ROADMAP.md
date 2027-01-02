# Development Roadmap

> Status: Roadmap approved by owner 2026-12-30. Phase 14 core implementation, rate fallback, and automatic checkout quote calculation are in place; deployment and live provider setup remain.
> Each phase is implemented only after the previous phase's completion report is approved.
> Last updated: 2027-01-01

## 1. Working Agreement

1. Inspect → document → propose (done) → **approval gate** → implement one phase at a time.
2. Before a phase starts: re-read its `PLAN.md` and `TASKS.md`; confirm the previous phase is
   complete and its tests pass.
3. During a phase: update `TASKS.md` continuously; record deviations and schema/package changes in
   `TECHNICAL_NOTES.md`; add/update ADRs in `docs/DECISIONS.md`; never leave fake buttons, simulated
   backends or placeholder-only features.
4. Before marking a phase complete: run the phase's tests + `composer lint:check` +
   `composer types:check` + `npm run types:check` + `npm run check` (and `composer ci:check` from
   Phase 01 onward), verify the `TESTING.md` acceptance criteria, then update `PROGRESS.md`.
5. Present a completion report: implemented scope, files created/modified, DB changes, tests and
   results, remaining tasks, known issues. Then **wait for approval** before the next phase.
6. Backward compatibility: existing auth/settings/teams behavior and their tests must remain green
   unless a change is explicitly approved.
7. Documentation is part of "done": every phase updates its four docs, `PROGRESS.md`, and
   `DECISIONS.md` when decisions change.

## 2. Phase Summary

| Phase | Folder | Goal | Depends on | Size |
|---|---|---|---|---|
| 00 | `phase-00-project-discovery-and-architecture` | Approve architecture, resolve baseline environment/build/test gaps | — | S |
| 01 | `phase-01-foundation-and-design-system` | Settings foundation, layouts, shared props, design tokens, base store components, error handling | 00 | M |
| 02 | `phase-02-authentication-and-user-management` | Customer auth integration, RBAC, admin access control, admin bootstrap | 01 | M |
| 03 | `phase-03-database-and-product-catalog` | Catalog/card/inventory schema, models, enums, services, factories, seeders | 02 | L |
| 04 | `phase-04-admin-dashboard-and-product-management` | Admin dashboard + product/card/inventory management, images, import/export/bulk | 03 | XL |
| 05 | `phase-05-public-storefront` | Homepage, catalogs, product/card details, filters, sorting, search, static pages | 04 | XL |
| 06 | `phase-06-shopping-cart-and-wishlist` | Persistent cart, guest cart, stock/price validation, wishlist | 05 | M |
| 07 | `phase-07-checkout-and-orders` | Addresses, shipping, coupons engine, checkout transaction, orders, payments, admin order management | 06 | XL |
| 08 | `phase-08-customer-dashboard` | Customer account area, order history/tracking, profile, addresses, wishlist | 07 | M |
| 09 | `phase-09-advanced-admin-features` | Customers, coupons UI, content/banner/homepage/pages, settings, shipping, users/roles, logs, reports, analytics | 08 | XL |
| 10 | `phase-10-testing-and-quality-assurance` | Full test audit, frontend component tests, concurrency proof, accessibility/responsive QA | 09 | L |
| 11 | `phase-11-performance-and-security` | Query tuning, caching, image optimization, security audit, perf tests | 10 | L |
| 12 | `phase-12-production-readiness` | Env/build/MySQL/queue/storage/backups/deployment docs, final acceptance | 11 | M |
| 13 | `phase-13-ui-shell-and-admin-account` | Remove duplicate storefront chrome and isolate admin account/settings navigation | 09 | S |
| 14 | `phase-14-zr-express-shipping` | Make DZD primary, add 69-wilaya/baladiya data, and integrate ZR Express quotes and tracking | 07, 09 | Implemented incl. rate fallback/auto-calculation; operational setup pending |
| 15 | `phase-15-admin-product-workflow-improvements` | Improve `/admin/products` bulk quantity/status actions, image visibility, and inline archetype creation for single-card products | 04 | Implemented; verification pending |
| 16 | `phase-16-ygoprodeck-card-catalog-import` | Add YGOPRODeck-assisted card, printing, set, and image lookup; create/reuse the local card record on single-card product submission | 03, 04, 15 | In progress |
| 17 | `phase-17-admin-product-identifiers-and-defaults` | Add unique SKU and name-based slug generators to product creation, default price to 50 DZD, and default single-card weight to 1.65 g | 04, 15, 16 | In progress |
| 18 | `phase-18-admin-product-ownership-and-owner-notifications` | Assign products to admin owners, enforce owner-scoped admin access, notify owners on purchase, and show owner attribution on order items | 04, 07, 09 | In progress |
| 19 | `phase-19-multilingual-ui-translations` | Add English, French, and Arabic UI translations with RTL support across public storefront, admin panel, and customer account | 01, 05, 08, 09, 13 | M |
| 20 | `phase-20-customer-panel-and-cart-checkout-fixes` | Add cart-to-checkout CTA, fix customer post-login 403/intended redirects, and remove starter UI leakage from customer panel pages/links | 02, 06, 07, 08, 13 | S |
| 21 | `phase-21-shipping-pre-release-and-delivery` | Configure regional free shipping, ZR delivery context, and pre-release products | 07, 09, 14 | In progress |
| 22 | `phase-22-yugioh-official-sets-sync` | Sync YGOPRODeck set metadata and locally processed set artwork through an admin action and Artisan command | 03, 04, 16 | In progress |
| 23 | `phase-23-oauth-social-login-system` | Add Google/Facebook/TikTok "Log in with" OAuth; encrypted provider credentials on store settings page; account linking by provider subject ID/email | 01, 02, 09, 20 | Not started |
| 24 | `phase-24-admin-order-creation` | Permission-gated admin order creation (`orders.create`) under `/admin/orders/create`, reusing `PlaceOrder` for transactional stock/ledger/snapshots | 02, 07, 09 | Not started |
| 25 | `phase-25-bulk-product-creation` | Bulk product creation via YGOPRODeck from `/admin/products/bulk-create`; dynamic rows with printing-code/price/status/quantity/image URL; flexible code parsing resolving set/language/edition; queued batch tracking and transactional bulk persist with local image processing | 04, 16, 17 | Implemented incl. queued batches/bug fixes; worker/browser smoke pending |
| 26 | `phase-26-zr-express-shipment-management` | ZR Express shipment booking and admin tracking sync, using existing order shipment workflows and Phase 21 delivery snapshots; booking contract verification is a gate | 07, 14, 21 | Not started |

Sizes are relative (S/M/L/XL) for planning, not calendar estimates. "XL" phases are expected to be
split into multiple delivery checkpoints internally; approval is still per phase unless the owner
requests smaller checkpoints.

## 3. Milestones

| Milestone | Phases | Outcome |
|---|---|---|
| M1 — Foundation | 00–02 | Approved architecture, working design system shell, RBAC, admin-only access verified |
| M2 — Catalog | 03–05 | Real catalog data model, full admin catalog management, public storefront with filters/search |
| M3 — Commerce | 06–08 | Cart, wishlist, checkout, orders/payments, customer account |
| M4 — Operations | 09 | Complete admin operations: coupons, content, settings, customers, reports, roles, logs |
| M5 — Launch readiness | 10–12 | Test/QA coverage, hardening/performance, deployment and acceptance |
| M6 — Localization | 19 | English, French, and Arabic UI across storefront, admin, and customer account with RTL for Arabic |
| M7 — Customer flow fixes | 20 | Working cart-to-checkout path and error-free, consistent customer account experience |

## 4. Global Risks and Mitigations

| Risk | Impact | Mitigation |
|---|---|---|
| Scope breadth (13 phases) vs. quality | Incomplete features or rushed phases | Strict phase gates; phase docs define explicit scope; XL phases reported in checkpoints; do not start a phase before previous exit criteria pass |
| Starter Teams feature conflicts with single-vendor store | Auth redirect confusion, duplicated navigation | ADR-002: keep Teams isolated; new global RBAC/layouts; no store data depends on teams |
| Overselling / stock races | Lost money, bad customer experience | ADR-007: ledger + row locks + transactional checks; concurrency test on MySQL; never trust client totals/stock |
| Money rounding bugs | Incorrect totals, refunds | ADR-004: integer cents, basis points, centralized calculators with focused unit tests |
| Product/card data availability & licensing | Empty or legally risky catalog | Import adapters are optional; admin manual/CSV entry works standalone; operator reviews image/data licensing; no live external API dependency |
| SQLite vs MySQL divergence | Tests pass locally, production fails | Portable migrations/queries; driver-guarded MySQL features; MySQL verification steps in Phases 10/12 |
| Baseline test environment fails without built assets | CI red / false failures | Phase 00/01: `withoutVite()` in `Tests\TestCase`, npm install/build, CI workflow update |
| SSR configured but unoperated | Broken or slow production rendering | ADR-016: SSR disabled/configurable for v1 launch; Phase 12 runbook covers both |
| Payment gateway scope creep | Delays, PCI/compliance risk | v1 only manual bank transfer and cash on delivery behind `PaymentGateway`; no card data; gateways later |
| Existing test suite broken by layout/route changes | Regression | Keep legacy routes/tests green each phase; run full suite before completion |
| PHP redis extension warning locally | Noise, not functional | Cache/queue/session use database driver; document optional fix; never require redis |
| Image upload security/storage misconfig | RCE/XSS/disk growth | ADR-011 validation + re-encode + non-executable storage + size limits; storage link step in Phase 01/12 |

## 5. Phase Details

### Phase 00 — Project Discovery and Architecture (S)
**Deliverables**: this documentation set; confirmed decisions/open questions; local baseline
environment fixed (frontend deps installed, assets build, storage link, test suite green with
`withoutVite()` in base TestCase); no domain code.
**Exit criteria**: owner approves architecture/schema/roadmap; baseline test suite passes; `npm run
build`, `npm run types:check`, `composer lint:check`, `composer types:check` pass.

### Phase 01 — Foundation and Design System (M)
**Deliverables**: `store_settings` table/model/cached service + defaults; shared Inertia props
(store, currency, cart count placeholder `0` until Phase 06, auth roles); `StoreLayout`,
`AccountLayout` (shell), `AdminLayout` (shell); brand design tokens light/dark; reusable base
components (`PriceDisplay`, `SectionHeading`, `EmptyState`, `StockBadge`, `ConditionBadge`,
`RarityBadge`, `Pagination`, `Breadcrumbs`); route file structure; error pages (403/404/500/419/503);
URL defaults, flash toast conventions, currency formatting helper; layout/error smoke tests.
**Exit**: layouts render for placeholder-free test routes; existing tests + new smoke tests pass;
design tokens documented; settings service tested.

### Phase 02 — Authentication and User Management (M)
**Deliverables**: RBAC tables/models/`Gate::before`/`EnsureAdmin` (`can:admin.access`); seeded
`admin`/`customer` roles + permissions; `users` store fields; `CreateNewUser` assigns customer role;
`store:create-admin` command; auth pages adapted to store branding without breaking Fortify
features/tests; admin route guard tests; account-route stubs only if real (no placeholder pages —
`/account` arrives Phase 08, so Phase 02 adds auth/RBAC/tests only, plus admin access probe route
is not left as a dead page).
**Exit**: existing 96 tests green; RBAC/admin access tests pass; customers receive 403/redirect on
admin routes; admin bootstrap command works; no credential hardcoded.

### Phase 03 — Database and Product Catalog (L)
**Deliverables**: catalog/card/inventory migrations (§9 of `DATABASE_DESIGN.md`); enums; models with
relationships/casts/scopes/route keys; `InventoryService` + ledger; `ImageProcessor` foundation;
factories; reference seeders (conditions, rarities, languages, archetypes) + demo catalog seeder;
unit/feature tests for schema relationships, inventory invariants, ULID/slugs, enums.
**Exit**: migrations run fresh on SQLite and MySQL (documented); inventory unit tests pass incl.
negative-stock rejection and ledger balance; models pass Larastan level 7; seeders idempotent.

### Phase 04 — Admin Dashboard and Product Management (XL)
**Deliverables**: admin layout + navigation; dashboard (catalog/customer/inventory KPIs real; order
KPIs arrive Phase 07/09 — visible only once data exists, no fake numbers); product CRUD for all six
types with specialized forms; multi-image upload/primary/reorder/delete; inventory adjust + ledger
view; product archive (soft delete) and restore? (archive covers delete); bulk actions; CSV
import/export jobs; card database CRUD (cards, printings, sets, archetypes, rarities, languages,
conditions, categories); card import (CSV/JSON upload with validation report, `CardImportSource`
contract); `activity_logs` + logger; policies/Form Requests; feature tests for admin catalog.
**Exit**: admin can create/edit/archive all product types and see accurate public-facing data in
DB; stock adjustments produce ledger rows; unauthorized users blocked; import/export tested;
images validated/re-encoded; tests + static analysis pass.

### Phase 05 — Public Storefront (XL)
**Deliverables**: store header/nav/search/cart-count/account menu/footer; homepage sections driven
by real data (`homepage_sections`, `banners`) — best sellers empty until orders exist (section hidden);
catalog pages (all + per type/accessory subtype); unified product detail; card detail with listings;
filters (all required facets), sorting (all 7), pagination (24); search results + suggestions + 
advanced search; static pages via `pages` (about/FAQ/shipping/returns/privacy/terms) + contact form
(`contact_messages`) + notification; SEO title/meta; empty states; accessibility on filters/cards.
**Exit**: catalog filters/sorting/pagination tests pass on seeded data; only active products appear
(active+0 stock visible as out of stock, draft/archived hidden); search covers card name/set/set
code/card number/product name/archetype/SKU; static/contact pages work; no dead buttons (cart/
wishlist actions not rendered until Phases 06–07 or rendered as disabled with real explanation? —
decision: not rendered in Phase 05); tests pass.

### Phase 06 — Shopping Cart and Wishlist (M)
**Deliverables**: carts/cart_items/wishlists/wishlist_items migrations + models; `CartManager`,
`CartCalculator`, cart actions; guest cart cookie + merge-on-login listener; cart page + header
count; `AddToCartButton`, `QuantitySelector`, `WishlistButton` wired; stock validation on add/update
(incl. max = stock, inactive product rejection); server-side price/subtotal recalculation; wishlist
page + toggle (auth); tests.
**Exit**: cart totals match DB prices; cannot add/update beyond stock; inactive/out-of-stock
products rejected; guest cart persists and merges on login; wishlist auth enforced; existing tests
green.

### Phase 07 — Checkout and Orders (XL)
**Deliverables**: addresses, shipping_methods, coupons(+scope pivots+usages), orders, order_items,
order_addresses, payments, shipments migrations/models; `CheckoutController` + `PlaceOrder` action
with transaction/locking/revalidation; shipping/tax/coupon calculators; `PaymentGateway` contract +
manual/COD gateways; order confirmation page; admin order list/detail/filter/search; status
transitions; payment recording; shipments/tracking; cancel (restock); refund (payment status +
optional restock policy); printable invoice/packing slip views; notifications (order confirmation,
status change, payment received) queued; `orders:expire-unpaid` command + schedule; tests incl.
snapshot immutability, reuse of stock on cancel, invalid transitions, authorization.
**Exit**: checkout creates valid pending/unpaid order with exact totals and stock decrement; stock
never negative; concurrent-style oversell test passes (MySQL documented); order snapshot unchanged
after product price/name edit; admin status/payment/tracking/cancel/refund flows tested; coupon and
shipping math tested; unauthorized/cross-user access denied; tests pass.

### Phase 08 — Customer Dashboard (M)
**Deliverables**: `/account` layout/nav; account dashboard (recent orders, defaults, wishlist count);
order history + detail + tracking (own orders only via `OrderPolicy`); profile edit (name/email/
phone; email change resets verification via existing flow); password change (reuses Fortify rules);
address book CRUD with default flags (transactional single-default rule); wishlist page; link to
existing `/settings/security` for 2FA/passkeys; tests.
**Exit**: customers see only their orders/addresses; address defaults enforced; profile/password
updates validated; guests redirected to login with intended URL; existing settings/teams tests pass.

### Phase 09 — Advanced Admin Features (XL)
**Deliverables**: customer list/search/detail/order history/account status (with login block +
middleware); coupon admin CRUD (scopes, limits, windows) + usage display; banner CRUD; homepage
section CRUD; pages CRUD (Markdown, publish); contact messages inbox; store settings page (general,
currency, tax, checkout, notifications, payment methods/instructions); shipping methods CRUD;
admin users CRUD + roles/permissions matrix (last-admin/system-role guards); activity log viewer +
filters; reports (sales over time chart, best sellers, sales by category/type, low stock,
inventory movements); full admin dashboard KPIs (revenue = paid/partially refunded net? define:
sum of paid amounts minus refunds on non-cancelled orders; document in TECHNICAL_NOTES); notifications
maturity; tests for every admin area and guard.
**Exit**: all admin management screens functional with real data; no fake stats; system-role/last-
admin protections tested; account deactivation blocks login/session; reports match seeded fixtures;
tests + static analysis pass.

### Phase 10 — Testing and Quality Assurance (L)
**Deliverables**: test coverage audit mapped to requirements; added missing unit/feature/API tests;
frontend component tests (Vitest + Testing Library) for `PriceDisplay`, badges, `ProductCard`,
`QuantitySelector`, `CartSummary`, filters query serialization; MySQL concurrency test documentation
(or automated when env available); responsive manual test matrix (mobile/tablet/desktop); accessibility
audit (labels, keyboard nav, focus, contrast, aria) and fixes; CI workflow verification; bug fixes.
**Exit**: all automated tests pass; critical paths covered (auth, catalog filters/search, cart,
checkout, inventory, orders, admin authorization); documented QA sign-off; no known Severity-1/2
defects.

### Phase 11 — Performance and Security (L)
**Deliverables**: query profiling on seeded large dataset (e.g. 5,000+ products / 10,000+ cards) and
N+1 elimination; `preventLazyLoading` non-production; index review + any added migrations; caching
(settings, homepage, navigation, static pages) with invalidation tests; image derivative/lazy-load
optimizations; security audit (validation coverage, policies, uploads, XSS/markdown, CSRF, rate
limits, headers, session config, dependency audit); custom error handling/log redaction; performance
test notes; fixes.
**Exit**: measured catalog/search/checkout page query counts/timings documented before/after;
security checklist signed off; rate limits and headers tested; no critical/high vulnerabilities
from dependency audit; tests pass.

### Phase 12 — Production Readiness (M)
**Deliverables**: production `.env.example` + config notes; build/caching commands (`npm run build`,
`config:cache`, `route:cache`, `view:cache`); MySQL deployment/migration plan and fresh-install
verification; queue worker + scheduler (supervisor/cron examples); storage link/permissions;
mail/SMTP; SSR decision/config; HTTPS/TrustProxies; logging/monitoring/health (`/up`); backup/restore
strategy and restore test; deployment runbook + rollback; final acceptance checklist mapping every
requirement to implementation/tests; seeded reference data procedure; admin bootstrap procedure.
**Exit**: fresh production-like install succeeds end-to-end using only documentation; full
`composer ci:check` + production build pass; owner acceptance checklist complete.

### Phase 15 — Admin Product Workflow Improvements (M)
**Deliverables**: `/admin/products` list displays product images; authorized admins can bulk-change
quantity and status for selected products with validated, auditable inventory changes; creating a
single-card product can create and associate a previously unknown archetype inline, without leaving
the form; validation, authorization, and feature tests cover the workflows.
**Exit**: bulk quantity changes use the inventory service and ledger, bulk status changes validate
each selected product, image previews reflect the actual product image, and newly entered archetypes
are persisted once and linked to the new card; failure cases do not leave partial writes; tests and
static analysis pass.

### Phase 16 — YGOPRODeck Card Catalog Import (L)
**Deliverables**: a protected lookup section in `/admin/products/create` for searching by partial card
name, YGOPRODeck card ID, or printing/set code; selectable results that stage card, printing, set,
archetype, and image data; English-normalized set-code API lookup while preserving the requested
local printing code and language; documented mapping from API set metadata to local `CardSet` and
`CardPrinting` fields, including explicit edition handling; final product submission creates/reuses
the local `Card` model and related catalog records from server-verified API data; images are
downloaded and processed into local storage; response caching, timeouts, rate-limit handling, and
mocked provider tests; existing-card alerts with allowed condition/language/edition variants and
exact duplicate listing rejection. Map
merchant-specific listing fields separately because the API does not provide local condition,
inventory, or store price.
**Exit**: an admin can find a card by each supported search mode and stage the available card/printing
fields without manual transcription. `LCKC-008` and `LCKC-FR008` search through the English code while
the created local printing retains the correct English/French code and language. Submitting a
single-card product creates or reuses the local card, printing, set, and reference records and links
the product correctly. An existing card shows an informational alert while alternate condition,
language, or edition listings remain allowed; an exact same-printing/same-condition duplicate is
rejected. API failure or malformed data leaves no partial catalog records; provider terms and source
attribution are documented; all checks pass.

### Phase 17 — Admin Product Identifiers and Defaults (S)
**Deliverables**: create-form buttons for server-generated unique SKUs and name-derived unique
slugs; editable identifier suggestions; a 50 DZD initial price; and a 1.65 g default for single-card
products backed by two-decimal weight storage. CSV import/export and request validation preserve
fractional grams.
**Exit**: identifier suggestions are unique across active and soft-deleted products, generated
slugs use the current product name, and existing server validation remains authoritative. New
single-card products default to 1.65 g and the exact value survives save/edit/import/export; the new
product form defaults to 50 DZD. Tests and required checks pass.

### Phase 18 — Admin Product Ownership and Owner Notifications (L)
**Deliverables**: nullable product owner assignment for the platform administrator; an owner-admin
role with explicit permissions and server-enforced access to only its assigned products; platform
admin-only access to products without an owner; immutable owner name/email snapshots on order items;
post-commit dashboard and email notifications grouped per owner and deduplicated per order; owner
name/email displayed on every admin order item. Ownership checks cover direct URLs, list/search,
selectors, images, imports/exports, bulk actions, and dashboard aggregates without changing public
store behavior.
**Exit**: added admins can manage their own products and cannot view or mutate other admins' or
platform-owned products through any surface. The platform administrator can manage all products and
assign/reassign ownership. A committed order sends one owner-scoped notification per owner, while
failed orders send none and retries do not duplicate messages. Admin order items retain and show the
owner identity from the time of purchase, including platform-owned items. Role, permission,
ownership, attribution, and notification tests and required checks pass.

### Phase 19 — Multilingual UI Translations (English, French, Arabic) (M)
**Deliverables**: supported-locale registry (`en`, `fr`, `ar`) with default/fallback and direction;
locale-resolution middleware, session guest persistence and `users.locale` account preference;
store default-locale setting; validated language-switch endpoint and switcher in public, admin,
and client account layouts; backend `lang/{en,fr,ar}` message catalogs and complete React
translation catalogs with a typed translator and English fallback; translated public storefront,
auth, cart/checkout, customer account, admin, error, notification/email, and print-view strings;
Arabic RTL document/layout support via logical utilities and mirrored directional icons;
locale-aware date/number/DZD formatting without changing stored values; key-parity and
localization tests.
**Exit**: all three locales are selectable and persist correctly for guests and users across every
panel; covered surfaces contain no hard-coded untranslated English or raw keys; Arabic renders
correctly right-to-left on mobile and desktop; localized backend/notification/print messages honor
the recipient/request locale; catalogs have parity; tests and required checks pass.

### Phase 21 — Shipping Regions, Delivery Type, and Pre‑Release Products (L)
**Deliverables**: admin‑configurable free‑shipping wilayas (new `shipping` settings group and reserved `free-shipping` method), a store origin wilaya for ZR quotes, required checkout `delivery_type` (`home_delivery`/`stopdesk`) with ZR stop‑desk selection and snapshot, and a `pre-release` product status with `release_date`, scheduled promotion to `Active`, and an admin order notification.
**Exit**: free‑shipping appears only for eligible wilayas and evaluates to a zero rate; origin changes invalidate cached ZR quotes; orders store delivery type/desk snapshot; pre‑release products are purchasable and promoted by a scheduled idempotent command; notification fires once per order containing pre‑release items; tests and required checks pass.
**Status**: Core paths implemented 2027-01-01. ZR desk sync and automated verification remain open; stop-desk stays unavailable until provider desk data is populated through a verified contract.

### Phase 22 — Yu-Gi-Oh Official Sets Sync (M)
**Deliverables**: idempotent `sets:sync-yugioh-official` command and monthly schedule; cached and bounded YGOPRODeck catalog requests; set metadata matching that preserves staff-entered values; validated set artwork processed into local WebP files; protected `/admin/card-sets/sync` endpoint and admin UI feedback.
**Exit**: mocked provider tests cover metadata, image storage/failure, repeat runs, and authorization; focused tests pass. Full suite, PHP/frontend checks, and build remain to be run.

### Phase 23 — OAuth Social Login System (M)
**Deliverables**: Google/Facebook/TikTok "Log in with" OAuth for customers; encrypted provider credentials (client ID/secret) at `/admin/settings/oauth`; server-side authorization URL, token exchange, and user-profile fetch; state/nonce on the authorization request and state validation on callback; idempotent account linking by provider subject ID then verified email; `customer` role only (no admin escalation); TikTok email completion with local email verification; "Continue with {provider}" buttons on login/registration; intended-URL validation honored; mocked HTTP tests only (no live provider calls).
**Exit**: admin can configure/enable/disable providers with encrypted credentials; provider buttons render and initiate flows; callback links/creates local accounts without duplicates; disabled/misconfigured providers degrade gracefully; no credential leakage; tests + static analysis + build pass.

### Phase 24 — Admin Order Creation (M)
**Deliverables**: `orders.create` permission added to custom RBAC and seeded to admin roles (not customer); `OrderPolicy@create` gate; `GET /admin/orders/create` and `POST /admin/orders` routes; admin order-create form (customer search, product/card search, line items with stock-validated quantities, address/coupon/tax/notes); local Wilaya/Baladiya selection and live ZR Express rate calculation by destination/delivery type; server recalculates the selected ZR rate before persisting through transactional `CreateOrder` (inventory locking, ledger, stock decrement, immutable snapshots); created order appears in admin order list and customer order history; 403 for unauthorized admins.
**Exit**: permission-gated create surface; stock/ledger/snapshot behavior verified; unauthorized admins blocked; inactive-customer and oversell rejections enforced; tests + static analysis + build pass.

### Phase 25 — Bulk Product Creation via YGOPRODeck (M)
**Deliverables**: "Bulk create" button on `/admin/products/create` linking to `/admin/products/bulk-create`; `products.bulk_create` permission + Form Request authorization gate (403 for unauthorized); dynamic rows UI (add/remove row) with printing-code, optional name, price, status, quantity, image URL inputs; one "Queue bulk create" submit; flexible printing-code parser (`SDK-EN009`, `SDK-009`, `SDK-FR009`) resolving card set, language, and edition via YGOPRODeck server-side (cached, timed out, retried); row defaults populated from provider with admin override; `bulk_product_batches` tracking + `BulkCreateProductsJob` queued execution with pending → processing → completed/failed status, errors, and created-product summaries; transactional bulk persist (resolve active Card/CardSet/CardPrinting, create Product with `YGO-` SKU/slug, set stock, process provider and row image URLs locally via `ImageProcessor`, duplicate listing guard); atomic rollback and per-batch/per-row errors on any failure; created products appear in `/admin/products`; recent-batch status UI; mocked HTTP tests only (no live YGOPRODeck calls).
**Exit**: permission-gated bulk page; flexible code resolution verified; queued batch status/results visible; transactional create with local images and rollback; no partial writes; affected tests + type/build checks pass (repository baseline failures recorded in Phase 25 `TESTING.md`). Revision 2027-01-02 fixed lowercase language lookup, printing-prefix matching, card status/metadata/images, row image URL persistence, and frontend error mapping; manual queue-worker/browser smoke remains open.

### Phase 26 — ZR Express Shipment Booking and Tracking (M)
**Deliverables**: verify and document the official booking endpoint, request/response schema, units, errors, state values, and duplicate/idempotency behavior before coding; add server-side booking and admin booking action on `/admin/orders/{order}` using existing `orders.manage` authorization and `ShipmentService`; derive immutable destination/delivery context from order snapshots and require explicit parcel inputs where data is absent; add admin track sync with a tested allowlist to local shipment states; define timestamp/regression semantics and safe recovery for provider acceptance followed by local persistence failure; mocked HTTP tests only.
**Exit**: contract gate satisfied or booking scope explicitly blocked; exactly one correctly linked local booking on success; safe duplicate/reconciliation behavior; unknown states cause no write; existing manual shipment and customer tracking remain covered; tests + static analysis + build pass.

### Phase 20 — Cart Checkout Button and Customer Panel Fixes (S)
**Deliverables**: primary `Proceed to checkout` CTA on the cart page (enabled for eligible carts,
disabled with explanation on blocking issues, hidden when empty, guest login return to checkout);
shared intended-URL validation across all custom Fortify auth responses so customers never land on
forbidden admin/restricted intended paths and admins keep allowed admin destinations; clean
unverified/inactive-account redirects instead of generic 403s; customer account access audit plus
the missing `account/addresses/edit` page; `/account/security` page with password/two-factor/passkey
management inside the store/account panel layout; updated customer links (account nav, profile,
storefront header, user menu) and customer redirects for legacy starter settings pages; removal of
starter UI links from customer-facing UI while preserving Teams/admin compatibility; regression
tests.
**Exit**: cart-to-checkout works for eligible carts and respects blocking issues; no verified
customer gets a 403 after login or from a forbidden intended URL, while admin landing/intended
redirects still work; unverified customers redirect to email verification rather than a generic
403; verified customers can access every account page including address edit and account security
under the customer panel shell; customer-visible links/pages no longer show starter
`AppLayout`/`SettingsLayout` UI; Teams/admin compatibility tests stay green; tests and required
checks pass.

## 6. Definition of Done (per phase)

- Scope in `PLAN.md` implemented; every `TASKS.md` item checked or explicitly deferred with reason.
- No fake implementations, placeholder buttons, or simulated backend behavior.
- Server-side validation, authorization and policies for all new write/read surfaces.
- Database changes migrated (up + down), indexed, documented in `DATABASE_DESIGN.md`.
- Automated tests added for logic, authorization, validation and key edge cases; all existing and
  new tests pass.
- `composer lint:check`, `composer types:check`, `npm run types:check`, `npm run check` pass
  (and `composer ci:check` from Phase 01).
- `TECHNICAL_NOTES.md`, `TESTING.md` results, `PROGRESS.md`, `DECISIONS.md` updated.
- Completion report delivered; approval received before starting next phase.

## 7. Change Control

Scope changes requested mid-phase are recorded in the phase's `TECHNICAL_NOTES.md` and, if they
affect architecture/schema/other phases, in `DECISIONS.md` and this roadmap before implementation.
Approved decisions are marked **Accepted** in `DECISIONS.md` with a date.
