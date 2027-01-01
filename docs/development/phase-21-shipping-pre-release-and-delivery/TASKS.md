# Phase 21 – Task list

## Planning
- [x] Inspect current Phase 20 docs as template; review roadmap, progress, database, and ADR formats.
- [x] Verify relevant settings, product‑status, cart, checkout, order‑workflow, shipping, quoting, snapshot, notification, migration, seeder, and frontend code.
- [x] Fetch ZR documentation for rates, delivery types, hubs, and parcel creation; confirm public rate API lacks an origin parameter.
- [x] Confirm the working tree is clean and no Phase 21 documentation exists yet.
- [x] Document Phase 21 plan, acceptance criteria, technical notes, and testing approach.

## Implementation

### 1. Free‑shipping wilaya
- [x] Add the `shipping.free_wilaya_ids` JSON setting and `shipping.store_wilaya_id` integer setting using the existing key/value settings store.
- [x] Seed/reserve `free-shipping` method in `ShippingMethodSeeder`.
- [x] Extend admin settings with validated multi-select free wilayas and a store origin wilaya selector.
- [x] Modify checkout and order placement to:
  * Resolve destination baladiya/wilaya from shipping address.
  * Hide `free-shipping` method when destination not in the list.
  * Auto‑select it as default when eligible (if no method selected or previously selected becomes unavailable).
- [x] Add partial reload logic on baladiya/address changes to refresh method list and desk options.
- [ ] Add unit/feature test: eligible wilaya → `free-shipping` appears and auto‑selected; non‑eligible → hidden.

### 2. Store origin wilaya for ZR rates
- [ ] Add migration `2027_01_01_000002_add_store_origin_wilaya.php` adding `store_wilaya_id` setting.
- [x] Include `origin_wilaya_id` in the session quote context and invalidate quotes after origin changes.
- [x] Reuse checkout partial props to return destination-specific methods and available local desks.
- [ ] Document the ZR API limitation: public rate endpoint does not accept origin; gate feature behind a verification flag in docs.

### 3. Delivery type & stop‑desk selection
- [x] Add nullable legacy-compatible `orders.delivery_type` and `orders.zr_stopdesk_snapshot` columns.
  * `orders.delivery_type` enum (`home_delivery`, `stopdesk`) – nullable for legacy, required for new orders.
  * `orders.zr_stopdesk_snapshot` JSON (hub id, pickup‑point fields, wilaya/baladiya, active, synced_at).
- [x] Snapshot product status and product release date on each order item.
- [x] Extend checkout with home/stop desk choices and a destination-matched desk selector.
- [ ] Implement desk‑resolution algorithm:
  * One desk in selected baladiya → show/preselect.
  * Multiple desks in baladiya → multi‑select within baladiya.
  * None in baladiya → fall back to desks in selected wilaya.
  * None in wilaya → “stop‑desk unavailable”.
- [x] Persist selected desk snapshot on order and validate desk/destination eligibility server-side.
- [ ] Add acceptance test: desk list reflects chosen baladiya/wilaya; order persisted with correct `delivery_type` and snapshot.

### 4. Pre‑release product status & scheduling
- [x] Add `ProductStatus::PreRelease` and public visibility/purchasability support.
- [x] Add `products.release_date` and index `idx_products_on_release_date`.
- [x] Add product pre-release/purchasability helpers and an admin release-date field.
- [ ] Adjust `AddToCart`, `UpdateCartItem`, `PlaceOrder` to treat `PreRelease` products like `Active` for visibility/purchasability but preserve scheduled activation.
- [x] Create idempotent command `php artisan products:promote-pre-release` and daily schedule.
  * Finds products where `status = PreRelease && release_date <= now()`.
  * Updates status to `Active`.
  * Is idempotent (runs safely multiple times).
- [x] Wire command into `routes/console.php`.
- [ ] When an order contains a pre‑release item, queue `SendProductOwnerOrderNotifications` (unique, ShouldQueue) with order + release‑date context; ensure it fires once per order.
- [ ] Add unit/feature tests:
  * Future‑dated product is `PreRelease` and purchasable.
  * Promotion command correctly moves status to `Active`.
  * Notification fires once per order.

### 5. Global docs updates
- [x] Update Phase 21 docs, roadmap, progress, database design, and ADR‑029.

### Deferred integration
- [ ] Implement verified ZR Express pickup-point/hub synchronization. The repository contains no provider hub client or desk import contract; stop desk remains unavailable until trusted `zr_desks` records are populated. Provider endpoints and payloads must be confirmed before adding a sync path.
- [ ] Add and run the Phase 21 automated regression tests and required PHP/frontend quality gates.

## Verification
- [ ] Run focused Phase 21 tests and the full PHP test suite.
- [ ] Run `composer lint:check`, `composer types:check`, `npm run types:check`, `npm run check`, and production build.
- [ ] Complete the manual acceptance checklist in `TESTING.md`.
