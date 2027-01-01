# Phase 21 – Technical Notes

## Investigation findings (existing behavior)

### Free‑shipping / shipping methods
- `app/Services/Content/StoreSettingService.php` groups: `general`, `currency`, `tax`, `checkout`, `notifications`, `payments`, `zr_express`. No `shipping` group exists yet.
- `database/seeders/ShippingMethodSeeder.php` seeds `standard`, `express`, `zr-express`.
- Checkout shipping methods are returned to the frontend by `CheckoutController::show`; the method list is global and not destination‑scoped.
- Destination baladiya/wilaya is resolved from the shipping address (or new shipping input). `addresses.baladiya_id` exists; `order_addresses` does not snapshot the baladiya.

### ZR rate API limitation
- Public API: `GET /api/v1/delivery-pricing/rates/{toTerritoryId}` accepts **only** the destination territory.
- Docs confirm delivery types `home`, `pickup-point`, `return`; create‑parcel accepts `home` or `pickup-point`.
- Hub search API exists and exposes pickup‑point data.
- Current `ZRExpressShippingQuotes` always uses the `home` delivery type; tries candidates: direct baladiya `zr_territory_id` → `zr_parent_territory_id` → wilaya `zr_territory_id`.
- Quotes are session‑bound (5 min), bound to user, cart, shipping method, destination baladiya, DZD currency, and amount. A 350 ms debounce in the frontend auto‑quotes on destination change.

### Product status & purchase hold
- `app/Enums/ProductStatus.php` cases: `Draft`, `Active`, `PendingPurchase`, `Archived`. Only `Active` is publicly visible/purchasable.
- `PlaceOrder` decrements stock inside its transaction and sets `Active` products to `PendingPurchase`; `OrderWorkflow::confirm` restores availability without extra decrement; cancel restores stock.
- `OrderItemSnapshotBuilder` snapshots product type/image/details but not status or release date.
- Many Active‑only checks exist: `AddToCart`, `UpdateCartItem`, `PlaceOrder`, `WishlistController`, `StorefrontController`, storefront `ProductController`.
- `release_date` already exists on `sealed_product_details` and `card_sets`, not on `products`.
- Application timezone is UTC (`config/app.php`).

### Pre‑release interaction with purchase hold
- `PreRelease` products must be treated like `Active` for cart addition, order creation, and stock decrement, but must **not** be hidden during `PendingPurchase` if the product is still pre‑release. The promotion command is the only thing that moves `PreRelease → Active`; it does not touch stock.

## Design decisions (Phase 21)

### Free‑shipping wilayas
- Setting: `shipping.free_wilaya_ids` stored as JSON array of wilaya IDs (validated against the `wilayas` table).
- Reserved method: code `free-shipping`, `rate_cents = 0`, `free_over_cents = null`, `is_active = true`. It is created in `ShippingMethodSeeder` (idempotent).
- Eligibility: destination wilaya ∈ free list. Method list is filtered server‑side in `CheckoutController::show` (and re‑evaluated on destination change via partial reload).
- Auto‑select: if no method selected or the current selected method is no longer available, select the first available method, with `free-shipping` sorted first when eligible.
- `shipping_is_free` semantics: if the selected method is `free-shipping`, `shipping_total_cents = 0` and the UI should show a “Free shipping” note. If `free_over_cents` applies to other methods, keep existing behavior.

### Store origin wilaya for ZR rates
- Setting: `shipping.store_wilaya_id` (single integer).
- `ZRExpressShippingQuotes::rate()` includes `origin_wilaya_id` in the quote payload and in the session quote fingerprint. Changing the setting forces a new quote (clears the previous 5‑minute session quote).
- Public ZR API does not support an origin parameter; the origin is used only locally for fingerprinting, not sent to ZR. This is a contract verification gate; do not invent a query parameter.

### Delivery type & stop‑desk
- Schema: `orders.delivery_type` (enum `home_delivery`, `stopdesk`), nullable for legacy rows; required for new orders (validated in `PlaceOrderRequest`).
- `orders.zr_stopdesk_snapshot` (JSON) stores the chosen desk/hub info.
- Mapping: `home_delivery` → ZR `home`; `stopdesk` → ZR `pickup-point`.
- Desk resolution algorithm (pseudo‑code):
  ```php
  function resolveDesks($baladiyaId, $wilayaId) {
      $desks = DB::table('zr_desks')
              ->where('baladiya_id', $baladiyaId)
              ->orWhere('wilaya_id', $wilayaId)
              ->get();
      if ($desks->where('baladiya_id', $baladiyaId)->count()) {
          return $desks->where('baladiya_id', $baladiyaId); // preselect
      }
      if ($desks->count()) {
          return $desks->where('wilaya_id', $wilayaId); // select from wilaya
      }
      return []; // unavailable
  }
  ```
- Server validates the chosen desk against the selected destination (baladiya/wilaya) and the desk’s own active/sync status. Snapshot is immutable; no editing after order creation.

### Pre‑release status & scheduling
- Enum case: `ProductStatus::PreRelease = 'pre-release'`.
- `products.release_date` (date). Activation condition: `release_date <= now()`.
- Promotion command `products:promote-pre-release` (scheduled daily in `routes/console.php`): idempotent bulk update.
- Pre‑release products are publicly visible and purchasable; they participate in cart/order flows like `Active`, including stock decrement. After promotion they are `Active`.
- Pre‑release metadata snapshot in `OrderItemSnapshotBuilder`: add `product_status` and `release_date` to the snapshot (JSON). When restored products are looked up for admin order display, prefer snapshot values; live product may be `PreRelease` or `Active`.
- Notification: on order commit, if any order item product is (or was) `PreRelease`, queue one `SendProductOwnerOrderNotifications` job (unique, ShouldQueue) per order; payload includes `order_id`, list of pre‑release items (product ids + release dates). Job is idempotent via unique attempt + order id check.

## Integration points (files to touch)

- `app/Enums/ProductStatus.php`
- `app/Models/Product.php`
- `app/Actions/Cart/AddToCart.php`
- `app/Actions/Cart/UpdateCartItem.php`
- `app/Actions/Checkout/PlaceOrder.php`
- `app/Http/Controllers/Checkout/CheckoutController.php`
- `app/Http/Controllers/Checkout/PlaceOrderRequest.php` (or equivalent request)
- `app/Http/Controllers/Checkout/CheckoutController.php::show` (method list filtering)
- `app/Services/Checkout/CheckoutCalculator.php` (free‑shipping rate handling, delivery type)
- `app/Http/Controllers/Checkout/CheckoutController.php` (desk resolution endpoint / partial reload props)
- `resources/js/pages/storefront/checkout.tsx` (method list, delivery type toggle, desk selector, quote refresh)
- `app/Http/Controllers/Storefront/StorefrontController.php`
- `app/Http/Controllers/Storefront/ProductController.php`
- `app/Http/Controllers/Account/WishlistController.php`
- `app/Services/Orders/OrderWorkflow.php`
- `app/Services/Orders/OrderItemSnapshotBuilder.php`
- `app/Jobs/SendProductOwnerOrderNotifications.php`
- `routes/console.php`
- `database/migrations/...` (new)
- `database/seeders/ShippingMethodSeeder.php`
- Admin settings UI: `resources/js/pages/admin/settings/edit.tsx`

## Schema changes (new migrations)

| Migration | Change |
|---|---|
| `2027_01_01_000001_add_free_shipping_wilayas.php` | `store_settings` JSON column `free_wilaya_ids` (or settings row); `shipping` group definition |
| `2027_01_01_000002_add_store_origin_wilaya.php` | `store_settings` `store_wilaya_id` |
| `2027_01_01_000003_add_delivery_type_and_stopdesk.php` | `orders.delivery_type` enum; `orders.zr_stopdesk_snapshot` JSON |
| `2027_01_01_000004_add_pre_release_to_products.php` | `products.release_date` (date); index `idx_products_on_release_date` |
| `2027_01_01_000005_create_zr_desks_table.php` | `zr_desks` table (id, zr_hub_id, pickup_point_name, wilaya_id, baladiya_id, active, synced_at) with unique `(zr_hub_id, wilaya_id, baladiya_id)` as appropriate |

## Open checks / assumptions
- Free‑shipping auto‑selection policy is explicitly: auto‑select only when no method selected or the current method is no longer available; manual selection always wins once user explicitly picks.
- Origin wilaya is required for ZR quotes; if unset, quotes still work but without origin fingerprint (backward compatible).
- Non‑ZR destinations (country != `DZ`) cannot resolve a wilaya; free‑shipping and stop‑desk are disabled.
- Desk selection requires at least one desk in baladiya or wilaya; otherwise stop‑desk option is unavailable and checkout falls back to home_delivery.
- Pre‑release products are purchasable immediately; the release date only affects status transition, not cart blocking.
- The application timezone is UTC; release date comparison uses `now()` at UTC.

## Implementation update (2027-01-01)

- The existing `store_settings` key/value table is used for both shipping settings, so no settings-table migration is needed. Admin entry is a checkbox multi-select of wilayas plus an origin-wilaya select.
- One additive migration adds order delivery fields, product release date/index, and the local `zr_desks` registry.
- ZR quote context now records origin wilaya and selected provider delivery type (`home` or `pickup-point`). The provider rate URL remains destination-only.
- The local desk registry is destination-filtered and order placement revalidates it before persisting a snapshot. No import/sync endpoint is implemented because the current client has no hub API method and the provider request/response shape is not established in this codebase. Stop-desk remains disabled until desks are loaded by a verified path.
- Pre-release rows are visible and purchasable, are snapshotted on order items, and are promoted by the daily command. Order owner notifications include the release date for those snapshots.
- Regression tests and quality checks remain pending; see `TASKS.md` and `TESTING.md`.
