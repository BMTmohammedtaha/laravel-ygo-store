# Phase 24 – Technical Notes

## Investigation findings (existing behavior)

### Orders / checkout
- Phase 07 implemented orders, order_items, payments, shipments, `PlaceOrder` action with transaction/locking/revalidation, shipping/tax/coupon calculators, `PaymentGateway` contract (manual/COD), order snapshots, stock decrement/restock, cancel/refund, admin order list/detail/workflow.
- `PlaceOrder` is transactional with inventory locking and ledger writes; snapshots make item price/name immutable after creation.
- Admin order list/detail exists at `/admin/orders` with status/payment/tracking/cancel/refund flows.

### RBAC / policies
- Custom RBAC tables (`roles`, `permissions`, pivots); no Spatie package (O-03).
- `can:admin.access` guards admin routes; policies/Form Requests used for authorization (Phase 04/09).
- `OrderPolicy` exists for admin order actions; existing order policy methods can be extended.

### Admin UI conventions
- Admin routes under `/admin/*` with `can:admin.access`; controllers use Form Requests and policies.
- Inertia admin pages use `Head`, `router`, `useForm`, `ConfirmDialog`, Shadcn-style primitives.
- Admin order list page (`/admin/orders`) is the reference pattern for a new create page.

## Design decisions (Phase 24)

### Reuse `PlaceOrder`
- Admin order creation reuses the existing `PlaceOrder` action (Phase 07) rather than duplicating logic, ensuring identical transactional, locking, ledger, snapshot, and stock behavior.
- If `PlaceOrder` assumes a customer-authenticated context, add an optional `actingAs`/`user` parameter or a thin admin wrapper that passes the selected customer.

### Permission
- New `orders.create` permission; granted to administrator/sales roles, not the customer role.
- Policy check `OrderPolicy@create` gates `GET /admin/orders/create` and `POST /admin/orders`.

### Customer scope
- Admin must select an existing, active customer; deactivated customers are rejected.
- Admin-created orders belong to the selected customer and appear in that customer's order history.

### Stock / oversell
- Reuse Phase 07 stock validation: quantity cannot exceed stock; inactive/out-of-stock products rejected; inventory ledger rows written; stock decremented atomically.
- No partial writes on failure (transactional).

### No schema change expected
- `orders`, `order_items`, `order_addresses`, `payments`, `shipments`, inventory ledger tables already exist (Phase 07). No new migration unless a distinct `created_by_admin` flag / `admin_user_id` is desired for attribution (record as optional in TECHNICAL_NOTES).

## Integration points (files to touch)

- `app/Policies/OrderPolicy.php` (add `create` method) or existing order policy
- `app/Http/Controllers/Admin/OrderCreateController.php` (new)
- `app/Http/Requests/Admin/OrderCreateRequest.php` (new Form Request)
- `app/Actions/PlaceOrder.php` (confirm admin-usable; optional `user`/`actingAs` param)
- `routes/web.php` or admin route file (`GET /admin/orders/create`, `POST /admin/orders`)
- `resources/js/pages/admin/orders/create.tsx` (new page)
- `resources/js/pages/admin/orders/index.tsx` (link to create, if not present)
- RBAC seeder (add `orders.create` permission; grant to admin roles)
- Tests: `tests/Feature/AdminOrderCreateTest.php`, `tests/Unit/OrderPolicyTest.php` (extend)

## Schema changes (new migrations)
None expected: order/order_item/address/payment/shipment/inventory-ledger tables already exist. Optional: add `admin_user_id`/`created_by` to `orders` for attribution via additive migration if owner wants audit of who created the order.

## Open checks / assumptions
- Whether `PlaceOrder` needs an `actingAs`/`user` parameter for admin context — confirm before implementation.
- Whether to record `created_by_admin` attribution on orders — decide and record as ADR if schema change.
- Whether admin-created orders trigger the same customer order-confirmation notifications — decide (recommended: yes, queued).
- Admin create reuses `ZRExpressShippingQuotes::calculate` without the customer cart/session wrapper. The create page posts an authorized admin rate request, and `CreateOrder` recalculates the ZR amount from the submitted Baladiya and delivery type before persisting the order. The UI never supplies the trusted shipping amount.
- Algerian city/state snapshots are derived from the selected local Baladiya/Wilaya records on the server; submissions must keep the selected Baladiya within the selected Wilaya.
- `composer lint:check`, `composer types:check`, `npm run types:check`, `npm run check` must pass; `composer ci:check` from Phase 01 onward.

(End of file)
