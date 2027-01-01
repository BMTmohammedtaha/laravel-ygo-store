# Phase 21 – Task list

## Planning
- [x] Inspect current Phase 20 docs as template; review roadmap, progress, database, and ADR formats.
- [x] Verify relevant settings, product‑status, cart, checkout, order‑workflow, shipping, quoting, snapshot, notification, migration, seeder, and frontend code.
- [x] Fetch ZR documentation for rates, delivery types, hubs, and parcel creation; confirm public rate API lacks an origin parameter.
- [x] Confirm the working tree is clean and no Phase 21 documentation exists yet.
- [x] Document Phase 21 plan, acceptance criteria, technical notes, and testing approach.

## Implementation

### 1. Free‑shipping wilaya
- [ ] Add migration `2027_01_01_000001_add_free_shipping_wilayas.php` adding JSON column `free_wilaya_ids` (or a settings row) to `store_settings` and the `shipping` group.
- [ ] Seed/reserve `free-shipping` method in `ShippingMethodSeeder`: code `free-shipping`, `rate_cents = 0`, `free_over_cents = null`, `is_active = true`.
- [ ] Update `StoreSettingService` to validate/parse the JSON setting and expose it to the admin UI.
- [ ] Extend admin `settings/edit` form: new group `shipping`, field “Free‑shipping wilayas” (multi‑select of wilaya IDs) with validation.
- [ ] Modify `CheckoutController::show` and `PlaceOrderRequest` to:
  * Resolve destination baladiya/wilaya from shipping address.
  * Hide `free-shipping` method when destination not in the list.
  * Auto‑select it as default when eligible (if no method selected or previously selected becomes unavailable).
- [ ] Add partial reload logic in `resources/js/pages/storefront/checkout.tsx` on baladiya change to refresh method list.
- [ ] Add unit/feature test: eligible wilaya → `free-shipping` appears and auto‑selected; non‑eligible → hidden.

### 2. Store origin wilaya for ZR rates
- [ ] Add migration `2027_01_01_000002_add_store_origin_wilaya.php` adding `store_wilaya_id` setting.
- [ ] Update `ZRExpressShippingQuotes::rate()` to include `origin_wilaya_id` in the quote fingerprint; on change, invalidate the five‑minute session quote.
- [ ] Expose a read‑only endpoint (or reuse existing `/checkout` props with destination query) returning filtered shipping methods + desk list.
- [ ] Document the ZR API limitation: public rate endpoint does not accept origin; gate feature behind a verification flag in docs.

### 3. Delivery type & stop‑desk selection
- [ ] Add migration `2027_01_01_000003_add_delivery_type_and_stopdesk.php` adding:
  * `orders.delivery_type` enum (`home_delivery`, `stopdesk`) – nullable for legacy, required for new orders.
  * `orders.zr_stopdesk_snapshot` JSON (hub id, pickup‑point fields, wilaya/baladiya, active, synced_at).
- [ ] Update `OrderItemSnapshotBuilder` to also snapshot `product_status`, `release_date`, and (if pre‑release) the release date value.
- [ ] Extend checkout UI (`checkout.tsx`) to present `home_delivery` / `stopdesk` toggle; on change, fetch desk options via the new endpoint.
- [ ] Implement desk‑resolution algorithm:
  * One desk in selected baladiya → show/preselect.
  * Multiple desks in baladiya → multi‑select within baladiya.
  * None in baladiya → fall back to desks in selected wilaya.
  * None in wilaya → “stop‑desk unavailable”.
- [ ] Persist selected desk snapshot on order; validate desk/destination eligibility server‑side.
- [ ] Add acceptance test: desk list reflects chosen baladiya/wilaya; order persisted with correct `delivery_type` and snapshot.

### 4. Pre‑release product status & scheduling
- [ ] Add enum case `ProductStatus::PreRelease = 'pre-release'` to `app/Enums/ProductStatus.php`.
- [ ] Add migration `2027_01_01_000004_add_pre_release_to_products.php` adding `products.release_date` (date, nullable) and index `idx_products_on_release_date`.
- [ ] Update `Product` model: accessor `isPreRelease()`, `isPurchasable()` (returns true for `Active` OR `PreRelease`), `releaseDate()`.
- [ ] Adjust `AddToCart`, `UpdateCartItem`, `PlaceOrder` to treat `PreRelease` products like `Active` for visibility/purchasability but preserve scheduled activation.
- [ ] Create Artisan command `php artisan products:promote-pre-release` (daily schedule) that:
  * Finds products where `status = PreRelease && release_date <= now()`.
  * Updates status to `Active`.
  * Is idempotent (runs safely multiple times).
- [ ] Wire command into `routes/console.php` (alongside `carts:prune` and `orders:expire-unpaid`).
- [ ] When an order contains a pre‑release item, queue `SendProductOwnerOrderNotifications` (unique, ShouldQueue) with order + release‑date context; ensure it fires once per order.
- [ ] Add unit/feature tests:
  * Future‑dated product is `PreRelease` and purchasable.
  * Promotion command correctly moves status to `Active`.
  * Notification fires once per order.

### 5. Global docs updates
- [ ] Write `PLAN.md`, `TASKS.md`, `TECHNICAL_NOTES.md`, `TESTING.md` for Phase 21.
- [ ] Append Phase 21 line to `docs/DEVELOPMENT_ROADMAP.md`.
- [ ] Add Phase 21 status entry to `docs/PROGRESS.md` (planned, not implemented).
- [ ] Document new columns/indexes in `docs/DATABASE_DESIGN.md`.
- [ ] Record ADR‑029 in `docs/DECISIONS.md` summarising the four design decisions and open checks.

## Verification
- [ ] Run focused Phase 21 tests and the full PHP test suite.
- [ ] Run `composer lint:check`, `composer types:check`, `npm run types:check`, `npm run check`, and production build.
- [ ] Complete the manual acceptance checklist in `TESTING.md`.
