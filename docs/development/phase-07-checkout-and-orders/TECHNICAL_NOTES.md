# Phase 07 — Technical Notes

## Schema notes (additions to DATABASE_DESIGN)

- `payments.refunded_amount_cents` unsignedBigInteger default 0 — cumulative refunded amount.
- `orders.restocked_at` nullable timestamp — set when stock was restored (cancellation or refund
  restock); prevents double restock.
- **Totals invariant update**: `discount_total_cents <= subtotal_cents`.
  - Tax-exclusive mode (`tax.prices_include_tax = false`) or tax disabled (tax_total = 0):
    `grand_total_cents = subtotal_cents - discount_total_cents + shipping_total_cents +
    tax_total_cents`.
  - Tax-inclusive mode (`tax.prices_include_tax = true`): item prices and shipping already include
    tax; `tax_total_cents` is the included tax component (informational for receipts), and
    `grand_total_cents = subtotal_cents - discount_total_cents + shipping_total_cents`.
- Migration ordering: `orders` must exist before `coupon_usages` (FK `order_id`). Create
  `addresses`, `shipping_methods`, `coupons`, `coupon_product`, `coupon_category`, `orders`,
  `order_addresses`, `order_items`, `payments`, `shipments`, then `coupon_usages` — in one
  migration `create_orders_tables` (or `create_coupons_tables` split before orders without the
  FK then add FK migration; simplest single migration file `create_orders_and_checkout_tables`
  preserving listed table set). SQLite supports adding tables with FKs in order; reversible `down()`
  drops `coupon_usages` before `orders`.

## Money & rounding

- All DB amounts integer cents; coupon percentage stored basis points (1500 = 15%).
- Half-up rounding for non-negative integers:
  `roundDiv(int $numerator, int $denominator): int => intdiv($numerator * 2 + $denominator, $denominator * 2)`.
  - `percentageDiscount = roundDiv(eligibleSubtotal * valueBps, 10000)`; cap by `max_discount_cents`
    if not null; cap by eligible subtotal; cap overall discount ≤ subtotal.
  - Exclusive tax: `tax = roundDiv(taxBase * rateBps, 10000)`.
  - Inclusive tax: `net = roundDiv(taxBase * 10000, 10000 + rateBps)`; `tax = taxBase - net`.
- Form input conversion major units string → cents via `Money::parseToCents` (validated ≤2 decimals,
  string split, no float math); display via `Money::format(int $cents, ?string $symbol = null)`.

## CheckoutCalculator

```php
final class CheckoutCalculator {
    public function quote(Cart $cart, ?ShippingMethod $method = null, ?Coupon $coupon = null): array;
}
```

Steps (order matters):

1. `subtotal_cents` = Σ (`product.price_cents` × qty) for all cart lines using current prices
   (blocking availability is validated before/at placement; calculator can operate on lines DTOs).
2. Coupon: determine `eligible_subtotal_cents` from cart lines matching coupon scope
   (`all`): all lines; `products`: `coupon_product.product_id`; `categories`:
   `product.category_id` in `coupon_category.category_id` (exact configured categories, not
   descendants — document in admin UI Phase 09). Validate min order (`min_order_cents` vs
   `subtotal_cents`), window, limits. `discount_total_cents` computed from eligible subtotal.
3. `discounted_merchandise_cents = subtotal_cents - discount_total_cents`.
4. Shipping (if method selected): `free` when `free_over_cents !== null && discounted_merchandise_cents
   >= free_over_cents`; else `rate_cents`. (Shipping is not discounted by coupons; free threshold
   is after discounts per schema.)
5. Tax (from settings): disabled → 0. Exclusive: base = discounted merchandise +
   (apply_to_shipping ? shipping : 0); tax = roundDiv(base * rate_bps, 10000); grand =
   discounted + shipping + tax. Inclusive: base = discounted merchandise +
   (apply_to_shipping ? shipping : 0); tax = base - roundDiv(base * 10000, 10000 + rate_bps);
   grand = base (tax component reported).
6. Return breakdown array: `subtotal_cents, discount_total_cents, discounted_merchandise_cents,
   shipping_total_cents, shipping_is_free, tax_total_cents, tax_rate_bps, tax_inclusive,
   tax_enabled, grand_total_cents, currency`, formatted strings, coupon summary.

`CheckoutController@show`: `shipping_method_id` from query must be an active method (else default
first active by sort_order,id); quote computed with session coupon (revalidated: if invalid →
forget + flash error). React re-fetches quote by `router.get(route('checkout.show'),
{ shipping_method_id }, { only: ['quote'], preserveState: true, preserveScroll: true,
replace: true })` on method change. Without a shipping method selected, quote shows shipping 0
with placeholder "Select shipping".

## CouponService

- Normalize code: uppercase, trim. Validation returns `CouponValidationResult` (ok, coupon|null,
  error message|reason key). Reasons: `invalid`, `inactive`, `not_started`, `expired`,
  `usage_limit`, `user_limit`, `min_order`, `no_eligible_items`.
- `usage_limit`: count `coupon_usages` joined `orders` where `orders.status != cancelled`
  (`orders` includes refunded? Refunded orders consumed coupon — count them; only cancelled
  excluded per schema). `per_user_limit`: same filtered by user_id (guest orders impossible —
  checkout requires auth; still nullable user_id handled).
- Global limit race: inside `PlaceOrder` transaction re-check with `Coupon::whereKey($id)
  ->lockForUpdate()->first()` then count usages; MySQL row lock serializes; document MySQL
  concurrency test in Phase 10.
- Checkout session key `checkout.coupon_code` (per session); apply endpoint validates against
  current cart and stores only valid codes; page load and placement revalidate; `PlaceOrder`
  forgets key on success. Logout clears session.
- `CouponUsage` created with coupon_id, user_id, order_id, discount_cents, used_at; unique order_id
  prevents double record.

## PlaceOrder transaction outline

```php
public function handle(User $user, Cart $cart, PlaceOrderData $data): Order
{
    return DB::transaction(function () use ($user, $cart, $data) {
        $cart = Cart::whereKey($cart->id)->lockForUpdate()->firstOrFail();
        $items = $cart->items()->with(['product' => fn ($q) => $q->withTrashed()])
            ->orderBy('product_id')->lockForUpdate()->get();
        // 1. blocking validation (empty, product active/not trashed, stock >= qty, max lines)
        // 2. resolve addresses (saved owned / new; optional save via AddressService)
        // 3. shipping method active; payment gateway enabled (key from data)
        // 4. coupon (lock row, revalidate, discount)
        // 5. quote via CheckoutCalculator (recompute lines with locked products)
        // 6. create Order (number retry, totals, snapshots of coupon/shipping, placed_at now,
        //    status pending, payment_status pending, user email, phone)
        // 7. order_addresses (shipping always; billing only if different)
        // 8. order_items (snapshot builder) — validate Σ line_total == subtotal
        // 9. inventory: InventoryService::decrease(product, qty, type: sale, reference: order)
        //    per line; service re-checks stock and throws if negative
        // 10. gateway->createPayment($order) (status pending, amount grand total, currency)
        // 11. coupon_usages row if coupon
        // 12. $cart->items()->delete(); session forget coupon (after commit)
        // 13. after commit: OrderConfirmation notification/event, activity log 'order.placed'
        return $order;
    });
}
```

- Locks: lock cart row + item rows + product rows referenced (via `Product::whereIn('id', $ids)
  ->orderBy('id')->lockForUpdate()->get()->keyBy('id')`) to serialize with `InventoryService`
  which itself locks products (`lockForUpdate`) — consistent lock order (products ascending id,
  then cart/item) avoids deadlocks. Document lock acquisition order.
- Product locks update row then compute from locked state via `InventoryService` (do not reuse
  stale model prices: use locked copies for totals and snapshots).
- `InventoryService::decrease(Product $product, int $qty, InventoryMovementType $type, ?Model
  $reference = null, ?User $user = null, ?string $reason = null)` should exist from Phase 03;
  verify/extend with `increase`/restock helper accepting trashed product (`withTrashed` loaded).
- Order number: `YGO-` . placed_at/now `ymd` . `-` . 6 chars from `ABCDEFGHJKLMNPQRSTUVWXYZ23456789`
  using `random_int`; retry on unique collision (max 5) inside transaction.
- Notifications/events: dispatch after commit (`DB::afterCommit(fn () => ...)` or
  `Event::dispatch` in controller after `PlaceOrder` returns; safest: `PlaceOrder` collects
  event and controller dispatches after transaction returns; listener queued). `OrderConfirmation`
  always; activity log can be written inside transaction (same DB).
- `product_snapshot` JSON per type: single (`card_name, card_type, attribute, level/rank/link,
  atk, def, set_name, set_code, set_code_printing, card_number, rarity, edition, language,
  condition, card_slug`), deck (`format, zones: {main:[{name,set_code,quantity}...],
  extra:[...], side:[...]}` summary capped or full), set product (`card_set_name, card_set_code,
  includes_full_set`), sealed (`sealed_type, set_name, language, edition, release_date,
  manufacturer`), lot (`card_count, condition, language, items:[{description/card name,
  quantity}]`), accessory (`accessory_type, brand, model, color, dimensions`), plus
  `image_path` primary image snapshot. Build via `OrderItemSnapshotBuilder` service (tested per
  type).

## Checkout addresses

- `PlaceOrderRequest` fields: `shipping_address_id` nullable int (must belong to user);
  `shipping` array required_without shipping_address_id (`first_name`, `last_name`, `company?`,
  `phone?`, `line_1`, `line_2?`, `city`, `state?`, `postal_code`, `country` size 2 uppercase,
  `label?`, `save_address` bool); `billing_same_as_shipping` bool; `billing_address_id` nullable
  (owned) required_if billing differs and no billing array; `billing` array required_without both
  when billing differs; `shipping_method_id` required exists; `payment_method` required string in
  enabled gateways; `customer_note` nullable string max 1000.
- Custom validation rule for address ownership (fail if address.user_id !== auth id) — 422 not
  403 for tampering (don't reveal). Use `Rule::exists('addresses', 'id')->where('user_id',
  $user->id)`.
- Saving new addresses: `AddressService::saveFromCheckout(User, array)` creates `addresses` row
  when `save_address` true; first address becomes default shipping (and billing if none) to make
  Phase 08 defaults sensible; do not force toggles otherwise. Address snapshot columns copied
  into `order_addresses`.
- Billing snapshot: if billing same → only `shipping` row; else `shipping` + `billing` rows.
- Phone: order.phone = shipping phone ?? user.phone; order.email = user.email snapshot.

## Order workflow details

Allowed transitions map (`OrderWorkflow`):

```
pending     => [confirmed, cancelled]
confirmed   => [processing, cancelled]
processing  => [packed, cancelled]
packed      => [shipped, cancelled]
shipped     => [delivered]
delivered   => [refunded]   // only via RefundOrder full refund, not generic status form
cancelled   => []
refunded    => []
```

- Generic `PATCH /status` accepts target in allowed map excluding `cancelled` (use cancel endpoint)
  and excluding `refunded` (use refund endpoint) → 422 "Use the cancel/refund action".
- Timestamp columns set when entering state: confirmed→confirmed_at, processing→processing_at,
  packed→packed_at, shipped→shipped_at, delivered→delivered_at, cancelled→cancelled_at,
  refunded→refunded_at. Never null previous timestamps.
- `RecordPayment`: payment (first payment row) status must be `pending` or `failed`; sets paid,
  paid_at; order payment_status = paid; if order.status === pending → transition to confirmed
  (sets confirmed_at); notification PaymentReceived; activity log. Reject when order cancelled/
  refunded or payment already paid/partially_refunded/refunded.
- `CancelOrder(Order, ?string $reason, ?User $actor)`: allowed statuses pending/confirmed/
  processing/packed (not shipped/delivered/cancelled/refunded); payment_status must be `pending`
  or `failed` (paid orders → 422 "Refund the payment before cancelling; use refund action");
  restock each order item with non-null product_id (load `Product::withTrashed()->lockForUpdate()`),
  `InventoryService::increase(... type: cancellation, reason: "Order cancelled: reason")`, set
  `restocked_at`; status cancelled, cancelled_at; activity log; OrderCancelled notification.
  Empty items with null product skip restock. Ensure no double cancel (status terminal).
- `RefundOrder(Order, int $amountCents, bool $restock, ?string $reason, ?User $actor)`:
  payment must be paid/partially_refunded; remaining = amount_cents - refunded_amount_cents;
  `1 <= amount <= remaining`; update refunded_amount_cents; status = fully refunded ? refunded :
  partially_refunded; refunded_at first set; order payment_status mirror; if fully refunded:
  order.refunded_at = now and if order.status not in (cancelled, refunded) → order.status =
  refunded (set refunded_at); if restock requested: reject if `restocked_at` not null or status
  === cancelled ("Stock already restored"); else restore via InventoryService type `return`,
  reason "Refund restock", set restocked_at. Activity log (amount, restocked, reason); notification
  RefundProcessed. Partial refund never changes order status. `refunded` order can still receive
  further refund? fully refunded → remaining 0, rejected.
- `ShipmentService::create(Order, data)`: order status must be processing/packed/shipped (paid?
  not strictly required for COD; allow; document). Create shipment with status `shipped` (default)
  and shipped_at now; if order.status !== shipped → transition processing/packed→shipped (matrix
  allows); set order.shipped_at. If order.status is pending/confirmed → validation error "Mark the
  order as processing/packed before shipping". (So admin flow: confirm → processing → packed/ship).
  `update(Shipment, data)`: update tracking/carrier/service/tracking_url/notes; status change:
  shipped (set shipped_at if null), delivered (delivered_at now), returned (delivered_at? no,
  keep null); if delivered and order.status === shipped and no shipments with status in
  pending/shipped remain → OrderWorkflow transition shipped→delivered. If status returned → no
  automatic order status change; activity log notes it.
- Activity log events: `order.placed`, `order.status_changed`, `order.payment_recorded`,
  `order.cancelled`, `order.refunded`, `order.shipment_created`, `order.shipment_updated`,
  `order.expired`.

## PaymentGateway contract

```php
namespace App\Contracts\Payments;

interface PaymentGateway {
    public function key(): string;
    public function name(): string;
    /** Create the pending payment record for an order (never marks paid). */
    public function createPayment(Order $order): Payment;
    /** Customer-facing instructions or null. */
    public function instructions(Order $order): ?string;
}
```

- `ManualGateway`: key `manual`, name "Pay by bank transfer / manual payment" (label from config/
  lang; keep English "Manual Payment"), instructions from settings
  `payments.manual.instructions` fallback "Please contact us to arrange payment. Your order will
  be processed once payment is received."; `createPayment` → payment method `manual`, gateway
  `manual`, status pending, amount order grand total, currency order currency.
- `CashOnDeliveryGateway`: key `cash_on_delivery`, name "Cash on Delivery"; instructions "Pay in
  cash when your order is delivered."; payment method `cash_on_delivery`, gateway
  `cash_on_delivery`, pending.
- `PaymentGatewayManager`: `enabledKeys()` = setting `payments.enabled_methods` filtered to known
  gateways (default both); `enabled()` returns gateway instances; `find(string $key): ?PaymentGateway`
  returns only if enabled; unknown/disabled → validation error.
- Settings service: verify Phase 01 `StoreSetting` accessor API (e.g. `settings('tax.enabled',
  false)` / `StoreSetting::get()`); document exact helper used in code; add missing defaults to
  `StoreSettingSeeder` if needed (shipping defaults, `payments.enabled_methods`, manual
  instructions, unpaid expiry hours already listed).

## Print documents

- Controller methods return `response()->view('admin.orders.invoice', [...])` (standalone HTML,
  not Inertia) with inline print CSS; layout includes `@media print` hiding print button,
  `window.print()` button, store name/contact/address from settings, invoice number = order
  number, dates, bill-to/ship-to snapshots, items table (SKU/name/snapshot attributes/qty/unit
  price/line total), totals breakdown incl. tax note (inclusive/exclusive label), coupon, shipping
  method, payment method/status, customer note. Packing slip: no prices/totals, includes qty, SKU,
  item snapshot summary, ship-to, notes, order number/date. All values escaped with `{{ }}`;
  tracking URLs not needed there.
- Tests `$this->get(route('admin.orders.invoice', $order))->assertOk()->assertSee(...)` and
  assertDontSee prices on packing slip; permission tests.

## React pages & props

- Checkout page component `storefront/checkout`; props `addresses`, `shippingMethods`,
  `paymentMethods` (key/name/instructions), `coupon` (applied summary or null), `quote`,
  `cart` (items summary), `user` (email), `selectedShippingMethodId`, `errors` (Inertia).
  Shipping change triggers `router.get(route('checkout.show'), { shipping_method_id }, {
  only: ['quote'], preserveState: true, preserveScroll: true, replace: true })`; coupon apply via
  `router.post(route('checkout.coupon.apply'), { code }, { preserveScroll: true })`; place order
  via `router.post(route('checkout.store'), formData, { onError, onFinish })`.
- Address form component reused for shipping/billing (`AddressFields`), country select with
  common countries (config list in TS or text input with maxlength 2 + datalist; prefer select of
  countries passed from server? Keep simple: ISO-2 text input uppercase + pattern; document).
  Saved addresses shown as radio cards; "Use a new address" reveals form.
- Admin pages `admin/orders/index.tsx` and `admin/orders/show.tsx`; detail page sections:
  header (order number, status/payment badges, placed date), customer info, items table with
  snapshot attributes, addresses, totals breakdown, coupon, payment panel (record payment button,
  refund form with amount/restock/reason), cancellation (confirm dialog + reason), shipment form
  + list with status update, print links, timeline of timestamps, notes. All actions `router`
  with `onError` mapping server validation errors to inline messages; `ConfirmDialog` for
  destructive cancel/refund.

## Homepage best sellers

`best_sellers` resolver:

```php
OrderItem::query()
  ->join('orders', 'orders.id', '=', 'order_items.order_id')
  ->whereNotNull('order_items.product_id')
  ->whereNotIn('orders.status', [OrderStatus::Cancelled->value, OrderStatus::Refunded->value])
  ->whereHas('product', fn ($q) => $q->where('status', ProductStatus::Active))
  ->selectRaw('order_items.product_id, SUM(order_items.quantity) as sold_qty')
  ->groupBy('order_items.product_id')
  ->orderByDesc('sold_qty')
  ->limit($limit)
  ->pluck('product_id');
```

Then load active products in that order; omit section when none (empty DB). `limit` from section
`config['limit'] ?? 8`. Test fixtures.

## Expiry command

`php artisan orders:expire-unpaid {--hours=}`: hours default setting `orders.unpaid_expiry_hours`
(48). Query `Order::where('status', OrderStatus::Pending)->where('payment_status',
PaymentStatus::Pending)->where('placed_at', '<=', now()->subHours($hours))->orderBy('id')
->chunkById(50, fn ($orders) => ... CancelOrder with reason 'Expired unpaid order', actor null)`.
Each order individually in transaction (partial failures don't abort batch); log
`order.expired`; notify OrderCancelled. Output count. Schedule in `routes/console.php`:
`Schedule::command('orders:expire-unpaid')->everyFifteenMinutes()->withoutOverlapping();`
`Schedule::command('carts:prune')->daily();`. Test schedule list via
`$this->artisan('schedule:list')` assertions or `Schedule` facade.

## Test helpers

- Checkout fixtures: user + cart with products (stock known), shipping methods, tax settings
  (via StoreSetting service), enabled gateways, coupons.
- Use `Notification::fake()`, `Queue::fake()` where appropriate (note queued listeners with
  `Queue::fake()` may prevent notifications; choose `Notification::fake()` and `Event::fake()`
  only when asserting events; queue connection sync in phpunit.xml so listeners run).
- `post(route('checkout.store'), $payload)` with `actingAs($user)`; assert redirect to
  confirmation and DB rows; `assertDatabaseHas('inventory_movements', ...)`.
- Rollback tests: e.g., cast insufficient stock after cart load via mocking? Simpler: two cart
  items where second product's stock is set to 0 right before placement (same request uses DB
  state) to assert no order rows and stock unchanged.
- Admin order tests use order factories in each status + payment states.
