# Phase 07 — Checkout and Orders

## Objective

Deliver the complete purchase lifecycle: authenticated checkout with addresses, shipping method,
coupon, tax and payment method; atomic order placement with stock decrement, immutable snapshots
and ledger movements; order confirmation; admin order management with validated status workflow,
payment recording, shipments/tracking, cancellation with restock, refunds with optional restock,
printable invoice/packing slip, queued customer notifications, and automatic expiry of unpaid
orders. Checkout never marks an order paid.

## Scope

### In scope

- Migrations/models/enums per DATABASE_DESIGN §4.6: `addresses`, `shipping_methods`, `coupons`,
  `coupon_product`, `coupon_category`, `coupon_usages`, `orders`, `order_addresses`, `order_items`,
  `payments`, `shipments`; enums `OrderStatus`, `PaymentStatus`, `ShipmentStatus`, `CouponType`,
  `CouponScope`, `AddressType`. Schema additions: `payments.refunded_amount_cents` (default 0),
  `orders.restocked_at` nullable timestamp (audit; update DATABASE_DESIGN).
- `ShippingMethodSeeder`: default real methods (e.g. Standard Shipping, Express Shipping) with
  rates/free-over thresholds; admin CRUD arrives Phase 09.
- Services:
  - `CheckoutCalculator` / pricing pipeline: subtotal (current prices), coupon discount,
    shipping (rate/free-over threshold on discounted merchandise), tax (enabled, rate_bps,
    include/exclude, apply_to_shipping), grand total, precise integer rounding (documented).
  - `CouponService`: validate code (active, window, usage_limit global, per_user_limit, min order,
    scope items, eligible subtotal), compute discount (fixed/percentage with max cap), apply/remove
    in checkout session (`checkout.coupon_code`), record usage on order, usage counts exclude
    cancelled orders (usages retained for audit).
  - `AddressService` / checkout address resolution: select saved address (ownership enforced) or
    enter new; optional save to address book; billing same-as-shipping toggle; snapshot into
    `order_addresses` (billing row only when different).
  - `PlaceOrder` action (single DB transaction, row locks): revalidate cart lines/stock/status/
    prices, shipping method active, enabled payment method, coupon revalidation and usage-limit
    re-check, create order (unique `order_number` `YGO-YYMMDD-XXXXXX`), addresses, item snapshots
    (including `product_snapshot` JSON), decrement stock via `InventoryService` (`sale`, reference
    order), create pending payment via gateway, record coupon usage, clear cart items, forget
    coupon session; dispatch queued notifications after commit.
  - `PaymentGateway` contract + `ManualGateway` (`manual`) + `CashOnDeliveryGateway`
    (`cash_on_delivery`) + `PaymentGatewayManager` reading enabled methods from settings
    (`payments.enabled_methods`); checkout lists only enabled gateways; gateway creates pending
    payment for the order and supplies instructions (manual instructions from settings; COD note).
    Checkout never marks paid.
  - `OrderWorkflow` (status transition matrix + timestamp columns + activity log +
    `OrderStatusChanged` event/notification): pending→confirmed/cancelled;
    confirmed→processing/cancelled; processing→packed/cancelled; packed→shipped/cancelled;
    shipped→delivered; delivered→refunded (via refund only). Cancelled/refunded are terminal.
  - `RecordPayment` (admin marks pending/failed payment as paid: amount = order grand total,
    `paid_at`, payment_status paid; order payment_status paid; auto-confirm pending order;
    `PaymentReceived` notification queued).
  - `CancelOrder` (unpaid orders only, pre-shipment statuses; restock via InventoryService
    `cancellation`; status cancelled + `cancelled_at` + `restocked_at`; log; notify). Paid orders
    must be refunded (with restock option) instead.
  - `RefundOrder` (partial or full refund amount ≤ paid − already refunded; optional restock when
    not already restocked; updates `payments.refunded_amount_cents`, payment/order
    `payment_status` partially_refunded/refunded, `refunded_at`; full refund of non-cancelled
    order sets order status refunded; log; notify).
  - `ShipmentService`: create shipment (carrier/service/tracking/url/notes; order must be in
    processing/packed/shipped; sets status shipped when first shipped, order shipped + `shipped_at`),
    update shipment (status pending/shipped/delivered/returned, tracking fields; delivered updates
    order delivered + `delivered_at` when all shipments delivered).
- Checkout routes (`routes/checkout.php`, middleware `auth`, `verified`, `throttle:checkout`):
  - `GET /checkout` (`checkout.show`): validates cart exists/non-empty/no blocking issues; loads
    addresses, active shipping methods, enabled payment methods, applied coupon (revalidated; cleared
    with message if invalid), checkout quote for selected shipping method (GET param
    `shipping_method_id`, default first active); Inertia `storefront/checkout`.
  - `POST /checkout/coupon` (`checkout.coupon.apply`): validate code + store in session; flash
    success or validation error with reason.
  - `DELETE /checkout/coupon` (`checkout.coupon.remove`): forget coupon; flash.
  - `POST /checkout` (`checkout.store`): `PlaceOrderRequest` (address selection/new fields, billing
    toggle, shipping_method_id, payment_method, customer_note) → `PlaceOrder` → redirect
    `orders.confirmation`.
  - `GET /orders/{order:ulid}/confirmation` (`orders.confirmation`, `auth`): owner or admin only
    via `OrderPolicy@view`; shows order summary, payment instructions, shipping info.
- Checkout UI: progress/trust cues; contact email (account email shown read-only snapshot);
  shipping address selection/saved cards + new-address form; billing same/different; shipping
  method radios with live rates (free-over indicator); coupon input/apply/remove with feedback;
  payment method radios + manual instructions/COD note; order summary (items, subtotal, discount,
  shipping, tax, total; free shipping state); customer note; place order button disabled while
  submitting; inline errors; nested address validation; no client-trusted totals (server quote
  refresh on shipping change). Empty/invalid cart redirects to `/cart` with message.
- Confirmation page UI: order number, status badges, items with snapshots, totals breakdown,
  addresses, shipping method, payment method + instructions, link to continue shopping; account
  order link added Phase 08.
- Admin orders (`routes/admin.php`, permissions `orders.view`/`orders.manage`/`orders.refund`):
  - `GET /admin/orders` (`admin.orders.index`): filters status, payment_status, date from/to,
    search order number/email/shipping name; newest first; pagination 25; query-preserved.
  - `GET /admin/orders/{order:ulid}` (`admin.orders.show`): full detail with items/snapshots,
    addresses, totals, coupon, payments (incl. refunded amount), shipments, customer/admin notes,
    status history from timestamps, available actions via workflow.
  - `PATCH /admin/orders/{order:ulid}/status` (`admin.orders.status`): `transition` to allowed
    status only (422 otherwise); timestamp columns set; notification + activity log.
  - `PATCH /admin/orders/{order:ulid}/payment` (`admin.orders.payment`): record payment received
    (`RecordPayment`).
  - `POST /admin/orders/{order:ulid}/cancel` (`admin.orders.cancel`): `CancelOrder` with reason.
  - `POST /admin/orders/{order:ulid}/refund` (`admin.orders.refund`, permission `orders.refund`).
  - `POST /admin/orders/{order:ulid}/shipments` (`admin.orders.shipments.store`).
  - `PATCH /admin/orders/{order:ulid}/shipments/{shipment}` (`admin.orders.shipments.update`).
  - `GET /admin/orders/{order:ulid}/invoice` and `/packing-slip` (`orders.view`): print-optimized
    HTML documents (store details, order number, addresses, items, totals; packing slip excludes
    prices, includes quantities/SKUs/notes; print CSS + print button).
  - Admin nav adds Orders (only live route); order list/detail React pages with `AdminDataTable`,
    status badges, `ConfirmDialog`, forms/modals/dialogs as needed (use existing Dialog or inline
    panels).
- Notifications (queued, mail): `OrderConfirmation`, `OrderStatusChanged` (shipped/delivered/
  confirmed/processing/packed etc.), `PaymentReceived`, `RefundProcessed`, order cancellation
  notice; recipients use `order.email` snapshot (mail); no notification on `pending` placement
  except confirmation. All queued via database queue (sync in tests).
- `orders:expire-unpaid` command: pending orders with payment_status `pending` older than
  `orders.unpaid_expiry_hours` (default 48) → `CancelOrder` (reason "Expired unpaid order"),
  chunked, log + notify; scheduled every 15 minutes in `routes/console.php` (alongside
  `carts:prune` daily).
- Homepage `best_sellers` resolver enabled: order_items summed by quantity over non-cancelled/
  non-refunded orders, active products only, limit from section config; section now renders with
  real data.
- Activity logs for order admin actions (status, payment, cancel, refund, shipment) and coupon
  usage/expiry; no sensitive payment data.

### Out of scope

- Real payment gateway integrations/card processing (manual/COD only; contract ready); customer
  account order history UI/address book management (Phase 08); coupon/shipping admin CRUD and
  full dashboard KPIs/reports (Phase 09); returns/RMA workflow beyond refund + optional restock;
  PDF binary generation (print HTML per ADR-019).

## Approach

1. Migrations/models/enums + factories; seed shipping methods; update DATABASE_DESIGN additions
   and totals invariant note.
2. Pure calculators (`CheckoutCalculator`, `CouponService` discount math, tax rounding) with
   thorough unit tests first.
3. `PlaceOrder` + gateway contract/implementations + confirmation page + feature tests incl.
   rollback cases, snapshot immutability, stock/coupon races (lockForUpdate; MySQL notes).
4. Admin order workflow services (`OrderWorkflow`, `RecordPayment`, `CancelOrder`, `RefundOrder`,
   `ShipmentService`) + routes/controllers/requests + print views; notification classes; tests.
5. Expire-unpaid command + schedule; best sellers resolver; admin UI pages; checkout/confirmation
   React pages with quote refresh; accessibility; full checks; docs; completion report.

## Deliverables

- 9 tables' migrations/models/factories, shipping seeder, checkout/pricing/coupon/address/order
  services, payment gateway contract + 2 gateways, order workflow actions, notifications, command
  + schedule entry, checkout + admin controllers/requests/views, React pages, print HTML views,
  tests.

## Dependencies

- Phase 06 cart/merge; Phase 05 storefront/product detail; Phase 04 admin shell/permissions/
  activity logger; Phase 02 auth/verified/roles; Phase 01 settings service.

## Risks

- Overselling/concurrency — `lockForUpdate` on cart items + products in deterministic order inside
  transaction; stock decrement via `InventoryService` that re-checks before/after; SQLite serializes
  writes but test logic carefully; document MySQL concurrency test (Phase 10 automation).
- Double submission — place-order button disabled while submitting; empty-cart second attempt fails;
  rate limit `checkout` (e.g. 10/min per user/IP); no duplicate orders in tests (sequential).
- Totals drift/tampering — server recomputes everything in `PlaceOrder`; client totals only
  display; integer cents/bps math; tax-inclusive formula documented and tested; rounding
  deterministic.
- Snapshot integrity — store all display-relevant item data in `order_items` + `product_snapshot`;
  never read product price/name for existing orders; tests mutate product after order and assert
  unchanged. `product_id` nullable link (keep snapshot on soft delete; product hard delete only
  prevented by FK restrict? orders items FK nullOnDelete so hard delete would null it; products
  soft-delete only).
- Coupon concurrency/limits — re-check usage counts inside transaction with coupon row lock
  (`lockForUpdate`); cancelled orders excluded; tests for limits/windows/scopes/min order; session
  coupon cleared on placement.
- Paid vs unpaid flows — cancel only unpaid; refund handles paid (with optional restock); guards
  prevent double restock (`restocked_at`) and refund > refundable; invalid transitions rejected.
- Payment status consistency — payment and order payment_status updated together in transactions;
  `RecordPayment` restricted to pending/failed payment; no partial capture states beyond refunds.
- Refund accounting without refunds table — cumulative `refunded_amount_cents` on single payment
  row; notes/activity log for refund audit (reason, amount).
- Mail/queue in tests — `Notification::fake()`, `QUEUE_CONNECTION=sync`; ensure transactions commit
  before queued listeners (use `DB::afterCommit` or dispatch after action returns); avoid sending
  notifications inside rolled-back transactions (use `DB::afterCommit`).
- SQLite vs MySQL — no MySQL-only SQL; ULID/number generation portable; row locks are no-ops in
  SQLite but semantics tested; decimal-free math.
- Print views XSS — Blade escaped output for all snapshot/customer data; tracking URL validated as
  http(s) URL only.

## Exit Criteria

- Checkout flow (auth + verified) creates a valid `pending`/`pending` order with exact totals and
  shipping/tax/discount math, snapshots, pending payment, stock decrements via ledger, coupon
  usage, cart cleared, confirmation accessible only to owner/admin; no order marked paid at
  checkout.
- Stock never negative; insufficient stock/price/status changes between cart and placement fail
  cleanly with transaction rollback; snapshot unchanged after product edits.
- Coupon engine validates active window/limits/per-user/scope/min order and computes fixed/
  percentage/max caps correctly; removed/expired/limit-reached coupons rejected in checkout and at
  placement; cancellation frees coupon usage counts.
- Admin order list/detail/filters/search work; all status transitions enforce matrix; payment
  recording, shipment create/update, cancel (unpaid, restock), refund (partial/full, optional
  restock, guards) work and are logged/notified; invoice/packing-slip print views correct; tests
  cover authorization (`orders.view`/`orders.manage`/`orders.refund`) and cross-user access denial.
- `orders:expire-unpaid` cancels+restocks only expired pending unpaid orders; scheduled; tested.
- Best sellers homepage section renders real aggregates.
- Full checks pass; docs updated; completion report delivered for approval.
