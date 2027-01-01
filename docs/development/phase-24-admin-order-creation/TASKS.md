# Phase 24 – Task list

## Planning
- [ ] Review Phase 02 (RBAC/policies), Phase 07 (checkout/orders/`PlaceOrder`/inventory ledger), Phase 09 (admin UI conventions) as templates.
- [ ] Confirm `OrderPolicy`/`OrderController` structure and existing admin order list page (`/admin/orders`).
- [ ] Confirm `PlaceOrder` action signature and whether an admin variant is needed or reuse directly.
- [ ] Confirm stock/oversell protections and inventory ledger behavior to reuse.
- [ ] Confirm the working tree is clean and no Phase 24 documentation exists yet.
- [ ] Document Phase 24 plan, acceptance criteria, technical notes, and testing approach.

## Implementation

### 1. Admin order creation permission
- [ ] Add `orders.create` permission to RBAC; seed and grant to admin roles (not customer).
- [ ] Add `OrderPolicy` `create` method (or extend existing) enforcing `orders.create`.
- [ ] Gate admin order-create route/controller with `can:orders.create` (403 otherwise).

### 2. Admin order creation form
- [ ] Add `GET /admin/orders/create` and `POST /admin/orders` routes in the admin route group.
- [ ] Add `OrderCreateController` with create/store actions using Form Request validation.
- [x] Build `/admin/orders/create` React page: customer selection, product lines, addresses, delivery, payment, and notes.
- [x] Use the shared local Wilaya/Baladiya data for Algerian shipping destinations and calculate live ZR Express rates for the selected destination and delivery type.
- [x] Recalculate the selected ZR Express rate on the server during order creation; persist the canonical destination names and rate.
- [ ] Validate line-item quantities against stock; reject inactive/deactivated customer.
- [ ] On submit, run order creation within a transaction using `PlaceOrder` (or admin variant): inventory locking, ledger, stock decrement, snapshots.
- [ ] Redirect to admin order detail with success feedback on success; validation errors inline on failure.

### 3. Authorization & guards
- [ ] Server-side policy check on create/store; customer active check.
- [ ] Customer scope enforced; no admin escalation.
- [ ] Reuse Phase 07 stock/oversell rules and invalid-transition guards.

### 4. Docs & verification
- [ ] Update Phase 24 docs and `PROGRESS.md`; record any schema/settings changes.
- [ ] Add feature/unit tests for authorization, validation, stock decrement, ledger, and order appearance in admin/customer views.
- [x] Run PHP/frontend quality checks; repository-wide failures recorded in `TESTING.md`.

## Verification
- [x] Run focused Phase 24 tests.
- [x] Run the full PHP test suite (four existing failures recorded in `TESTING.md`).
- [x] Run production build.
- [ ] Complete the manual acceptance checklist in `TESTING.md`.

(End of file)
