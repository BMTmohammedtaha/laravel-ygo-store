# Phase 24 — Admin Order Creation

## Goal
Allow an authorized admin to create orders on behalf of a customer from the admin panel. Order creation is permission-gated: only admins with the `orders.create` permission (or equivalent) can access the surface. Existing customer checkout, RBAC, order workflows, and notifications remain unchanged.

## Reported problems / gaps
- Orders can only be placed by customers through the public checkout flow (Phase 07).
- Admins cannot manually create an order for a customer (e.g. phone order, back-order, special request).
- No permission-gated admin order-create surface exists; no server-side validation that the requesting admin is allowed.

## Scope

### 1. Admin order creation permission
- Add an `orders.create` permission (and `orders.create` policy check) to the custom RBAC system.
- Seed the permission and grant it to relevant admin roles (e.g. administrator / sales role); the default `customer` role must not receive it.
- Gate the admin order-create route and controller action behind `can:orders.create` (403 otherwise).

### 2. Admin order creation form
- New admin page under `/admin/orders/create` listing customers (searchable), products/cards (searchable, stock-aware), and line items.
- Admin selects a customer, adds line items with quantities (validated against stock), sets optional shipping/billing address, coupon, tax, and notes.
- Submitting creates an order via the existing `PlaceOrder` action (or a dedicated admin variant) within a transaction, with inventory locking/ledger, stock decrement, and order snapshots (price/name immutability).
- The created order appears in the admin order list (`/admin/orders`) and customer order history.

### 3. Authorization & guards
- Server-side authorization on every order-create endpoint (policy + middleware).
- The customer being ordered for must exist and be active (not deactivated).
- Admin cannot escalate privileges or create orders for admin-restricted contexts; customer scope enforced.
- Order creation respects the same stock/oversell protections as customer checkout (Phase 07/10).

### 4. Out of scope
- Admin editing/paying for an existing order (covered by Phase 07 admin order workflow).
- Guest order creation by admin without a customer record (requires a customer).
- New payment gateway; reuse existing manual/COD gateways and order payment recording.
- Refund/cancel flows for admin-created orders beyond existing Phase 07 behavior.

## Dependencies
- Phase 02 (RBAC/policies), Phase 07 (checkout/orders, `PlaceOrder`, inventory ledger), Phase 09 (admin UI conventions), Phase 10 (testing/QA).

## Acceptance criteria
1. Admin with `orders.create` permission can access `/admin/orders/create`; admins without it receive 403.
2. Admin can select a customer, add stock-validated line items, and submit to create an order.
3. Creating an order decrements stock, writes inventory ledger rows, and snapshots item price/name (immutable after product edits).
4. The created order appears in admin order list and the customer's order history.
5. Stock/oversell rules, inactive-customer rejection, and invalid transitions are enforced server-side.
6. Tests use mocked/seed data only; no live external calls.
7. `composer lint:check`, `composer types:check`, `npm run types:check`, `npm run check` pass; full PHP suite green.

## Implementation status (2027-01-01)
The admin order create flow is implemented, and this update adds checkout-style address handling with live Wilaya/Baladiya selection and live ZR Express rates. Focused order and shipping regression tests pass. Repository-wide static analysis and two unrelated full-suite expectation failures remain documented in `TESTING.md`/`PROGRESS.md`.

(End of file)
