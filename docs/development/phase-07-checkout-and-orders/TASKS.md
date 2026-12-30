# Phase 07 — Tasks

Status: Not started (blocked by Phase 06 approval).
Legend: `[x]` complete · `[ ]` pending · `[~]` in progress · `[-]` deferred.

## A. Schema, models, seeders

- [ ] Migrations: `create_addresses_table`, `create_shipping_methods_table`,
      `create_coupons_tables` (`coupons`, `coupon_product`, `coupon_category`, `coupon_usages`
      after orders exists — order FKs: create orders first or add FK in separate migration;
      document ordering so `coupon_usages.order_id` FK works on SQLite/MySQL),
      `create_orders_tables` (`orders`, `order_addresses`, `order_items`, `payments`, `shipments`)
- [ ] Additions: `payments.refunded_amount_cents`, `orders.restocked_at`; update
      DATABASE_DESIGN (§4.6 + totals invariant note for tax-inclusive)
- [ ] Models + casts + relations (Order, OrderAddress, OrderItem, Payment, Shipment, Address,
      ShippingMethod, Coupon, CouponUsage) and enums (`OrderStatus`, `PaymentStatus`,
      `ShipmentStatus`, `CouponType`, `CouponScope`, `AddressType`)
- [ ] Factories: Order (states: pending/confirmed/processing/packed/shipped/delivered/cancelled/
      refunded), OrderItem, Payment, Shipment, Address, ShippingMethod, Coupon (+ scopes)
- [ ] `ShippingMethodSeeder` (Standard, Express with rates/free-over); test seeder idempotent
- [ ] Migration up/down tests

## B. Pricing, tax, coupon engines (unit tests first)

- [ ] `Money` helpers (major↔cents string-safe; percentage/bps rounding half-up)
- [ ] `CheckoutCalculator`: subtotal, eligible subtotal, discount, discounted merchandise,
      shipping (rate/free-over on discounted merchandise), tax (disabled; exclusive; inclusive
      informational; apply_to_shipping flag), grand total, rounding; returns breakdown DTO
- [ ] `CouponService`: rules validation (active, starts/expires, usage_limit global, per_user_limit
      excluding cancelled orders, min_order_cents on merchandise subtotal, scope all/products/
      categories; no eligible items → error), discount calc (fixed capped at eligible subtotal;
      percentage bps with max cap; fixed+percentage ≥ 0), reasons/messages; usage recording;
      checkout session apply/remove
- [ ] Unit tests: every tax mode/flag combination, shipping free threshold boundary (>=), coupon
      types/caps/scopes/min/limits/windows, rounding edge cases (half-up), discount ≤ subtotal,
      grand total invariants (exclusive/inclusive), disabled tax

## C. Payment gateways

- [ ] `PaymentGateway` contract: `key(): string`, `name(): string`, `createPayment(Order $order):
      Payment`, `instructions(Order $order): ?string`
- [ ] `ManualGateway` (instructions from `payments.manual.instructions` setting, default text)
- [ ] `CashOnDeliveryGateway` (instructions note that payment is collected on delivery)
- [ ] `PaymentGatewayManager`: enabled keys from settings `payments.enabled_methods` (default
      `['manual','cash_on_delivery']`), `enabled()`, `find(key)`, validation; tests for disabled/
      unknown keys

## D. PlaceOrder & checkout

- [ ] `PlaceOrder` action: transaction + locks; revalidate cart lines/status/stock/prices; shipping
      method active; gateway enabled; coupon revalidate + usage lock; create order + number
      (unique retry) + addresses (snapshot, save new optionally, billing only when different) +
      items snapshots (JSON payload builder per type) + stock decrement (`sale`) + payment
      (gateway pending) + coupon usage + clear cart + forget coupon session; return order
- [ ] `PlaceOrder` tests: success totals/DB rows/ledger/cart cleared/session; insufficient stock
      rollback; price changed between cart/load recalcs; inactive product rollback; inactive
      shipping method error; disabled payment method error; coupon invalid/limit race rollback;
      product edit after order leaves snapshot unchanged; order number format/uniqueness; no order
      marked paid
- [ ] `CheckoutController@show`: guards (empty cart, blocking items → redirect cart with message);
      loads addresses, shipping methods, gateways, coupon revalidation, quote for selected method
      (`shipping_method_id` query, default first active); Inertia props tests
- [ ] `CheckoutController@applyCoupon/removeCoupon`: session store/forget; validation errors with
      reasons; success flash; tests
- [ ] `PlaceOrderRequest` + address validation rules (saved address ownership, new fields,
      billing toggle, method/payment keys, note); tests for invalid payloads
- [ ] `CheckoutController@store`: calls action, redirects to confirmation; tests incl. empty cart,
      guest redirect, unverified redirect, throttle
- [ ] `OrderController@confirmation` (or `OrderConfirmationController`): `OrderPolicy@view` owner/
      admin only; props (order, items, addresses, totals, payment instructions); tests owner 200,
      other user 403, guest redirect, admin 200
- [ ] Checkout React page: saved/new address forms, billing toggle, shipping radios with live
      quote refresh, coupon UI, payment radios + instructions, summary, note, submit pending/error
      states; no client-side totals trust
- [ ] Confirmation React page

## E. Routes, middleware, throttles

- [ ] `routes/checkout.php` required from `web.php`; `auth`,`verified`,`throttle:checkout` group;
      rate limiter `checkout` (10/min per user/IP) in `AppServiceProvider`; tests for 429
- [ ] `OrderPolicy` (`view`: owner or admin) registered; tests

## F. Admin order management

- [ ] `OrderWorkflow`: transition matrix constant, `transition(Order, OrderStatus, ?User, ?string)`
      validating/setting timestamp columns (`confirmed_at`, `processing_at`, `packed_at`,
      `shipped_at`, `delivered_at`, `cancelled_at`, `refunded_at`), activity log, dispatch
      `OrderStatusChanged` (queued); tests all valid/invalid transitions + timestamps
- [ ] `RecordPayment`: validate payment pending/failed → paid, paid_at, amount = grand_total;
      order payment_status paid; auto-confirm pending order; notification; activity log; tests
      (incl. already paid/rejected)
- [ ] `CancelOrder`: validate status pre-shipment + payment unpaid (`pending`/`failed`), restock
      items via InventoryService (`cancellation`, reference order, skip items with null product,
      support trashed product), status cancelled, `cancelled_at`, `restocked_at`, log, notify;
      tests incl. rollback on failure, double-cancel rejected
- [ ] `RefundOrder`: validate payment paid/partially_refunded, amount in major units → cents
      > 0 ≤ remaining, restock option only when `restocked_at` null, restock via `return` movement,
      update payment/order statuses + refunded_at/order status refunded on full (not when
      cancelled), log, notify; tests partial/full/over-refund/restock/double-restock/cancelled
- [ ] `ShipmentService`: create (validate order status processing/packed/shipped; first shipment
      sets order shipped + shipped_at; status shipped default), update (tracking/carrier/status;
      delivered → order delivered when all shipments delivered; returned handled), log; tests
- [ ] `Admin\OrderController`: index (filters status/payment_status/date range/search number/email/
      shipping name, sort newest, pagination 25, eager loads), show (all relations, allowed
      actions/next statuses), status/payment/cancel/refund/shipments endpoints; Form Requests;
      permission middleware (`orders.view`, `orders.manage`, `orders.refund`)
- [ ] Print views: `resources/views/admin/orders/invoice.blade.php`,
      `packing-slip.blade.php` + print CSS; controller methods; tests (owner content, escaped
      values, packing slip hides prices, totals/addresses/items correct)
- [ ] Admin React pages: orders index (filters/search/table/pagination/status badges), order show
      (items, addresses, totals, timeline, status change control, payment record, cancel, refund,
      shipment create/update, print links); nav entry for Orders
- [ ] Admin authorization tests: guest/customer denied; staff without permission denied; allowed
      role works; refund requires `orders.refund`

## G. Notifications, expiry, homepage best sellers

- [ ] Notification classes (queued): `OrderConfirmation`, `OrderStatusChanged`, `PaymentReceived`,
      `RefundProcessed`, `OrderCancelled`; mail text/views with order number + summary + link;
      tests `Notification::fake()` asserting sent to order email on each event (and not on
      rollback)
- [ ] `orders:expire-unpaid` command: select pending + payment_status pending + placed_at older
      than setting hours; cancel with reason; chunk; counts output; tests with `Carbon::setTestNow`
      (old orders cancelled+restocked, recent untouched, paid/processing untouched, idempotent)
- [ ] Schedule entries in `routes/console.php`: `orders:expire-unpaid` every 15 minutes (or
      everyFiveMinutes/15 min), `carts:prune` daily; test command schedule registration
- [ ] Homepage `best_sellers` resolver: aggregate order_items quantity over orders not in
      (cancelled, refunded), active products, config limit; tests with orders fixtures; homepage
      section renders now

## H. Quality & wrap-up

- [ ] Eager loading/N+1 review on checkout/admin orders; index usage verified
- [ ] Accessibility: checkout forms/radios/errors, admin dialogs/forms, print views
- [ ] Update `TECHNICAL_NOTES.md`, `TESTING.md`, `DATABASE_DESIGN.md`, `ARCHITECTURE.md` (if any
      endpoint detail changed), `DECISIONS.md` (refund/cancel policy, payment gateway), `PROGRESS.md`
- [ ] Full checks: tests, lint, PHPStan, TS types, build, `npm run check`
- [ ] Completion report; wait for approval
