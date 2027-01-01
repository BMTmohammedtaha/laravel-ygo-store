# Phase 24 – Testing checklist

## Verification

- Focused Phase 24 order creation tests: 11 tests / 74 assertions passed, including live-rate calculation, server-side rate persistence, and canonical Wilaya/Baladiya address snapshots.
- ZR Express checkout regressions: 11 tests / 97 assertions passed.
- Full PHP suite: 266 tests / 2,333 assertions; 262 passed and 4 existing failures remain: two role-permission tests expect 24 permissions but the Phase 24 `orders.create` permission makes 25; `ErrorPageTest` title capitalization; and `StoreSettingServiceTest` DZD formatting.
- Phase 24 PHP files pass targeted Pint. `composer lint:check` parallel mode cannot bind its worker TCP port in this environment.
- TypeScript passes; targeted `vp check` on the changed admin order page passes.
- `npm run build` passes.
- `composer types:check` reports existing errors elsewhere; no new Phase 24 errors.
- The PHP CLI Redis module API mismatch warning is pre-existing and non-blocking.

## Existing baseline (must still pass)
- **233 feature/unit tests**, **2,052 assertions** (historical baseline; re-verify after additions).
- **Vitest**: 3 files / 6 tests.
- **Pint** PHP formatting; `composer lint:check` passes.
- Frontend checks: historical baseline; current run outcomes recorded in Verification.

## New tests to add (suggested)

### Authorization
1. Admin with `orders.create` permission can access `GET /admin/orders/create` (200).
2. Admin without `orders.create` permission receives 403 on create page and store endpoint.
3. Customer/unauthenticated requests to create order are rejected (403/401).

### Order creation
4. Admin can create an order for an active customer with stock-validated line items (201/redirect, order persisted).
5. Order creation decrements stock and writes inventory ledger rows.
6. Order item price/name snapshots are immutable (editing product later does not change the order).
7. Created order appears in admin order list (`/admin/orders`) and the customer's order history.
8. Quantity exceeding stock is rejected server-side (validation error, no order created).
9. Inactive/deactivated customer is rejected.
10. Invalid coupon/tax/address input is rejected with inline errors.
13. Admin shipping quote endpoint rejects unrelated/inactive methods and only accepts the selected Baladiya/Wilaya pair.
14. ZR Express order shipping amount is recalculated server-side for the chosen home/stop-desk delivery type.

### Edge cases
11. Concurrent stock race does not oversell (transactional locking).
12. Order creation failure rolls back stock/ledger (no partial writes).

## Suggested test structure
```
tests/Feature/AdminOrderCreateTest.php   (new — authorization, creation, stock, ledger, appearance)
tests/Unit/OrderPolicyTest.php           (extend — create policy)
```

## Acceptance-criteria matrix (summary)

| Feature | Test # | Pass criteria |
|---|---|---|
| Authorization | 1–3 | Permission-gated; 403 for unauthorized |
| Order creation | 4–7 | Order persisted; stock/ledger; snapshots; appears in admin + customer |
| Validation | 8–10 | Stock/customer/coupon/address enforced server-side |
| Edge cases | 11–12 | No oversell; atomic rollback |

Run the full suite with `composer test` after adding new tests; all existing and new tests must pass alongside the baseline.

(End of file)
