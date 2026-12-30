# Phase 09 — Advanced Admin Features

## Objective

Complete the remaining administration features with real data and guards: customer management and
account deactivation enforcement, coupon/banner/homepage-section/page administration, contact
message inbox, store settings (general, currency, tax, checkout, notifications, payment methods),
shipping methods CRUD, admin users and roles/permissions matrix with last-admin/system-role
guards, activity log viewer, reports, full dashboard KPIs, and notification maturity. No fake
stats or placeholder screens.

## Scope

### In scope

- **Customers** (`can:customers.view` / `can:customers.manage`):
  - `GET /admin/customers` (`admin.customers.index`): customers = users without `admin.access`
    permission via roles; filters search (name/email/phone), status active/inactive, sort newest;
    pagination 20; columns name/email/phone/orders count/registered/status/last login.
  - `GET /admin/customers/{user}` (`admin.customers.show`): 404 for staff/admin users; profile,
    roles, status, order count, total order value (non-cancelled orders), last order date,
    addresses, recent orders (paginated/latest 10 with links to admin order show), account
    created/last login.
  - `PATCH /admin/customers/{user}/status` (`admin.customers.status`): `is_active` boolean;
    cannot target staff/admin users; updates status, logs activity, sends queued
    `CustomerAccountStatusChanged` notification (deactivated/reactivated).
  - Deactivation enforcement: login blocked for inactive users (Fortify authentication pipeline)
    and existing sessions terminated by `EnsureAccountIsActive` middleware on authenticated web
    routes (logout, invalidate session, rotate remember token, redirect login with clear message).
  - Update Phase 04 dashboard customers count definition to the same "no `admin.access`" rule.
- **Coupons** (`can:marketing.manage`): resource `/admin/coupons` (index/create/store/show/edit/
  update/destroy): fields code (uppercase unique), description, type fixed/percentage, value
  (major units ↔ cents or percent ↔ basis points), min_order (major ↔ cents, optional),
  max_discount (major ↔ cents, optional), usage_limit (null = unlimited), per_user_limit (null =
  unlimited, default 1), scope all/products/categories with product/category multi-select sync
  to `coupon_product`/`coupon_category` (exact categories, no descendants — helper text),
  starts_at/expires_at (expires after starts), is_active. Index filters status
  (active/inactive/scheduled/expired), search code; show/edit display usage summary (valid usages
  count excluding cancelled, per-user counts) and usage list (order link, user, discount, date).
  Delete allowed only when no `coupon_usages` exist; otherwise validation error instructing to
  deactivate; deleting cleans pivot rows.
- **Banners** (`can:marketing.manage`): resource `/admin/banners` (index/create/store/edit/update/
  destroy): title, subtitle, required image upload (replace deletes old file; remove/replace via
  `ImageProcessor` on public disk `banners/`), link_url (optional http(s) URL or internal path
  starting `/`), link_label, placement (`BannerPlacement`), sort_order, is_active, starts_at/
  ends_at (ends after starts). Index filters placement/active; delete removes image file.
- **Homepage sections** (`can:marketing.manage`): resource `/admin/homepage-sections` (index/
  create/store/edit/update/destroy): type (`HomepageSectionType` incl. `best_sellers` now that
  resolver exists), title, subtitle, sort_order, is_active, config structured per type: limit
  (1..24) for data-driven types, product picker (`product_ids`) for `custom_products` (required);
  validation per type; index ordered by sort_order with active state. Add JSON lookup endpoint
  `GET /admin/products/lookup?q=` (`can:products.view`, rate-limited) returning id/name/ulid/sku/
  status for the picker.
- **Pages** (`can:content.manage`): resource `/admin/pages` (index/create/store/edit/update/
  destroy): slug unique alpha_dash (auto from title when blank), title, excerpt, body Markdown,
  meta_title, meta_description, is_published, published_at (set now when publishing if null).
  Reserved slugs (`about`, `faq`, `shipping-policy`, `return-policy`, `privacy-policy`, `terms`)
  cannot be deleted (validation message: unpublish instead); custom pages deletable. Index
  filters published/draft, search; changes reflect immediately on public static routes.
- **Contact messages** (`can:content.manage`): `GET /admin/contact-messages` (`admin.contact-messages.index`):
  filters status (new/read/replied), search name/email/subject; pagination 20 newest; unread
  indicator. `GET /admin/contact-messages/{contactMessage}` (`admin.contact-messages.show`): full
  message, sender info, linked user if any, timestamps. `POST /admin/contact-messages/
  {contactMessage}/read` (`admin.contact-messages.read`): marks read (status new → read, read_at
  now; idempotent). `PATCH /admin/contact-messages/{contactMessage}` (`admin.contact-messages.
  update`): status read|replied (sets read_at if null). No fake reply-sending feature.
- **Store settings** (`settings.manage`; tax group also accepts `tax.manage`):
  - `GET /admin/settings` (`admin.settings.edit`) tabs/groups: general (`store.name`,
    `store.email`, `store.phone`, `store.address`, `store.contact_recipient`, plus inventory
    `inventory.low_stock_threshold`), currency (`currency.code` 3 letters, `currency.symbol`,
    `currency.locale`), tax (`tax.enabled`, `tax.rate_bps` edited as percent 0–100 with up to 2
    decimals, `tax.prices_include_tax`, `tax.apply_to_shipping`), checkout/orders
    (`orders.unpaid_expiry_hours` 1..720), notifications (`notifications.admin_email`,
    `notifications.low_stock_enabled`), payment instructions link/tab (`payments.manual.
    instructions`). Only settings with real behavior are exposed; `checkout.require_account` is
    not exposed (checkout always requires auth in v1 — reserved/ignored; document).
  - `PATCH /admin/settings` (`admin.settings.update`): validates chosen group (or all submitted
    groups), converts percent ↔ bps and ints/bools, persists via `StoreSetting` service in
    transaction, logs `settings.updated` with changed keys only (no secrets), cache-safe (Phase 11
    caching hooks respected). Permission per group: general/currency/checkout/notifications/
    payments require `settings.manage`; tax group requires `tax.manage` (or `settings.manage`);
    reject editing groups not permitted (403/validation).
  - `GET /admin/payment-methods` (`admin.payment-methods.index`, `settings.manage`): lists known
    gateways (manual, cash_on_delivery) with enabled state and manual instructions; `PATCH
    /admin/payment-methods` (`admin.payment-methods.update`, additive route): validates at least
    one method enabled; updates `payments.enabled_methods` (JSON array) and `payments.manual.
    instructions`; logs; takes effect on checkout immediately (Phase 07 manager reads settings).
  - Verify `StoreSettingSeeder` includes defaults for every key used; align contact notification
    recipient to `store.contact_recipient` fallback `store.email` fallback
    `config('mail.from.address')` (update Phase 05 contact usage accordingly).
- **Shipping methods** (`can:shipping.manage`): resource `/admin/shipping-methods`: name, code
  (lowercase alpha_dash unique), description, rate (major ↔ cents), free_over (optional major ↔
  cents; null = never free), is_active, sort_order. Index ordered sort_order; delete allowed with
  confirmation (orders keep name snapshot; FK nullOnDelete); checkout reflects changes
  immediately.
- **Admin users** (`can:users.manage`, `/admin/users`): staff/admin users = users having at least
  one role granting `admin.access`; index shows staff/admin only (search, role filter, status,
  last login); resource create/store/edit/update/destroy:
  - Fields name, email (unique), password (required create, optional update; confirmed; strong
    rules), phone optional, roles (array, at least one role granting `admin.access`; cannot
    create pure customers here), is_active.
  - Admin-created users get `email_verified_at = now()` (can access admin immediately); admin
    email change resets verification and sends verification notification (document); deactivated
    staff blocked like customers.
  - Guards: cannot delete/deactivate self; cannot delete/deactivate/remove admin role from the
    last active admin; actor without `admin` role cannot assign/remove the `admin` role nor
    modify users holding the `admin` role (403); role changes sync `role_user`.
  - `admin` role (system) cannot be deleted/renamed; permissions of `admin` role locked
    (super-admin bypass + seeded all permissions); `customer` system role immutable.
- **Roles & permissions matrix** (`can:roles.manage`, `/admin/roles`): resource index/create/
  store/edit/update/destroy: name (slug alpha_dash unique), label, description, permissions
  grouped by `group` checkboxes; sync `permission_role`; delete only non-system roles with no
  assigned users (validation error otherwise); system roles (admin, customer) cannot be deleted or
  have name/slug changed; `admin` role permissions read-only; permission changes take effect
  immediately (Gate checks permissions live, no cached gate state issues).
- **Activity log viewer** (`can:activity.view`, `GET /admin/activity-logs`): filters event
  (distinct event select or prefix), user, subject type, date from/to, search event/description;
  newest first; pagination 30; detail properties pretty JSON; read-only. React page.
- **Reports** (`can:reports.view`, `GET /admin/reports` with `section` query: sales, products,
  inventory — tabs):
  - Sales: daily orders count + net revenue for selected period (7/30/90 days, default 30) with
    accessible table + lightweight CSS/SVG bar chart (no new chart dependency); summary totals.
  - Products: best sellers (non-cancelled/non-refunded orders: qty sold, line revenue, product
    link) top 20; sales by product type; sales by category (current product category, snapshot
    type fallback; null product → Uncategorized).
  - Inventory: low stock/out-of-stock active products (effective threshold = product override ??
    global `inventory.low_stock_threshold`), sorted stock asc with links; inventory movements
    list (filters type, product, date range; pagination 30) with product, delta, before/after,
    type, reason, reference, user, date.
  - Revenue definition (documented in TECHNICAL_NOTES + UI label): net revenue = Σ
    (`payments.amount_cents` − `payments.refunded_amount_cents`) for payments with status
    `paid`/`partially_refunded`/`refunded` on orders whose status is not `cancelled`, attributed
    to `orders.placed_at` date.
- **Full admin dashboard KPIs** (`can:dashboard.view`): stats derived from real data: total orders
  (non-cancelled), pending orders, orders awaiting processing/shipment (confirmed/processing/
  packed), net revenue all time, net revenue this month, average order value (net revenue ÷ count
  of orders with paid/partially_refunded/refunded payment), customers count (no `admin.access`),
  products total/active/low stock/out of stock, counts by type; recent orders (latest 8) with
  links; recent activity (latest 10) with link to viewer; catalog counts retained from Phase 04.
  Empty DB → zeros/empty states; no fake values.
- **Notification maturity**: `LowStockNotification` (queued, to `notifications.admin_email`
  fallback `config('mail.from.address')`) fired from `InventoryService` when
  `notifications.low_stock_enabled` and a product transitions from at/above threshold to below
  threshold (or to zero) on stock-decreasing movements (sale/adjustment/damage/import negative)
  — documented, no spam on every movement; `CustomerAccountStatusChanged` (queued) on
  activate/deactivate; ensure `ContactMessageReceived` recipient key aligned; all notifications
  use database queue and mail; mail subjects/texts include order/customer context without
  sensitive data.
- **Admin navigation**: grouped permission-filtered sidebar (Dashboard, Orders, Products, Cards,
  Card Sets, Categories, Reference data, Customers, Coupons, Banners, Homepage Sections, Pages,
  Contact Messages, Shipping Methods, Store Settings, Payment Methods, Users, Roles, Activity
  Logs, Reports, Import history) — every link live now; responsive mobile nav.

### Out of scope

- New payment gateways, guest checkout, multi-currency, email reply composer for contact messages,
  RMA/returns workflow, advanced analytics beyond listed reports, chart library dependency.

## Approach

1. Settings coverage audit across Phases 05–07 (`StoreSetting` keys used vs seeded); align
   contact recipient + seeder defaults; add low-stock hook in `InventoryService`; add
   account-status enforcement (Fortify auth + middleware) + notifications; tests.
2. Implement admin controllers/requests/actions for customers, coupons, banners, homepage
   sections, pages, contact messages, shipping methods, settings/payment methods, users, roles,
   activity logs, reports, dashboard update; policies/guards; product lookup JSON for picker.
3. Build React admin pages/components (settings tabs, permission matrix, product picker, image
   uploader reuse, usage tables, reports tables/bars, dashboard KPI cards), grouped nav.
4. Tests per admin area + guards + effects on public/checkout behavior; permissions matrix tests
   with staff roles; accessibility/responsive; full checks; docs; completion report.

## Deliverables

- Controllers/requests/actions for all admin areas, Fortify/middleware account enforcement,
  `LowStockNotification`/`CustomerAccountStatusChanged`/`SettingsUpdated` activity logging, product
  lookup endpoint, React admin pages (customers, coupons, banners, homepage sections, pages,
  contact messages, settings, payment methods, shipping methods, users, roles, activity logs,
  reports, updated dashboard), updated admin nav, tests.

## Dependencies

- Phase 02 RBAC/permissions/roles/fortify; Phase 04 admin shell/activity logger/product lookup
  inputs/card references; Phase 05 content tables/homepage/contact; Phase 07 orders/payments/
  gateways/notifications/shipping; Phase 08 account/address defaults; Phase 01 settings.

## Risks

- Authorization escalation — non-admin staff with `users.manage`/`roles.manage` must not grant
  themselves `admin` role or edit admin users; enforce actor-is-admin guards server-side and test.
- Last-admin lockout — guard role removal, deactivation, deletion of last active admin; test
  both blocked and allowed paths (two admins). System roles immutable; admin permissions locked.
- Deactivation enforcement gaps — block at login (Fortify pipeline incl. 2FA? authenticateUsing
  runs before 2FA; covers) and kill active sessions via middleware; test both; remember-me
  cookie rotation.
- Settings type/format conversion — percent ↔ bps (2 decimals), major ↔ cents, bools/ints
  normalization; validation per group; permission per group; changed-keys-only activity logging;
  ensure checkout/formatting/gateway behavior actually reads updated settings (tests).
- Revenue metric ambiguity — one documented formula used by dashboard + reports; tests with
  paid/partially_refunded/refunded/unpaid/cancelled fixtures; UI labels explicit ("Net revenue").
- Coupon deletion destroying usage history — restrict delete when usages exist; deactivate
  instead; test.
- Homepage `custom_products` picker — validate ids exist/active behavior; picker endpoint
  permission + throttle + pagination; no stale config on deleted products (filter active at
  render, already Phase 05).
- Settings caching/invalidation — Phase 11 adds caching; `StoreSetting::set` must invalidate any
  cache; document hook now (simple in-memory/array cache keyed, or no cache until Phase 11) to
  avoid stale settings after update in tests.
- Report query performance — aggregate in SQL with indexes; date grouping portable SQLite/MySQL
  (`whereBetween placed_at`, group in PHP by date after selecting rows vs `DATE()` SQL — prefer
  PHP grouping from `selectRaw` date? Use `DB::raw('DATE(placed_at)')` works on both SQLite and
  MySQL; tests on SQLite). Pagination on movements.
- Contact/pages XSS — Markdown sanitized server-side (Phase 05 renderer); admin previews not
  required; banner link validation prevents `javascript:` URLs.
- Admin-created staff verification/lockout — document email change reset behavior; tests.

## Exit Criteria

- All new admin pages functional with real data, permission-filtered nav and route middleware;
  every listed admin area has feature tests (CRUD/validation/authorization/effects).
- Customer deactivation blocks login and active sessions; reactivation restores access;
  notifications sent and logged; dashboard customers count consistent.
- Coupon admin supports all fields/scopes/schedules and usage display; deletion restrictions
  enforced; checkout validation uses same engine (regression).
- Settings/payment methods/shipping methods updates take effect immediately on checkout/formatting;
  group permissions enforced; seeder complete.
- Users/roles guards tested: self-protection, last-admin, system roles, admin-role assignment
  restriction, role deletion with users blocked.
- Activity viewer filters work; reports match seeded fixtures; dashboard KPIs match documented
  revenue definition with no fake values.
- Low stock and account status notifications fire under documented conditions.
- Full checks pass; docs updated; completion report delivered for approval.
