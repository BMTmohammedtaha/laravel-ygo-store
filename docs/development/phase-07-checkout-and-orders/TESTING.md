# Phase 07 — Testing & Acceptance

## Automated Tests

### Pricing / tax / coupon calculators (Unit)

- Subtotal with multiple lines/quantities; current prices used.
- Shipping: method rate; free when discounted merchandise >= free_over_cents threshold; boundary
  equality is free; free_over_cents null never free; no method → shipping 0 placeholder.
- Tax disabled → 0; exclusive tax on merchandise only; exclusive with apply_to_shipping; rounding
  half-up edge amounts; inclusive mode: tax component computed correctly, grand total = discounted
  merchandise + shipping, tax not added; inclusive + apply_to_shipping; combined with discount and
  shipping free threshold.
- Coupon fixed: discount = min(value, eligible subtotal); percentage bps with half-up rounding;
  max_discount_cents cap; discount never exceeds subtotal; scope products (eligible subset only);
  scope categories (eligible subset only); scope all; no eligible items → error; min_order
  boundary (equal passes); global usage_limit (cancelled orders excluded); per_user_limit (cancelled
  excluded); inactive; not started; expired; window boundaries; code normalization; disabled/
  missing coupon ignored gracefully.
- Core invariants asserted across matrix of cases (discount ≤ subtotal, grand total formula).

### Checkout page & endpoints

- Guest GET/POST checkout → redirect to login; after login redirect intended checkout (cart merged).
- Unverified user → verification notice.
- Empty cart or cart with blocking issues → redirect `/cart` with message.
- Valid cart → Inertia `storefront/checkout` props: saved addresses (own only), active shipping
  methods sorted, enabled gateways only (disabled manual/COD excluded via settings), coupon null
  initially, quote for selected/default shipping method; `?shipping_method_id=` respected;
  inactive method id falls back/defaults safely.
- Coupon apply: valid stores code in session + flash; invalid reasons produce validation error and
  no session code; remove clears session. Page load with invalid stored coupon (cart changed)
  clears it + flashes error.
- Validation errors on POST: missing address fields, invalid country, other user's address id
  rejected, billing required when not same, invalid/inactive shipping method, disabled/unknown
  payment method, note too long; no order created/stock unchanged.
- Throttle: exceeding `checkout` rate returns 429.

### PlaceOrder

- Success: creates order (`pending`/`pending`, order_number format, email/user, totals match
  quote, shipping/coupon snapshots, placed_at), 1-2 order_addresses rows (billing only when
  different), order_items with snapshots per type & line totals, product_snapshot JSON content
  (single/deck/set/sealed/lot/accessory), stock decremented, `inventory_movements` rows type
  `sale` with reference order/user and balanced before/after, payment row pending with method/
  gateway/amount/currency, coupon_usages row when coupon, cart items deleted, coupon session
  forgotten, activity log `order.placed`, OrderConfirmation notification queued/sent to order
  email; redirect to confirmation.
- New address with save_address true creates `addresses` row (first default flags); false does not;
  saved address id owned by user snapshots values; tampered address id fails validation.
- Payment status remains pending even for manual/COD; order never paid automatically.
- Insufficient stock (one line stock reduced) → 422/redirect error, no order/payment/movement/
  coupon usage rows, cart intact.
- Product archived/became inactive before placement → failure, rollback.
- Product price changed after cart add → order uses new price; line totals recomputed.
- Coupon: expired/limit reached/disabled between apply and place → failure rollback; usage_limit=1
  with existing non-cancelled order fails; after cancelling that order, placement succeeds.
- Failure rollback completeness: e.g. simulate stock failure on second line → first line stock
  unchanged (no partial decrement).
- Confirmation page: owner 200 with order/totals/payment instructions; other customer 403; guest
  redirect; admin 200; unknown ulid 404.
- Double placement: second POST after success finds empty cart → redirect cart, no second order.
- Snapshot immutability: after placing order, update product name/price, deck cards, images →
  order items/confirmation/admin detail unchanged.

### Payment gateways

- Manager: default enabled keys both; settings disable one → excluded from checkout and rejected
  at placement; unknown key rejected; `find` returns null for disabled.
- Manual instructions from settings; COD instructions present; both create pending payment amount
  = grand total, correct method/gateway.

### Admin orders: authorization & listing

- Guest/customer/unverified denied appropriately; staff with `orders.view` can list/show/print
  but not mutate; `orders.manage` can status/payment/cancel/ship; without `orders.refund` refund
  403; admin allowed.
- Index filters: status, payment_status, date range, search order number/email/shipping name;
  pagination 25; ordering newest.
- Show props include items/addresses/payments/shipments/timestamps/notes/available transitions.

### Admin workflows

- Status transitions: every allowed edge succeeds and sets timestamp; every disallowed edge
  (including skipped states, transitions from cancelled/refunded, generic status to cancelled/
  refunded) returns 422 and leaves DB unchanged; admin permission enforced.
- Record payment: pending/failed → paid, paid_at set, order payment_status paid, pending order
  auto-confirmed with confirmed_at; notification PaymentReceived; double payment rejected;
  cancelled/refunded order rejected.
- Cancel: pending/confirmed/processing/packed unpaid orders → cancelled, cancelled_at/restocked_at,
  stock restored (+`cancellation` movements) for all item products incl. soft-deleted products,
  OrderCancelled notification, activity log; shipped/delivered → 422; paid order → 422; double
  cancel → 422; coupon usage excluded from limits after cancel.
- Refund: partial refund updates payment refunded_amount/status partially_refunded, order
  payment_status same, order status unchanged, notification; full refund sets refunded +
  refunded_at + order status refunded (from non-cancelled); over-refund / zero / negative rejected;
  refund on unpaid payment rejected; cancelled order with paid payment? (state unreachable) rejected.
- Refund restock: restores stock with `return` movement and sets restocked_at; second restock
  (after partial refund with restock, then full refund with restock) rejected/guarded; restock
  rejected when order already cancelled/restocked; without restock stock unchanged.
- Shipment: create on processing/packed sets order shipped + shipped_at, shipment row shipped;
  create on pending/confirmed rejected; create on shipped adds second shipment; tracking fields
  validated (URL http/https); update delivered sets delivered_at and order delivered when all
  shipments delivered; partial deliveries (one delivered, one shipped) keep order shipped; returned
  status recorded without order auto-delivery; permission enforced.
- Print documents: invoice 200 contains store info, order number, addresses, items, totals,
  discount/shipping/tax; packing slip 200 contains items/quantities/SKUs/addresses and does not
  contain unit prices/totals; HTML escaped (product/customer note with `<script>` rendered
  escaped); unauthorized denied.

### Notifications & expiry

- OrderConfirmation sent on placement (to order email); OrderStatusChanged sent on status change;
  PaymentReceived on record payment; OrderCancelled on cancellation/expiry; RefundProcessed on
  refund; no notifications when transaction rolls back.
- `orders:expire-unpaid`: old pending+unpaid cancelled with restock/notifications; recent pending
  untouched; paid or processing orders untouched even if old; already cancelled untouched;
  idempotent second run; custom `--hours`; setting `orders.unpaid_expiry_hours` respected.
- Schedule registration: `orders:expire-unpaid` every 15 min, `carts:prune` daily present.

### Best sellers

- Orders across statuses: cancelled/refunded excluded; paid/confirmed/shipped counted; quantities
  summed per product; only active products; limit respected; homepage section now renders data;
  empty when no orders (section omitted).

### Integration/manual

- Full happy path: add to cart → checkout (new address, shipping, coupon, manual) → place →
  confirmation → admin marks paid/confirmed → processing → packed → shipment shipped/delivered;
  notifications and ledger rows verified.
- COD path: place → admin confirms/processes/ships → delivered → record payment paid.
- Cancel path: place unpaid → admin cancel → stock restored; cart/add same item succeeds.
- Refund path: place + paid + shipped → refund partial then remainder with restock → stock
  restored, statuses correct.

## Acceptance Criteria

1. Checkout (auth + verified) creates valid pending/unpaid order with exact totals, snapshots,
   pending payment, stock decrement via ledger, coupon usage, cleared cart; confirmation owner/
   admin only.
2. Stock never negative; no partial changes on failure; concurrent oversell protection implemented
   with locks (MySQL concurrency test documented, Phase 10 automates where env available).
3. Order snapshots remain unchanged after product edits.
4. Coupon/shipping/tax math matches documented formulas across exclusive/inclusive/disabled tax
   modes and all coupon types/scopes/limits; cancellation frees usage counts.
5. Admin status matrix, payment recording, shipments, cancel (unpaid), refund (partial/full,
   optional restock, guards) all work, logged and notified; permissions enforced
   (`orders.view`/`orders.manage`/`orders.refund`).
6. Invoice/packing slip print HTML correct and escaped; packing slip hides prices.
7. `orders:expire-unpaid` cancels + restocks expired pending unpaid orders and is scheduled;
   `carts:prune` scheduled.
8. Best sellers homepage section renders real aggregates.
9. Full checks pass (`composer test`, lint, PHPStan, `npm run types:check`, `npm run build`,
   `npm run check`); completion report delivered.

## Manual Checks

- Run full checkout in browser as customer (saved/new address, billing different, shipping switch
  updates quote, coupon valid/invalid/expired, manual/COD), verify confirmation and print views.
- Admin: filter/search orders, walk status transitions, record payment, create/update shipments,
  cancel unpaid order, refund paid order with/without restock; confirm toasts/errors/disabled
  buttons and print docs in browser print preview.
- Verify stock ledger entries after place/cancel/refund; verify tail of queue for notifications
  (database queue + worker or `queue:work --once`).
- Run `orders:expire-unpaid` with seeded old order; verify cancellation/restock.
- Accessibility/keyboard pass on checkout form, admin order detail dialogs/forms; responsive check
  checkout + admin order pages at 375/768/1280.
