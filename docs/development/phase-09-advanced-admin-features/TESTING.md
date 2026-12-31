# Phase 09 — Testing & Acceptance

## Automated run — 2026-12-31

- `php artisan test`: **passed**, 208 tests and 1,855 assertions.
- `vendor/bin/pint --test`: **passed**.
- `vendor/bin/phpstan analyse --memory-limit=1G --no-progress --debug`: **passed**, 0 errors.
- `npm run types:check`: **passed**.
- `npm run build`: **passed**. Build reports the existing optional `fontaine` warning and a
  large app chunk warning; neither prevents output.
- `npm run check`: **passed** after applying the repository formatter. The first run identified
  formatting issues and unused imports in touched account/admin UI; those were corrected.

PHP emits a local Redis extension API mismatch warning at startup. Tests and static checks pass;
the app uses the configured database-backed services in the test environment.

Manual browser checks in the final section remain outstanding: responsive viewports, keyboard
navigation, and end-to-end staff/settings/content workflows.

## Automated Tests

Authorization for every new admin route: guest redirect, customer 403, staff missing permission
403, staff with permission allowed, admin allowed (grouped per area; spot-check every route).

### Customers & deactivation

- Index lists only customers (users without `admin.access`), filters search/status, pagination;
  staff/admin users absent from index; show/status on staff/admin id → 404.
- Detail props: profile, order count/value (non-cancelled/refunded excluded), recent orders own
  only, addresses.
- Status update deactivates/reactivates; activity log; `CustomerAccountStatusChanged` queued
  notification; validation boolean required.
- Inactive user login blocked with validation message (no auth session); active user login works;
  2FA-enabled inactive user blocked.
- Deactivated user with active session hitting `/account` or `/admin` → logged out, redirected to
  login with error; remember token rotated; reactivated user logs in normally.
- Dashboard/customer list customer counts use new definition (consistent in both places).
- Permission tests: `customers.view` vs `customers.manage` (index/show vs status PATCH).

### Coupons

- CRUD all fields; code normalized uppercase + unique; fixed value major→cents; percentage
  percent→bps; min order/max discount conversions; usage/per-user limits nullable; scope
  all/products/categories with pivot sync (updating scope clears old pivots); date validation
  (expires after starts); index filters by status (active/inactive/scheduled/expired) + search.
- Show/edit usage summary excludes cancelled orders; usage list contains order link/user/discount
  date; remaining usage computed.
- Delete blocked with usages (message, row remains); delete without usages succeeds and removes
  pivots.
- End-to-end: admin-created coupon applied at checkout (via `CouponService`) validates and
  discounts correctly; deactivated coupon rejected; permission `marketing.manage`.

### Banners

- Create with image stores file + row; replace deletes old file + stores new; delete removes row +
  file; validation requires image/valid mime/size, link must be http(s) or `/...` (`javascript:`
  rejected), ends after starts, placement enum; index filters; permission tests.
- Public homepage reflects new active banner/schedule (regression with Phase 05 test).

### Homepage sections

- CRUD per type; limit validation (1..24); `custom_products` requires product_ids (valid ids);
  invalid config rejected; ordered index; toggling active changes public homepage sections
  (regression); best_sellers type allowed.
- Product lookup endpoint: requires `products.view` (customer 403), q validation, returns active/
  draft matches limited 20, rate limit present; tests for search by name/SKU.

### Pages

- Create slug auto from title, custom slug, duplicate slug error; publish sets published_at once;
  unpublish hides public route; reserved slugs cannot be deleted (error), custom page delete
  succeeds; public static/custom page reflects update immediately; validation; permission
  `content.manage`.

### Contact messages

- Index filters status/search/pagination newest; show full message; mark read transitions new→
  read with read_at (idempotent); status update read|replied with read_at set; invalid status
  rejected; permission tests.

### Settings & payment/shipping methods

- Each settings group validates (invalid email/currency length/tax percent range/unpaid hours
  range/threshold integer); updates persisted as typed values; conversion percent↔bps and
  major↔cents round-trips in form defaults and DB.
- Group permission enforcement: staff with `tax.manage` can update tax group but not general;
  `settings.manage` can update general/currency/checkout/notifications/payments but not tax
  (unless also tax.manage) — tests match rule; guest/customer 403.
- Effects: tax toggle/rate changes checkout quote; currency symbol affects formatted prices;
  unpaid expiry hours changes `orders:expire-unpaid` behavior; threshold changes low-stock count/
  report; manual instructions appear on checkout/confirmation; low-stock toggle; contact
  recipient used by contact notification; activity log records changed keys only.
- Payment methods page: lists both gateways with enabled state; update toggles enabled methods
  (at least one required, unknown rejected), updates instructions; checkout offers only enabled;
  disabled gateway rejected at placement; logs.
- Shipping methods CRUD validation (code unique/normalized, rate ≥0, free_over nullable ≥0),
  ordering, deletion, checkout reflection (new/inactive), permission `shipping.manage`.

### Admin users & roles

- Users index only staff/admin users (admin.access roles); search/role filter; show/edit target
  customer → 404.
- Create staff: roles required with admin.access role (customer-only role rejected), email
  verified now, password hashed, roles attached, is_active; duplicate email/weak password
  validation.
- Update: password optional (unchanged when blank, changes when provided), roles sync, phone/
  name; email change resets email_verified_at + sends verification; deactivate staff blocks login
  (same middleware); activity log without password values.
- Guards: self-delete/self-deactivate rejected; deleting/deactivating last active admin rejected
  (with second active admin allowed); removing admin role from last admin rejected; non-admin
  staff with users.manage cannot assign admin role, cannot edit/delete admin user, cannot add
  admin role to self (403); admin actor allowed.
- Roles: create/update with grouped permissions sync; permission effect (role with
  `products.view` can access product index, not manage; after removing permission denied
  immediately); delete unassigned non-system role works; delete assigned role blocked; system
  roles (`admin`, `customer`) cannot be deleted or renamed/permissions changed (validation
  errors); non-admin staff with roles.manage cannot create/update/delete roles (403) but may view
  index per rule; permission `roles.manage`.

### Activity logs

- Filters event/user/subject_type/date range/search; pagination 30 newest; properties visible;
  permission `activity.view` enforced; no mutation routes.

### Reports & dashboard

- Dashboard KPI fixtures: order counts (cancelled excluded), pending/in-progress counts, net
  revenue all-time and this month (paid − refunded, partially refunded net, excluded unpaid/
  cancelled), AOV definition, customers count, product low/out-of-stock counts, counts by type,
  recent orders/activity; empty DB zeros.
- Sales report: seeded orders across days/payments/refunds → series values match net revenue
  definition, zero-filled days, orders count per day, period filter 7/30/90, invalid days
  fallback.
- Products report: best sellers exclude cancelled/refunded orders, quantities/line totals summed,
  limit 20; sales by type snapshot grouping; sales by category current category + uncategorized
  for deleted product.
- Inventory report: low stock respects per-product threshold override and global setting;
  out-of-stock included; movements filters type/product/date + pagination + permissions.
- Permission `reports.view` enforced.

### Notifications

- LowStockNotification fires on crossing below threshold (sale and negative adjustment), not
  when already below, respects disabled toggle, per-product override, recipient email fallback;
  queued.
- CustomerAccountStatusChanged queued on status change.
- ContactMessageReceived recipient uses aligned settings key.
- All notification classes implement ShouldQueue and mail channel; tests use
  `Notification::fake()`.

### Navigation/UI

- Admin nav shows only permitted/live links; all new routes reachable from nav; responsive
  navigation; component/prop assertions for settings tabs, picker, permission matrix.

## Acceptance Criteria

1. All listed admin areas are functional with real data, permission middleware, validation,
   activity logs where applicable, and tests; no dead links/placeholder screens.
2. Customers: list/search/detail/status works; deactivation blocks login and active sessions;
   reactivation works; notifications sent; customer definition consistent across dashboard/list.
3. Coupon admin supports all rules/scopes/windows with usage display and safe delete; new coupons
   work end-to-end at checkout; shipping methods CRUD affects checkout.
4. Banners/homepage sections/pages/contact inbox manage real public content; changes reflect
   publicly; contact statuses handled.
5. Settings groups validate/convert/persist with real behavioral effects; payment method toggles
   and instructions work; permissions per group enforced.
6. Admin users/roles: CRUD + permission matrix + all guards (self, last admin, system roles,
   non-admin actor restrictions, role deletion with users) verified by tests; deactivated staff
   blocked.
7. Activity viewer and reports match documented definitions; dashboard KPIs show real numbers
   matching documented net revenue formula; empty states honest.
8. Notification maturity items implemented and tested.
9. Full checks pass (`composer test`, lint, PHPStan, `npm run types:check`, `npm run build`,
   `npm run check`); completion report delivered.

## Manual Checks

- Create staff role/user, log in as staff, verify nav/route permissions; deactivate and confirm
  session termination/login block.
- Configure tax/currency/shipping/payment methods in settings, then complete checkout to confirm
  totals/instructions reflect settings.
- Create coupon with product/category scope, apply at checkout, view usages, attempt delete (blocked).
- Manage banners/sections/pages and see homepage/static pages update; read/reply contact message.
- View activity logs and all reports; compare dashboard KPI totals with seeded order data.
- Trigger low-stock notification (adjust stock) and inspect queue/mail log.
- Responsive 375/768/1280 admin nav/tables/forms; keyboard navigation for permission matrix and
  product picker.
