# Phase 21 — Shipping Regions, Delivery Type, and Pre-Release Products

## Goal
Add admin‑configurable free‑shipping wilayas, a store origin wilaya for ZR rate calculation, checkout `delivery_type` with ZR stop‑desk selection, and a `pre-release` product status with scheduled activation + admin notification.

## Reported problems / gaps
- Free shipping was only reachable through the paid `free-shipping` method; there was no way to make shipping zero without picking it.
- Checkout never exposed a destination‑scoped shipping method list or delivery type; no stop‑desk (pickup point) option existed.
- ZR quotes did not carry the origin wilaya, causing missing/cached rates for communes without a direct provider mapping.
- Product status had no pending/purchase state; stock was decremented before approval and products were publicly visible while held.

## Scope

### 1. Free shipping by wilaya
- Admin configures `shipping.free_wilaya_ids` as a JSON array of wilaya IDs (e.g. `[1, 5, 12]`).
- A reserved method named `free-shipping` (`rate_cents = 0`) appears only when the customer's selected destination wilaya is in that list.
- If the currently selected method becomes unavailable after a wilaya change, server auto‑selects `free-shipping`. Customers may still choose another available method.
- Validation in `CheckoutController::show` and `PlaceOrderRequest`: eligible ⇔ destination wilaya ∈ free list AND method code == `free-shipping`.

### 2. Store origin wilaya for ZR rates
- Admin configures `shipping.store_wilaya_id` (single integer).
- ZR quote context includes the origin wilaya; the quote fingerprint changes when this value changes, forcing a new quote and clearing the previous five‑minute session quote.
- Public API `GET /api/v1/delivery-pricing/rates/{toTerritoryId}` accepts only destination territory; **it does NOT accept an origin parameter**. Origin is used locally for quoting only.

### 3. Delivery type & stop‑desk selection
- New enum values `home_delivery` and `stopdesk` on orders.
- Desk options resolved per baladiya/wilaya; an immutable snapshot is persisted on the order as `orders.zr_stopdesk_snapshot`.
- Mapping table:
  | Checkout value | ZR delivery type | ZR hub/desk effect |
  |---|---|---|
  | `home_delivery` | `home` | Standard home‑delivery quote, no desk selection. |
  | `stopdesk` | `pickup-point` | Desk list resolved per baladiya/wilaya; snapshot stored. |

### 4. Pre‑release products
- Add enum case `ProductStatus::PreRelease = 'pre-release'`.
- Add `products.release_date` column (date); index `idx_products_on_release_date`.
- Publicly visible while `PreRelease`; purchasable until promotion.
- Daily command `php artisan products:promote-pre-release` runs idempotently: finds products where `status = PreRelease && release_date <= now()` and updates `status → Active`.
- An order containing any pre‑release item triggers an idempotent admin notification (`SendProductOwnerOrderNotifications`) carrying the order ID and release dates.

## Out of scope (for now)
- UI polish for free‑shipping auto‑selection versus manual method pick.
- Multi‑currency handling of free‑shipping thresholds.
- Third‑party fulfillment providers beyond ZR.

## Dependencies
- Phase 07 (checkout/orders), Phase 09 (settings/shipping methods), Phase 14 (ZR Express), Phase 18 (ownership/notifications), Phase 19 (localisation).

## Acceptance criteria
1. Eligible wilaya → `free-shipping` method appears, is auto‑selected, and order places with `shipping_total_cents = 0` and `shipping_method_id = free-shipping`.
2. Non‑eligible wilaya → method hidden; user may still pick a paid method.
3. Destination change toggles eligibility and re‑applies default/auto‑select.
4. Changing `store_wilaya_id` invalidates the active ZR quote (new session key).
5. Legacy orders without `delivery_type` are treated as `home_delivery`.
6. Stop‑desk desks resolved per baladiya/wilaya; order persists `delivery_type = stopdesk` and correct snapshot.
7. Pre‑release product status, release date, promotion command, and notification all work end‑to‑end.

## Implementation status (2027-01-01)

Core application paths are implemented: regional free-shipping configuration and filtering, ZR quote invalidation when store origin changes, home/stop-desk delivery values and order snapshots, pre-release product editing/visibility/purchase, and scheduled activation. Verification is still pending. Stop-desk selection is wired to a local `zr_desks` registry, but this repository has no verified ZR hub-sync client or payload contract; the option stays unavailable until desk rows are populated through a trusted source.
