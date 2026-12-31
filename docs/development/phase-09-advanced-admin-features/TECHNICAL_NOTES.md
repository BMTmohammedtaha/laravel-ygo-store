# Phase 09 — Technical Notes

## Implementation decisions and verified behavior

- Revenue is the sum of paid, partially refunded, and refunded payment amounts less each
  payment's refunded amount, on orders not cancelled, attributed to `orders.placed_at`. Order
  counts in sales reports include all non-cancelled placed orders, whether paid or not. Product
  category reporting uses the product's current category; deleted or missing products are
  grouped as Uncategorized.
- Customer scope is based on the live `admin.access` permission granted through roles. The
  dashboard and customer manager use the same scope. Inactive accounts are rejected by Fortify
  and active sessions are logged out by middleware with the remember token rotated.
- The `admin` and `customer` roles are immutable. Non-admin staff cannot assign or remove the
  `admin` role or modify users holding it. Self-deactivation/deletion and last-active-admin
  removal/deletion are rejected.
- Coupon category pivot uses `coupon_category.category_id`; its relationship explicitly names
  that key. Coupons with usage history cannot be deleted. Contact notifications resolve recipient
  as `store.contact_recipient`, then `store.email`, then configured mail sender.
- `checkout.require_account` remains reserved and is not exposed: checkout requires an account in
  this release.
- Settings writes use the StoreSetting service and log changed key names only. Reads reflect
  writes immediately; no setting cache is introduced in this phase.

Automated acceptance coverage is in `TESTING.md`. Responsive, keyboard, and browser workflow
review still requires a browser session and is not recorded as passed here.

No new core tables/migrations expected (uses existing `store_settings`, RBAC tables, content/
orders/payments tables, `activity_logs`, `imports`). If an index is added for reports, document
it in DATABASE_DESIGN.

## Settings service usage audit

- Access settings exclusively via `StoreSetting` service/helpers built in Phase 01 (`get(key,
  default)`, `set(key, value, type)` / `setMany`). Keys used across phases (verify against
  seeder): `store.name`, `store.email`, `store.phone`, `store.address`, `store.contact_recipient`,
  `currency.code`, `currency.symbol`, `currency.locale`, `tax.enabled`, `tax.rate_bps`,
  `tax.prices_include_tax`, `tax.apply_to_shipping`, `inventory.low_stock_threshold`,
  `orders.unpaid_expiry_hours`, `notifications.admin_email`, `notifications.low_stock_enabled`,
  `payments.enabled_methods` (JSON array), `payments.manual.instructions`. `checkout.
  require_account` reserved/ignored in v1 (checkout always auth); do not render in UI.
- Contact recipient resolution: `store.contact_recipient ?: store.email ?: config('mail.from.
  address')` (update Phase 05 `ContactController`/notification recipient accordingly; keep
  tests aligned).
- Admin email for low stock: `notifications.admin_email ?: config('mail.from.address')`.
- Tax percent conversion: input percent (string/number, 0–100, ≤2 decimals) → bps = percent ×
  100 via string-safe helper (`Money::percentToBps`). Validation: `numeric|between:0,100` +
  decimal precision ≤2.
- Money inputs: major-unit decimal strings → cents via `Money::parseToCents` (Phase 07 helper);
  outputs formatted for form defaults.
- `StoreSetting::set/setMany` wraps writes in transaction and calls a cache-invalidation hook
  (no-op in Phase 09, backed by cache in Phase 11); tests confirm immediate reads reflect updates.
- Settings update request validates only submitted group(s): group tab posts `group` + fields;
  controller checks permission for that group (`tax` → `tax.manage` OR `settings.manage`; others
  `settings.manage`), validates per-group rules, converts, saves, logs `settings.updated` with
  changed key names (values only for non-sensitive keys; no payment secrets exist).
- Payment methods page: `PaymentGatewayManager::known()` (all registered gateways regardless of
  enabled) vs `enabled()`; update validates `enabled_methods` array subset of known keys, min 1,
  unique; manual instructions string nullable max 2000; persists both; logs `settings.updated`.
  Route: `GET /admin/payment-methods` + `PATCH /admin/payment-methods` (additive to route map).
- Reserved static slugs: `about`, `faq`, `shipping-policy`, `return-policy`, `privacy-policy`,
  `terms` (constant in `Page` model or config).

## Customers scope

```php
User::query()->whereDoesntHave('roles', fn ($q) =>
    $q->whereHas('permissions', fn ($p) => $p->where('name', 'admin.access')));
```

- Applies to `/admin/customers` index/show/status targets; staff/admin user ids → 404 on show/
  status.
- Update `Admin\DashboardController` customer count to the same query (replace Phase 04 "no
  admin role" definition; update Phase 04 tests accordingly).
- Show aggregates: `orders_count` (all orders? non-cancelled? display both? Use
  `orders_count` = total orders placed by user; `orders_value_cents` = sum grand_total of orders
  where status not in (cancelled, refunded) — label "Order value (excl. cancelled/refunded)";
  `last_order_at` = max placed_at; recent orders latest 10 with `ulid, order_number, status,
  payment_status, grand_total_cents, placed_at`).
- Status update: `is_active` boolean required; target customer only; log `customer.status_changed`
  properties `{is_active, previous}`; notify `CustomerAccountStatusChanged($user, bool active)`
  queued to customer email.

## Inactive account enforcement

- Fortify: customize authentication in `FortifyServiceProvider::boot()`:

```php
Fortify::authenticateUsing(function (Request $request) {
    $user = Auth::getProvider()->retrieveByCredentials($request->only('email', 'password'));
    if (! $user || ! Auth::getProvider()->validateCredentials($user, $request->only('password'))) {
        return null; // Fortify throws standard validation error
    }
    if (! $user->is_active) {
        throw ValidationException::withMessages([
            'email' => __('This account has been deactivated. Please contact support.'),
        ]);
    }
    return $user;
});
```

  Verify Fortify version/API supports `authenticateUsing` (it does; returns user to 2FA pipeline
  when enabled). Alternative if starter overrides pipeline: custom action in
  `Fortify::authenticateThrough` replacing `AttemptToAuthenticate`; document chosen approach after
  inspecting starter (Phase 02 notes Fortify 1.45). Tests: inactive login fails with message, no
  session/auth; active login proceeds (incl. 2FA if configured).
- Middleware `EnsureAccountIsActive` (alias `active.account` or appended after `auth` in web
  group for authenticated requests; register in `bootstrap/app.php` `web` group after
  `StartSession`/`AuthenticateSession` or on route groups `account`, `admin`, `settings`, `teams`):
  if `$request->user() && ! $request->user()->is_active`: `Auth::logout()`, invalidate session,
  regenerate token, rotate remember token (`$user->forceFill(['remember_token' =>
  Str::random(60)])->save()`), redirect `route('login')->withErrors(['email' => deactivated
  message])`. For Inertia requests, redirect works (Inertia follows 302; 409 only for non-GET).
  Test with deactivated user mid-session hitting `/account` and `/admin` → redirected login,
  logged out.
- Reactivation: login works immediately; no cache of activation state.

## Coupon admin details

- Request normalization: `code` uppercase/trim; `scope` enum; `type` enum; `value`:
  - fixed: major decimal → `value` = cents (≥ 1 cent);
  - percentage: percent decimal (0.01–100, ≤2 decimals) → `value` = bps (10.00% → 1000; 100% →
    10000).
  Display conversion in form defaults (cents → major string; bps → percent string).
- Scope items: `product_ids` required_if scope=products (`array`, each exists:products,id),
  `category_ids` required_if scope=categories (exists:product_categories,id); other scopes ignore;
  sync pivot tables on store/update; category ids exact (helper text in UI "Subcategories are not
  included").
- Dates: `starts_at`, `expires_at` nullable date/datetime (`after:starts_at` when both); form
  datetime-local strings; store as datetime. Index status filter computed in SQL/PHP:
  `active` = is_active && (starts null || <= now) && (expires null || >= now); `scheduled` =
  is_active && starts > now; `expired` = expires < now; `inactive` = !is_active.
- Usage summary: query `CouponUsage` joined orders where orders.status != cancelled; total count,
  per-user counts (top/listed), list with order_number/order ulid link, user name/email, discount,
  used_at. Display `usage_limit` remaining; `per_user_limit`.
- Delete: if `coupon_usages()->exists()` → `ValidationException` "This coupon has been used and
  cannot be deleted. Deactivate it instead."; else delete (pivots cascade / detach).
- Coupon engine (Phase 07) unchanged; admin tests call `CouponService`/checkout to confirm new
  coupons work end-to-end (e.g. create percentage coupon, apply at checkout with scope).

## Banners, sections, pages, contact messages

- Banner image uploads: `ImageProcessor` (Phase 03/04 service) → `banners/{ulid or id}/...`;
  validation `image|mimes:jpg,jpeg,png,webp|max:5120` required; on replace/delete remove old file
  via `Storage::disk('public')->delete`; store `image_path` (+ any variant metadata used by
  ImageProcessor). Link URL validation: custom rule `url` with `http`/`https` scheme OR string
  starting with `/` and not `//` (prevent protocol-relative); max 2048. Index filters placement,
  active; ordering sort_order,id.
- Homepage section config validation by type:
  - Data-driven types (`featured_products`, `new_arrivals`, `best_sellers`, `popular_cards`,
    `featured_sets`, `sealed_promotions`, `accessories`, `category_nav`): `config.limit` nullable
    integer 1..24 (default 8 in resolvers if absent);
  - `custom_products`: `config.product_ids` required array min 1 max 24, each exists:products,id;
    normalize unique ints preserving order;
  - Reject unknown keys (whitelist config keys per type); React form shows only relevant fields.
  - Product lookup endpoint: `GET /admin/products/lookup?q=` (route name
    `admin.products.lookup`, before resource `{product}` route), middleware `can:products.view`,
    `throttle:60,1`; validation q nullable string max 100; returns `{data: [{id, ulid, name, sku,
    status}]}` active-first, limit 20, search `search_name LIKE`/SKU; tests for permission,
    validation, results. Used by `ProductPicker` component (debounced combobox multi-select).
- Pages: slug auto `Str::slug(title)` when blank; validation `alpha_dash|max:100|unique` ignoring
  self; reserved slugs constant; delete reserved → validation error; publish: when `is_published`
  true and `published_at` null → now; unpublishing keeps published_at; public `Page::published()`
  scope already respected (Phase 05).
- Contact messages: index `status` filter (`new|read|replied`), `q` search name/email/subject,
  pagination 20, newest first, columns status/sender/subject/date; show marks nothing
  automatically (explicit read action); `markRead`: if status new → read + read_at now; if
  already read/replied no-op; `updateStatus`: status read|replied; sets read_at if null; log
  activity `contact_message.read/replied`? optional; keep simple log status updates.
  Routes additive `PATCH /admin/contact-messages/{contactMessage}` documented in route map.

## Shipping methods

- Fields: name required max 100; code required alpha_dash lowercase unique (normalize
  `Str::slug`/lower); description nullable max 255; rate_cents from `rate` major (≥0); free_over
  nullable major (≥0, null allowed); is_active bool; sort_order int ≥0. Index sorted
  sort_order,id. Delete allowed (confirm); orders retain `shipping_method_name` snapshot and
  `shipping_method_id` nullOnDelete. Tests: validation, CRUD, checkout uses new/updated active
  methods, deactivated not offered in checkout.

## Admin users & roles guards

- Staff/admin scope: `User::whereHas('roles.permissions', fn ($q) => $q->where('name',
  'admin.access'))` for index/show/edit/update/destroy targets (pure customers → 404). New user
  validation roles: array min 1, each exists roles id/name, and resulting roles must include at
  least one role whose permissions include `admin.access` (validation error otherwise).
- Field rules: name required max 255; email required lowercase email unique ignore self; phone
  nullable regex; password required create / nullable update, confirmed, `Password::default()`
  (via starter rules), max 255; roles required array; is_active boolean.
- Create: set `email_verified_at = now()`; attach roles; log `admin_user.created`.
- Update: if email changed → `email_verified_at = null`, send verification notification
  (`sendEmailVerificationNotification()`), document lockout-until-verified behavior (staff hits
  `verified` middleware verification notice); other fields update; password only when provided;
  roles sync; log changed keys (no password).
- Guards (checked in controller/actions with clear 403/422):
  - `cannot delete/deactivate self`: `$target->is($request->user())` and request sets is_active
    false or delete → validation error/403 ("You cannot deactivate/delete your own account.").
  - Last active admin: helper `isLastActiveAdmin(User $target): bool` = target has role `admin`
    && target active && count of other active users with role `admin` === 0. Block deleting,
    deactivating, or removing `admin` role from target. (`admin` role identified by name `admin`.)
  - Actor authorization for admin role: `$actorIsAdmin = $request->user()->hasRole('admin')`
    (Gate::before gives admins all permissions; a staff role could also hold `users.manage`).
    If !$actorIsAdmin: assigning/removing `admin` role or editing/deleting target with `admin`
    role → 403. (Also prevent actor from adding `admin` role to self via roles sync.)
  - Role changes sync via `roles()->sync($ids)`; ensure at least one admin.access role remains
    for any active staff user? Validation: roles min 1 admin.access role on all users managed
    here (so removing all staff roles from a staff user rejected — prevents orphan access; their
    user remains as customer-like but can't access admin; maybe allow? Simpler: keep validation
    requiring admin.access role; to demote staff, delete user? Hmm staff who becomes customer:
    could allow zero admin.access roles if removing all → user becomes customer (appears in
    customers). That's useful. Decide: allow removing all roles → user becomes customer; guard
    still enforces last-admin and self rules; update validation: roles can be empty? Then create
    with no admin.access role? Disallow on create (staff only) but allow demotion on update when
    actor admin? Simpler consistent: validation requires at least one admin.access role on both
    create and update → staff cannot be demoted to customer via users page (would need delete/re-
    create or DB; acceptable? That's a limitation but clean). I'll go with: update allows empty
    roles only if actor is admin and target not self and not last admin → demotes to customer;
    document. Hmm adds complexity. Alternative keep strict: users page manages staff only; roles
    min 1 admin.access required. Deactivating staff handles departure; demotion not required.
    Choose strict min 1 admin.access role, document.)
- Roles resource: name (slug) alpha_dash unique max 50; label required max 100; description
  nullable; permissions array of existing permission ids grouped; sync. Guards:
  - system roles (`is_system` true: `admin`, `customer`): cannot delete; name/label changes
    rejected (validation error "System roles cannot be modified"); `admin` role permissions
    locked/read-only (ignore/reject permission updates; UI disabled "All permissions (super
    admin)").
  - `customer` role permissions editable? System role immutable → lock name and delete; allow
    permissions? Customer should never have admin permissions; lock customer permissions too
    (keep none). So both system roles: name/label/description/permissions read-only (label/
    description maybe editable? keep immutable for safety), only view. Document.
  - Delete non-system role: blocked if `users()->exists()` ("Reassign users before deleting this
    role"); else delete (permission_role cascade).
  - New roles: any permissions subset; creating a role with `roles.manage`/`users.manage` by
    non-admin staff: allowed? Risk escalation: staff with roles.manage could create role with
    admin.access and assign to self? Already has users.manage maybe; guard for admin role
    assignment still blocks `admin` role name, but granting themselves `roles.manage` etc.
    via new role then users.manage assignment → privilege escalation. Mitigate: non-admin staff
    with `roles.manage` can only manage roles/permissions they themselves have? Complex. Simpler
    policy: only users with `admin` role may create/edit/delete non-system roles (permission
    `roles.manage` still required for route; non-admin with roles.manage gets 403 on mutations)?
    That makes roles.manage only usable by admin, which is fine and safe; document: role mutations
    require actor to have `admin` role (in addition to `roles.manage`), and users.manage
    mutations on admin users/roles require admin actor. UI hides action buttons for non-admin in
    that case (server enforces). Test: staff with roles.manage + users.manage but non-admin gets
    403 on role create/update/delete; can view index? Allow index read with roles.manage; block
    mutations. Good.
  - Permissions list grouped by `group` alphabetically; matrix UI groups with group headers,
    checkboxes named `permissions[]`.

## Activity logs

- Query `ActivityLog::with('user:id,name,email')` filters: `event` (exact match or prefix from
  group select — use exact event or `where('event','like',$event.'%')`? Use exact select of
  distinct events + optional free `event` contains search), `user_id`, `subject_type`, `from`,
  `to` (created_at date range inclusive), `q` (event/description contains). Pagination 30; order
  created_at desc, id desc. Props: user name/email, event, description, subject_type/short,
  subject_id, properties, ip_address, created_at. Only `activity.view` permission. No mutations.

## Revenue & reports

- **Net revenue definition** (single source of truth `OrderMetrics`/`ReportService`):
  `net_revenue = SUM(payments.amount_cents - payments.refunded_amount_cents)` over `payments`
  where `status IN ('paid','partially_refunded','refunded')` and joined `orders.status !=
  'cancelled'`, date attributed to `orders.placed_at`.
- Dashboard KPIs (`ReportService::dashboardKpis()`):
  - `orders_total` = count orders where status != cancelled;
  - `orders_pending` = count orders status = pending;
  - `orders_in_progress` = count status in confirmed/processing/packed;
  - `net_revenue_all_time_cents`, `net_revenue_this_month_cents` (placed_at between startOfMonth
    and now);
  - `paid_orders_count` = count orders with payment status in paid/partially_refunded/refunded
    and order status != cancelled; `average_order_value_cents` = paid_orders_count > 0 ?
    roundDiv(net_revenue_all_time_cents, paid_orders_count) : 0 (document: net revenue / paid
    orders count);
  - `customers_count` = no admin.access; `products_total`, `products_active`, `low_stock_count`,
    `out_of_stock_count` (active products stock <= threshold incl. 0 for low stock? Define
    `low_stock_count` = active products with 0 < stock <= effective threshold; `out_of_stock_count`
    = active products stock = 0; dashboard shows both); `counts_by_type`;
  - `recent_orders` latest 8; `recent_activity` latest 10.
- Reports:
  - Sales: input `days` in 7|30|90 (invalid → 30); range start = today->subDays(days-1)
    startOfDay; query payments/orders grouped by `DATE(orders.placed_at)` (SQLite/MySQL both
    support `DATE()`), fill missing days with zero; return `series: [{date, orders_count,
    net_revenue_cents, formatted}]`, totals. Orders count per day = non-cancelled orders placed
    that day (all orders placed, regardless payment) — document distinction (orders count vs net
    revenue).
  - Products: best sellers top 20 from `order_items` joined `orders` where orders.status not in
    (cancelled, refunded): sum quantity, sum line_total_cents grouped by product_id +
    product_name snapshot fallback (group by `order_items.product_id` nullable → for null use
    snapshot name group? simplify: group by product_id/product_name; null product rows grouped
    by product_name); include product link if product exists. Sales by type: order_items joined
    orders (same exclusion) sum line_total group by product_type snapshot. Sales by category:
    join products + product_categories on order_items.product_id (null → "Uncategorized" with
    left join); sum line_total; snapshot fallback: if product null → Uncategorized. Document
    category uses current product category.
  - Inventory: low stock list active products where stock_quantity <= COALESCE(low_stock_threshold,
    global) order by stock asc, include out of stock; movements query filters `type`, `product`
    (id), `from`, `to`, pagination 30 newest, with product name (withTrashed), user name; link to
    admin product ledger.

## React admin pages & components

- New pages: `admin/customers/index.tsx`, `show.tsx`; `admin/coupons/index.tsx`, `create.tsx`,
  `edit.tsx`, `show.tsx`; `admin/banners/*`; `admin/homepage-sections/*`;
  `admin/pages/*`; `admin/contact-messages/index.tsx`, `show.tsx`; `admin/settings/edit.tsx`
  (tabs, only permitted groups shown via props `can`/groups); `admin/payment-methods/index.tsx`;
  `admin/shipping-methods/*`; `admin/users/*`; `admin/roles/*`; `admin/activity-logs/index.tsx`;
  `admin/reports/index.tsx` (tabs); update `admin/dashboard.tsx`.
- Shared: `FormField`/`Select`/`Textarea` reuse, `ImageUploader` reuse (single-image variant),
  `ProductPicker` + `CategoryMultiSelect` (checkbox list with depth), `ConfirmDialog` reuse,
  `StatusBadge` with order/customer/coupon/contact statuses, `MoneyInput`/`PercentInput`
  helpers, `ReportBarChart` (accessible table + CSS bars), `SettingsTabs`.
- Server props: `meta`, filters, options; `useForm` for forms with `transform` conversions
  minimal (server accepts major strings/percent as documented; forms display server-provided
  values formatted).
- Nav config: grouped sections with permission keys; React receives `auth.user.permissions`
  (shared from Phase 02?) or computed `adminNav` prop from server (preferred: server filters by
  `Gate::allows` per item so client can't miscompute; pass `navigation` shared prop only for
  admin routes). Ensure visible nav matches accessible routes (tests optional).
- Confirm destructive actions; inline validation errors from server; success flash toasts.

## Test data notes

- Use factories for orders/payments with states; create payments with paid/refunded amounts to
  verify net revenue.
- For time-based reports, freeze time with `Carbon::setTestNow` / `$this->travelTo`.
- Role/user tests: create staff role with specific permissions (`Role::create` + sync
  permissions), assign to user; actingAs checks route allowed/403; admin role users bypass via
  Gate::before.
- `EnsureAccountIsActive` tests must hit a route in web group with auth; ensure middleware
  registered for relevant groups.
- Performance: reports tests small fixtures; SQLite `DATE()` works.

## Potential pitfalls

- Changing settings should not require cache clear in tests; if settings service caches in
  memory per request, set() must update/invalidate immediately.
- Currency change while orders/carts exist: existing orders/carts keep their `currency` column;
  display settings-driven symbol only for current store defaults; format existing orders using
  order.currency (store symbol? Symmetric: format with current symbol for simplicity; document
  single-currency store, currency change is exceptional).
- `admin.access` permission lookup: roles loaded/cached per user; after role sync in tests, use
  fresh user instance.
- Customers count change may break Phase 04 dashboard test assertions; update those tests.
- Contact recipient alignment may require updating Phase 05 tests (key names).
- File cleanup on banner replace/delete uses `Storage::fake('public')` assertions.
- Ensure route order: `/admin/products/lookup` declared before `/admin/products/{product}`;
  `/admin/contact-messages/{contactMessage}/read` static segment fine.
