# Architecture & Product Decisions (ADR Log)

> Status legend: **Accepted** = approved by owner on 2026-12-30; **Verified** = observed fact
> about the starter (no decision needed). All ADRs below are Accepted unless marked.
> Update this file whenever a decision is approved, changed, or superseded. Reference ADR ids in
> phase `TECHNICAL_NOTES.md`.
>
> **Approval record (2026-12-30)**: Owner approved the architecture, database design, roadmap and
> ADR log, and resolved O-01…O-07 as recorded below.

## Resolved Questions (Owner-approved 2026-12-30)

| ID | Question | Decision |
|---|---|---|
| O-01 | Should checkout require login, or allow guest checkout? | **Require login** in v1 (guest cart merges on login). Guest checkout adds order-claiming/abuse complexity; revisit after launch. |
| O-02 | Keep the starter Teams feature and team dashboard? | **Keep Teams** routes, settings, invitations and dashboard for backward compatibility. Store pages live at `/account`; post-login landing follows O-05 (the starter `/{current_team}/dashboard` redirect is replaced; existing redirect tests updated in Phase 02). |
| O-03 | Custom lightweight RBAC vs `spatie/laravel-permission`? | **Custom tables** (`roles`, `permissions`, pivots) — small surface, no extra dependency; logic isolated in `User`/`Gate` so swapping is cheap. |
| O-04 | Image processing: add `intervention/image-laravel` or GD-only service? | **GD-only service** in Phase 04 (`ImageProcessor`) to avoid dependency; revisit if quality/format needs grow. |
| O-05 | Post-login/registration landing page for customers? | **Storefront (`/`)** for customers (intended URL still honored when present). Admins land on `/admin` once the admin dashboard exists (Phase 04); until then Phase 02 lands all authenticated users on the storefront. |
| O-06 | Inertia SSR in production? | **Disabled for v1 launch**; document the opt-in procedure (`npm run build:ssr`, SSR env, supervisor process) in Phase 12. |
| O-07 | Legal page content (shipping/returns/privacy/terms) | **Draft clearly-marked Markdown templates** (owner authorized drafting) for shipping, returns, privacy and terms pages, each flagged for store-owner/legal review; not legal advice. Seeded by `ContentSeeder` in Phase 05, editable in Phase 09 admin, reviewed in Phase 12. |

---

## ADR-001 — Keep the Inertia monolith; no separate API

- **Status**: Accepted
- **Context**: Starter is Laravel 13 + Inertia 3 + React 19 with session auth (Fortify) and no Sanctum.
  All required screens are first-party.
- **Decision**: Build the store as one Laravel app using Inertia responses; add JSON only for
  `GET /search/suggestions` and (if needed) small autocomplete endpoints. Do not add Sanctum or
  `/api/*` until an external client (mobile/POS/marketplace sync) is required.
- **Consequences**: Simple auth/CSRF, shared validation, fast delivery, Wayfinder typed routes.
  External API consumers later require adding Sanctum and versioned API routes.

## ADR-002 — Retain starter Teams for backward compatibility; store is global

- **Status**: Accepted
- **Context**: Starter ships a full Teams feature (personal team on registration, `{current_team}`
  dashboard, invitations, settings) with 96 existing tests. The store is single-vendor and not
  team-scoped.
- **Decision**: Do not remove or re-scope Teams; team routes, settings, invitations and dashboard
  remain available. Store models/routes are global (no `team_id`). Add a separate global RBAC
  layer for admin access. Per approved O-02/O-05, post-login/registration redirects change from
  `/{current_team}/dashboard` to the storefront `/` for customers (intended URL honored) and to
  `/admin` for admins once Phase 04 provides that route; existing auth/teams redirect tests are
  updated in Phase 02 to the approved landing behavior.
- **Consequences**: Some starter UI (team switcher) remains in the legacy `AppLayout`; storefront,
  account and admin use new layouts that never show team constructs. No store data leaks across
  teams because store tables are unscoped by design (single store). Team management stays reachable
  via explicit routes/settings; default navigation favors the storefront/account/admin surfaces.

## ADR-003 — Global RBAC using custom roles/permissions tables

- **Status**: Accepted
- **Context**: Admin panel requires roles/permissions and admin user management; no authorization
  package is installed. `TeamRole` is workspace-specific and must not gate store admin.
- **Decision**: Create `roles`, `permissions`, `permission_role`, `role_user`. Seed `admin`
  (system, all permissions) and `customer`. `Gate::before` grants everything to `admin` role;
  granular permissions support future staff roles. Admin routes use `can:admin.access` middleware;
  ownership protected by policies. Admin bootstrap via `php artisan store:create-admin`.
- **Consequences**: No dependency; permission checks consistent (`$user->can(...)`). UI for role/
  permission management arrives Phase 09. Protect against removing the last admin / system roles.

## ADR-004 — Money in integer minor units

- **Status**: Accepted
- **Context**: E-commerce totals must be exact and auditable; floating point causes rounding bugs
  and tax/discount drift.
- **Decision**: Store all prices/totals as integer cents (`*_cents`), currency code on orders/
  payments/carts, single store currency configurable in `store_settings` (default USD). Percentages
  use basis points. Frontend receives integers and formats with `Intl.NumberFormat`; PHP formatter
  for admin/print. Rounding rule: half-up to nearest cent at the point each component is computed
  (documented in `CouponService`/`TaxCalculator` tests).
- **Consequences**: Exact arithmetic and easy refund/discount math; admin inputs convert decimal
  strings to cents server-side; any third-party API needs conversion layer.

## ADR-005 — Unified `products` table + type-specific detail tables

- **Status**: Accepted
- **Context**: Seven product families share pricing/stock/images/status but have distinct attributes.
  Requirements demand multiple sellable listings of the same card.
- **Decision**: One `products` row per sellable SKU with `type` enum and shared fields
  (price, original price, stock, SKU, status, category, images). Type-specific 1:1 detail tables
  (`product_single_details`, `decks`, `product_set_details`, `sealed_product_details`,
  `lot_details`, `accessory_details`). For singles, `product_single_details` references
  `card_printing_id` + `condition_id`; multiple listings of one card = multiple products pointing
  at different printings/conditions.
- **Consequences**: Simple cart/order/search/listing reuse; type-specific validation in actions/
  Form Requests; a product's detail row must always match its type (enforced in code). No generic
  `product_variants` table — variants are separate products with distinct SKUs.

## ADR-006 — Normalized card database

- **Status**: Accepted
- **Context**: Cards are printed many times across sets with different rarities, languages and
  editions; conditions apply to individual copies being sold.
- **Decision**: `cards` (canonical card identity/attributes), `card_sets`, `card_printings`
  (card + set + card number + rarity + language + edition + set code), `archetypes`, `card_rarities`,
  `languages`, `card_conditions` reference tables. Card images live on `cards` (with optional
  printing-specific override). Card detail page shows all active listings grouped by printing.
- **Consequences**: Rich filtering, clean imports, accurate set/card-number search. Card import
  must deduplicate sets/archetypes/printings; admin CRUD covers reference tables.

## ADR-007 — Inventory ledger with row-locked transactional updates

- **Status**: Accepted
- **Context**: Overselling and untraceable stock edits are the highest-risk e-commerce failures.
- **Decision**: Stock lives in `products.stock_quantity`. Every change — initial creation, import,
  admin adjustment, sale, cancellation, return, damage — goes through `InventoryService` and writes
  an `inventory_movements` row in the same transaction. Checkout locks product rows
  (`lockForUpdate`, deterministic order) and re-validates stock before decrement; DB unsigned
  column + service guard prevent negatives. Low-stock notifications fire when crossing threshold.
- **Consequences**: Full audit trail and reliable stock; every stock-changing feature must use the
  service (review checklist item). SQLite ignores row locks so concurrency proof runs on MySQL in
  Phase 10; service still guards invariants on both.

## ADR-008 — Orders are immutable snapshots; checkout never marks paid

- **Status**: Accepted
- **Context**: Products/prices/addresses change; order history must remain accurate. Manual payment
  methods in v1 must not pretend payment succeeded.
- **Decision**: Orders store item snapshots (`product_name`, `sku`, `product_type`,
  `unit_price_cents`, `product_snapshot` JSON), address snapshots (`order_addresses`), shipping
  method name/cost, coupon code/type/value, and all totals. `order_items.product_id` is nullable
  `nullOnDelete`; products are archived (soft-deleted) rather than hard-deleted. Checkout creates
  order with `status=pending`, `payment_status=pending`, and a pending `payments` row; only explicit
  admin action (or future verified gateway callback) marks paid/refunded. Status changes use
  `OrderStatusService` with an allowed-transition map; cancellation restocks via inventory ledger.
- **Consequences**: Reliable history and reporting; no product hard deletes; admin UI must expose
  explicit payment recording and state transitions; concurrency and idempotency guards required
  (e.g. payment already paid, order already cancelled).

## ADR-009 — DB-backed carts with guest token and merge on login

- **Status**: Accepted
- **Context**: Guests should be able to build a cart; customers expect persistence across devices.
- **Decision**: `carts` (user_id unique nullable, token unique nullable for guests) + `cart_items`.
  Guest cart identified by encrypted `cart_token` cookie; on login, `MergeGuestCartOnLogin` listener
  merges quantities (clamped to stock) into the user cart and deletes the guest cart. Prices are
  always read from `products`; `cart_items.unit_price_cents` is informational only. Checkout
  requires authentication (O-01) and re-validates everything.
- **Consequences**: Persistent carts without session bloat; cookie/token handling and merge logic
  need tests; wishlist remains auth-only.

## ADR-010 — Custom SQL search service (no Scout)

- **Status**: Accepted
- **Context**: Search must cover card names, set names/codes, card numbers, product names,
  archetypes, SKUs with suggestions; no search engine is installed and SQLite tests must pass.
- **Decision**: `SearchService` uses query-builder `LIKE` on normalized lowercase `search_name`
  columns and indexed reference fields, with relevance ordering and type grouping. Suggestions use
  a small JSON endpoint with debounce + rate limit. Optional MySQL FULLTEXT index guarded by driver
  check in Phase 11 if profiling justifies. No Scout/external engine.
- **Consequences**: Works on SQLite/MySQL with zero infra; very large datasets (>100k cards) may
  later need FULLTEXT/Meilisearch adapter behind `SearchService`.

## ADR-011 — GD-based image processing on public disk

- **Status**: Accepted
- **Context**: Product/card/banner images need validation, resizing, thumbnails and safe storage;
  no image package is installed; GD extension is available.
- **Decision**: Store uploads on Laravel `public` disk under domain folders; validate mime/size/
  dimensions; re-encode via GD into WebP (plus thumbnail), randomized filenames, EXIF stripped,
  DB stores path/width/height/alt/sort/primary. Card imports may reference external image URLs but
  never require fetching them. `php artisan storage:link` required.
- **Consequences**: No dependency, safe uploads, smaller images; GD quality/format capabilities are
  sufficient for v1; large uploads processed synchronously (revisit queueing in Phase 11).

## ADR-012 — Three layouts and `/admin` + `/account` prefixes

- **Status**: Accepted
- **Context**: Starter layouts are app-sidebar/settings/auth oriented. Store needs storefront,
  customer account, and admin experiences; existing pages must keep working.
- **Decision**: Add `StoreLayout` (store header/search/cart/account/footer), `AccountLayout`
  (store shell + account nav), `AdminLayout` (admin sidebar/topbar). Routes: public storefront at
  root paths, customer panel under `/account` (auth), admin under `/admin` (auth+verified+admin).
  Existing `/`, `/{current_team}/dashboard`, `/settings/*`, auth and teams routes remain.
- **Consequences**: Clear separation and navigation; `app.tsx` layout resolver grows by page-prefix
  cases; breadcrumbs per layout.

## ADR-013 — Shipping/tax/coupon rules for v1

- **Status**: Accepted
- **Context**: Requirements demand shipping calculation, discounts and tax configuration without
  overbuilding an ERP.
- **Decision**: Shipping methods table with flat rate and optional free-over-threshold (merchandise
  subtotal after discounts); one selected method snapshotted on order. Single configurable tax rate
  (`tax.rate_bps`) with include/exclude flag and optional shipping tax. Coupons support fixed/
  percentage, min order, max discount, global/per-user limits, date window, and scope
  all/products/categories; applied/validated server-side at checkout, usage recorded; discount
  applied at order level. Coupon admin CRUD is completed in Phase 09; engine/table land Phase 07.
- **Consequences**: Sufficient for launch; weight-based shipping, tiered tax, per-line discounts
  deferred. Rounding and free-threshold semantics defined in tests.

## ADR-014 — PHPUnit + tests independent of built assets

- **Status**: Accepted
- **Context**: Starter uses PHPUnit 12 (not Pest); feature tests fail in a fresh checkout because
  `@vite` requires `public/build/manifest.json` and `node_modules` is absent.
- **Decision**: Keep PHPUnit; add `$this->withoutVite()` to `Tests\TestCase::setUp()` and keep
  `assertInertia` page existence assertions. Factories for all domain models. Frontend component
  tests (Vitest + Testing Library) added in Phase 10 for critical components only. CI runs
  `npm ci`, `npm run build`, `composer ci:check` (lint, Larastan, tests).
- **Consequences**: Tests pass without frontend build; build is still verified in CI and Phase 12;
  one extra test dependency group (vitest/jsdom/testing-library) in Phase 10.

## ADR-015 — Queues, events and scheduler on database driver

- **Status**: Accepted
- **Context**: Notifications, imports/exports and maintenance tasks should not block requests;
  production infra is unknown; database queue is already configured.
- **Decision**: Use Laravel events/listeners for order/payment/stock notifications and activity
  logging; queued jobs for CSV import/export, bulk updates and notifications (database queue).
  Commands: `orders:expire-unpaid` (auto-cancel + restock after configured hours),
  `carts:prune`, optional `activity:prune`; registered in scheduler. Tests use `sync` queue and
  `Notification::fake()`.
- **Consequences**: Production requires `queue:work` and cron `schedule:run` (documented Phase 12);
  import UI must show queued/failed status (job records) rather than fake synchronous success.

## ADR-016 — SSR disabled for v1 launch unless operated

- **Status**: Accepted
- **Context**: `config/inertia.php` enables SSR (`http://127.0.0.1:13714`) and `build:ssr` exists,
  but no Node SSR process is part of the deployment target.
- **Decision**: Keep client-side Inertia rendering for v1; in Phase 12 make SSR configurable via
  env and default disabled in production unless a Node SSR service is deployed and monitored.
  Do not rely on SSR-only APIs in pages.
- **Consequences**: Simpler PHP-only deployment; SEO relies on meta/structured data and fast
  client rendering (acceptable for v1; revisit with SSR/SSG later).

## ADR-017 — MySQL 8+ production, SQLite local/tests, ULID business keys

- **Status**: Accepted
- **Context**: Local `.env` uses SQLite; requirements name MySQL; SQLite lacks some features but
  makes tests fast.
- **Decision**: Production MySQL 8+ (`utf8mb4_unicode_ci`, InnoDB); SQLite for local dev and
  PHPUnit `:memory:`. Bigint PKs for FKs + `ulid` unique columns for public URLs
  (`products`, `orders`, `carts`, `payments`, `cards`), `slug` for sets/cards/pages. Migrations
  and queries must be portable; MySQL-only features require driver guards.
- **Consequences**: Fast tests, stable API-safe URLs, no ID enumeration; DB-specific behavior
  (locking, fulltext, collation) verified separately on MySQL in Phases 10/12.

## ADR-018 — Product lifecycle and availability semantics

- **Status**: Accepted
- **Context**: Required status list includes "Out of Stock", but storing it creates sync bugs when
  stock changes.
- **Decision**: Persist `status` = `draft | active | archived`; derive availability from stock
  (`out_of_stock` when 0, `low_stock` when ≤ threshold, else `in_stock`). Admin list exposes a
  combined status filter where "Out of Stock" = active + stock 0 and displays an OutOfStock badge.
  Only `active` products with stock > 0 are purchasable; active + 0 stock remain visible on
  storefront as "Out of Stock" (not purchasable) for SEO/back-in-stock interest unless archived.
- **Consequences**: No status desync; admin mental model "Active + stock 0 = Out of Stock" is shown
  explicitly in UI; backorders are not supported in v1.

## ADR-019 — Invoices and packing slips as print-optimized HTML

- **Status**: Accepted
- **Context**: Admin must print invoices and packing slips; adding a PDF library is an extra
  dependency and font/rendering risk.
- **Decision**: Render dedicated print views (Blade or Inertia print page) containing order/
  company/address/item snapshots and trigger browser print via `window.print()`; print CSS hides
  admin chrome. PDF export can be added later without data changes.
- **Consequences**: Zero dependency, always in sync with order snapshot; admins use browser
  "Save as PDF" if needed. If automated email PDFs are required later, revisit with a PDF package.

## ADR-020 — Single store currency and English storefront for v1

- **Status**: Accepted (UI localization clause revised by ADR-027)
- **Context**: Requirements mention currency settings; card languages are product data.
- **Decision**: One configurable store currency (`store_settings.currency.*`, default USD) with no
  conversion; UI is English; card languages/conditions/rarities are data rows. Multi-currency and
  UI localization are deferred.
- **Consequences**: Simpler pricing/accounting/reporting; changing currency later requires data
  migration/re-pricing strategy; `currency` column on orders/payments/carts preserves history if
  expanded.

## ADR-021 — Product import/export and card import architecture

- **Status**: Accepted
- **Context**: Admins must import/export/bulk-update products and manage a card database; external
  card APIs may or may not be available.
- **Decision**: CSV import/export for products (header mapping, row validation, queued job with
  per-row error report, upsert by SKU). Card import uses a `CardImportSource` contract with a
  CSV/JSON upload implementation (`CsvCardImportSource`); an external API adapter may implement the
  contract later (rate-limited, explicit admin trigger). No live external calls in v1.
- **Consequences**: Works offline; import failures are diagnosable; external datasets need mapping
  to `cards`/`card_sets`/`card_printings` fields, and image licensing remains operator's duty.

## ADR-022 — Account status and admin safety rails

- **Status**: Accepted
- **Context**: Customer management requires account status; admin users/roles need protection
  against lockout.
- **Decision**: `users.is_active` (default true); inactive users are logged out/blocked by
  middleware and login callback. System roles (`admin`, `customer`) cannot be deleted/renamed;
  deleting/demoting the last active admin is blocked; admin actions on users/roles/settings/refunds
  are recorded in `activity_logs`.
- **Consequences**: Safe administration; edge-case tests required in Phase 09; passkey login also
  checks `is_active` (middleware after authentication covers it).

## ADR-023 — Cart/checkout coupon API surface

- **Status**: Accepted
- **Context**: Coupons are mentioned in cart and checkout; coupon administration is a later phase.
- **Decision**: Cart stores items only; coupon application happens in checkout (`POST/DELETE
  /checkout/coupon`), persisted in session/checkout state and re-validated on order placement.
  Cart page shows message directing coupon entry to checkout (or displays applied coupon once in
  checkout). `coupons`/`coupon_usages` tables and `CouponService` are created in Phase 07; full
  admin CRUD/advanced restrictions UI in Phase 09.
- **Consequences**: Avoids premature admin UI; checkout totals remain authoritative; tests cover
  valid/invalid/expired/limit-reached coupons and tampering.

## ADR-024 — Pending purchase hold lifecycle

- **Status**: Accepted (implemented 2026-12-30, ahead of phase order)
- **Context**: A purchased card must not remain publicly available while an order awaits admin
  approval, but stock should not be decremented until the sale is confirmed. The existing
  `cards` table had no lifecycle status, and `ProductStatus` had no pending-purchase state.
- **Decision**: Add `cards.status` (`active`, `pending_purchase`, `archived`; default `active`)
  and `ProductStatus::PendingPurchase`. Checkout creates the order as `pending` without changing
  stock, sets purchased products and their linked cards to `pending_purchase`, and public scopes
  only expose active products and cards (a product whose linked card is not `active` is hidden).
  Admin approval transitions `pending -> confirmed`, decrements stock through `InventoryService`
  (`sale`), and restores product/card availability only when no other pending order references
  them. Admin cancellation of a pending order restores availability without a stock movement;
  cancelling a confirmed order restocks through `InventoryService` (`cancellation`) and restores
  availability. Repeated transitions are rejected with `InvalidOrderTransitionException`.
- **Consequences**: Requires admin resolution before a held card becomes public again; stock is
  reserved by pending order items and validated at checkout and approval; checkout blocks a second
  purchase while the first is pending. Lifecycle is covered by
  `tests/Feature/PendingPurchaseLifecycleTest.php` (9 tests).

## ADR-025 — Phase 09 administration safeguards and reporting definitions

- **Status**: Accepted (implemented 2026-12-31)
- **Decision**: Staff/customer scope is determined by the `admin.access` permission, not a role
  name. The system `admin` and `customer` roles cannot be renamed or deleted; admin permissions
  are locked. Non-admin actors cannot edit users holding the admin role or grant/remove that role.
  Self-deactivation/deletion and removal/deletion of the last active admin are blocked. Staff
  created by an administrator are verified; changing a staff email clears verification and sends
  a new verification notification.
- **Decision**: Inactive users cannot authenticate, and an existing session is ended on the next
  authenticated request with the remember token rotated.
- **Decision**: Net revenue is paid, partially refunded, and refunded payment amounts less
  refunded amounts, on non-cancelled orders, attributed to `orders.placed_at`. Sales-report order
  counts include all non-cancelled orders regardless of payment state.
- **Consequences**: Dashboard and reports use the same revenue definition. Current product
  category is used for category reporting; missing/deleted products are Uncategorized. Automated
  guard and report coverage is in the Phase 09 test suite.

## ADR-026 — Product ownership and purchase attribution

- **Status**: Accepted (Phase 18 plan, 2026-12-31)
- **Context**: Added admin users need isolated product catalogs and purchase alerts, while the
  platform administrator must retain control over all products. Order items need stable owner
  identity even if a product is reassigned later.
- **Decision**: Add nullable `products.owner_id`; a null owner is platform-owned and accessible
  only to the global platform administrator. Added owner-admin users can view/manage only their own
  products, while the global `admin` role retains all permissions. Snapshot owner name/email on
  order items at purchase time. Notify each affected owner after order commit through persistent
  dashboard notification and email, grouped and idempotent per order-owner pair. Route
  platform-owned item notifications to the configured primary admin recipient.
- **Consequences**: Every product admin surface requires row-level authorization, including
  indirect lookup, export, image, bulk, and dashboard paths. Order data for an owner must be
  restricted to that owner's items; snapshots and notification retries require explicit tests.

## ADR-027 — Multilingual UI with English, French, and Arabic

- **Status**: Accepted; initial implementation in progress (2027-01-01)
- **Context**: The storefront ships an English-only UI (ADR-020 deferred UI localization), but the
  store needs public, admin, and customer account interfaces in English, French, and Arabic,
  including right-to-left support for Arabic.
- **Decision**: Support three UI locales — English (default/fallback, LTR), French (LTR), and
  Arabic (RTL). Resolve the active locale as user preference → session → store default setting →
  English. Persist guests in session and users in `users.locale`; expose a validated language
  switcher in public, admin, and account layouts. Use Laravel's native backend localization and
  typed frontend translation catalogs with matching key coverage and English fallback. Render
  `<html lang>`/`dir` server-side and implement RTL with logical layout utilities and mirrored
  directional icons. Localize UI chrome, messages, notifications/emails, and print views; do not
  translate catalog/user content or add locale-prefixed URLs. Keep the single DZD currency and
  presentation-only localized formatting.
- **Consequences**: Revises the English-only UI clause of ADR-020 while retaining the
  single-currency decision. Adds a locale preference column and middleware plus translation
  catalog maintenance; new UI strings must be added to all three locales or fall back to English.
  Arabic requires ongoing RTL layout review for new components. Automated key-parity and localized
  rendering tests become required quality gates.

## ADR-028 — ZR Express territory mapping and rate fallback

- **Status**: Accepted (implemented 2027-01-01)
- **Context**: ZR Express exposes 58 wilayas and 1541 communes while the local dataset has 69
  wilayas and 1541 baladiyas. Only 22 local communes have a direct provider rate; many direct
  commune lookups return 404 even though the parent wilaya has a valid home-delivery rate. The
  previous checkout also required a manual quote and could not tell whether a cached quote matched
  the selected destination.
- **Decision**: Store the provider parent territory on `baladiyas.zr_parent_territory_id` during
  sync. Sync follows provider pagination, maps renamed wilaya aliases (`El M'Ghair` → `El Meghaier`,
  `El Meniaa` → `El Menia`), matches communes by provider parent + normalized French/Arabic name,
  then by a unique normalized French/Arabic name when unambiguous, rejects duplicate remote
  mappings, and clears/repopulates mappings transactionally. Quotes try deduplicated candidates in
  order: direct commune territory, provider parent territory, local wilaya territory. The first
  valid `home` delivery price wins; a missing mapping avoids provider calls, and every quote
  attempt clears the previous session quote before resolving. Session quotes bind user, cart,
  shipping method, destination baladiya, DZD currency, amount, and five-minute expiry; checkout
  and order placement only activate a quote whose baladiya matches the selected destination.
  Checkout calculates quotes automatically after destination selection (debounced) with a manual
  retry button and explicit error feedback.
- **Consequences**: Mapped destinations can use the provider parent or wilaya fallback instead of
  failing when a commune lacks its own rate. Provider coverage changes require a territory resync;
  if a provider parent is removed, quotes fall back to the local wilaya mapping when present.
Checkout must pass destination context through quote redirects and props, and stale or mismatched
quotes are rejected at order placement. Covered by `tests/Feature/ZRExpressCheckoutTest.php` and
`tests/frontend/checkout-zr-express.test.tsx`.

## ADR-029 — Shipping regions, delivery type, stop-desk selection, and pre-release products

- **Status**: Accepted (core implementation, 2027-01-01; provider desk sync remains open)
- **Context**: The store lacks admin-configurable free-shipping regions and an origin wilaya for
  ZR rate quotes. Checkout does not expose a `delivery_type` or stop-desk selection, and products
  have no pre-release status with scheduled activation or owner notification.
- **Decision**:
  - Free shipping: add `shipping.free_wilaya_ids` JSON setting; reserve a `free-shipping` method
    (`rate_cents=0`) shown only when the selected destination wilaya is in that list; auto-select
    it only when no method is selected or the current method becomes unavailable.
  - Origin wilaya: add `shipping.store_wilaya_id`; use it locally in ZR quote fingerprinting
    (not sent to the provider) and invalidate the session quote when it changes. The public ZR
    rate API accepts destination only; origin support remains a verification gate.
  - Delivery type: add `orders.delivery_type` (`home_delivery`/`stopdesk`) and
    `orders.zr_stopdesk_snapshot` JSON; map `home_delivery`→ZR `home`, `stopdesk`→ZR
    `pickup-point`; resolve desks per baladiya/wilaya and persist an immutable snapshot.
  - Pre-release: add `ProductStatus::PreRelease` and `products.release_date`; make pre-release
    products publicly visible/purchasable; run an idempotent scheduled command
    `products:promote-pre-release` (`PreRelease → Active` when `release_date <= now()`); queue
    one idempotent `SendProductOwnerOrderNotifications` job per order containing pre-release items.
- **Consequences**: Adds settings group `shipping`, new order/delivery columns, new product
  column/index, new ZR desks table, scheduled command, new quote fingerprint logic, and new
  notification path. Active-only integration points (cart add/update, checkout, wishlist,
  storefront) must accept `PreRelease` as purchasable. The existing settings key/value table stores
  shipping configuration. The provider rate API remains destination-only. The local `zr_desks`
  registry is validated at checkout, but stop-desk remains unavailable until a verified provider
  hub-sync contract populates it. Automated regression and quality checks remain pending.

## ADR-030 — Queued bulk product creation with batch tracking

- **Status**: Accepted (implemented 2027-01-02)
- **Context**: The initial Phase 25 bulk product creation ran synchronously inside the HTTP request
  and failed for real submissions because language lookup was case-sensitive against seeded
  lowercase `languages.code` values (`en`, `fr`, ...). Provider lookups and image downloads can also
  be slow, and long-running batches need visible progress and reproducible failure details without
  partial product writes.
- **Decision**:
  - Keep the admin bulk page at `GET/POST /admin/products/bulk-create`, gated by
    `products.bulk_create`. `POST` validates rows with `ProductBulkCreateRequest`, creates a
    `BulkProductBatch` (`pending`, submitted rows, total rows, owner), dispatches
    `BulkCreateProductsJob($batch->id)`, and redirects back to the bulk page with queued feedback.
  - `BulkCreateProductsJob` (`$tries = 1`, `$timeout = 1800`) marks the batch `processing`, resolves
    printing codes via YGOPRODeck server-side, and persists all products in one database transaction.
    It records `completed` with created/failed counts, created-product summaries (`row`, `ulid`,
    `name`, `sku`), and timestamps, or `failed` with validation/general errors and zero created rows.
    Failures are logged via activity logging.
  - Printing-code resolution requires the parsed set prefix and card number to match the provider
    response; language lookup is case-insensitive with an `en` fallback. Cards are created/updated
    active with full provider metadata and locally processed images. Provider card images and row
    `image_url` values are stored locally (no hotlinking), duplicate single-card listings are
    rejected, prices use exact cents parsing, and SKUs use collision-safe `YGO-` values.
  - `bulk_product_batches` stores batch state, submitted rows, errors, and created-product summaries;
    the bulk page lists the submitting user's latest 10 batches with manual status refresh. Batch
    owner deletion nulls `user_id` and causes the job to fail gracefully. Global admins create
    unowned products; product-owner admins own created products.
  - Tests use `sync` queue and mocked YGOPRODeck/image HTTP only; local/production database queues
    require `php artisan queue:work`. Frontend errors use Inertia page props with 0-based
    `rows.{index}.{field}` keys.
- **Consequences**: Adds the additive `bulk_product_batches` table and a production worker
  requirement for bulk processing. Batch status is eventually consistent until refreshed or the
  page is reloaded; failed batches remain recorded for diagnosis. Single-attempt jobs avoid duplicate
  processing, while existing duplicate-listing guards protect against repeated catalog writes.
