# Phase 21 – Testing checklist

## Existing baseline (must still pass)
- **233 feature/unit tests**, **2,052 assertions**.
- **Vitest**: 3 files / 6 tests.
- **Pint** PHP formatting; `composer lint:check` passes.
- **Larastan** (`composer types:check`) has 3 pre‑existing errors in `app/Actions/Products/CreateProduct.php:67` and `app/Services/Checkout/AddressService.php:260-261`. Unrelated to Phase 21 but must be fixed before running full suite.
- Frontend checks: `npm run check`, `npm run build` pass.

## Implementation verification state

No Phase 21 tests or quality commands have been run in this implementation pass. The existing baseline above is historical context, not a current verification result. The desk selection path also needs provider-sync verification before it can be accepted end-to-end.

## New tests to add (suggested)

### Free‑shipping wilaya
1. Eligible wilaya → `free-shipping` method appears, is auto‑selected, order places with `shipping_total_cents = 0` and `shipping_method_id = free-shipping`.
2. Non‑eligible wilaya → method hidden; user may pick a paid method.
3. Destination change toggles eligibility and re‑applies default/auto‑select.
4. Changing `store_wilaya_id` invalidates the active ZR quote (new session key).

### Origin wilaya & ZR quote fingerprint
5. Quote fingerprint includes origin wilaya; changing setting forces new quote.
6. Missing origin → quotes still work (backward compatible).

### Delivery type & stop‑desk
7. Desk list reflects chosen baladiya/wilaya; order persisted with correct `delivery_type` and snapshot.
8. No desks available → "stop‑desk unavailable" fallback to home_delivery.
9. Legacy orders without `delivery_type` treated as home_delivery.

### Pre‑release status
10. Product with future `release_date` is `PreRelease`, purchasable, visible in storefront/cart.
11. Promotion command runs idempotently; after first run product becomes `Active`; second run no‑op.
12. Order containing pre‑release item fires one admin notification once; payload includes release date.
13. Stock not decremented for pre‑release until promotion; promotion handles stock availability.

## Acceptance‑criteria matrix (summary)

| Feature | Test # | Pass criteria |
|---|---|---|
| Free‑shipping wilaya | 1–4 | Eligible → appears, auto‑selected, shipping total 0; non‑eligible → hidden; destination change toggles; origin change invalidates quote |
| Origin wilaya & ZR quote | 5–6 | Fingerprint changes on origin; missing origin OK |
| Delivery type / stop‑desk | 7–9 | Desks match selected baladiya/wilaya; legacy compatibility |
| Pre‑release | 10–13 | Status, release date, promotion, notification, stock handling |

## Suggested test structure

```
tests/Feature/PendingPurchaseLifecycleTest.php   (ADR-024 lifecycle — unchanged)
tests/Feature/ZRExpressCheckoutTest.php          (ZR quoting — update expectations for origin/fingerprint)
tests/Feature/FreeShippingWilayasTest.php        (new)
tests/Feature/DeliveryTypeStopDeskTest.php      (new)
tests/Feature/PreReleaseStatusTest.php          (new)
tests/Feature/OrderNotificationPreReleaseJob.php (new)
```

Run the full suite with `composer test` after adding new tests; all existing and new tests must pass alongside the baseline.
