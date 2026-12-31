# Phase 09 — Tasks

Status: Implementation and automated verification complete; browser/responsive acceptance checks remain.
Legend: `[x]` complete · `[ ]` pending · `[~]` in progress · `[-]` deferred.

## A. Settings coverage, notifications, account enforcement

- [x] Audit all `StoreSetting` keys used in Phases 01–08 vs `StoreSettingSeeder`; add missing
      defaults (contact recipient, notifications admin email, low stock enabled, gateway methods,
      manual instructions, unpaid expiry, inventory threshold, currency locale/symbol, tax flags)
- [x] Align contact notification recipient (`store.contact_recipient` → `store.email` →
      config fallback); update Phase 05 contact code/tests
- [x] `InventoryService` low-stock hook: crossing threshold downward (effective threshold =
      product override ?? global, including to zero), setting `notifications.low_stock_enabled`,
      queued `LowStockNotification` to admin email; tests (no spam when already below, respects
      toggle, per-product override, disabled setting)
- [x] `CustomerAccountStatusChanged` queued notification; recipient customer email
- [x] Fortify inactive-account login block (authenticateUsing or pipeline action; preserves 2FA
      flow), `EnsureAccountIsActive` middleware (logout, invalidate, rotate remember token,
      redirect login with message); register in web group/auth routes; tests login blocked, active
      sessions terminated, reactivated login works, 2FA user inactive blocked
- [x] Verify all notification recipients/settings keys; notification tests

## B. Customers admin

- [x] `Admin\CustomerController@index/show/status`; customer scope query
      (`whereDoesntHave roles.permissions name admin.access`); Update Phase 04 dashboard customer
      count to same definition + adjust Phase 04 tests
- [x] Index filters/search/sort/pagination; show props (profile, orders count/value/last order,
      addresses, recent orders, roles); 404 for staff/admin targets
- [x] Status update request (`is_active` boolean), action/controller, activity log, notification,
      guards (no staff targets); tests
- [x] React pages `admin/customers/index.tsx`, `show.tsx`; nav entry; permission tests

## C. Coupons admin

- [x] `Admin\CouponController` resource + requests + actions: code normalization/unique;
      value conversion fixed minor units / percentage ↔ bps; scope products/categories sync;
      date validation; index filters (status active/inactive/scheduled/expired, search);
      usage summary + usage list on show/edit; delete restricted when usages exist
- [x] Tests: create/update each type/scope, validation errors (percent >100, value 0, expires
      before starts, missing scope items, duplicate code), usage display excludes cancelled
      orders, delete with/without usages, pivot cleanup, permission `marketing.manage`
- [x] React pages index/create/edit/show (use shared `ProductPicker`/multi-select for scope,
      category multi-select, money/percent inputs, usage table)

## D. Banners, homepage sections, pages, contact inbox

- [x] `Admin\BannerController` resource: image upload/replace/delete (old file cleanup),
      link validation (http(s) or `/...`), placement/schedule; tests CRUD + file cleanup +
      validation; React pages
- [x] `Admin\HomepageSectionController` resource: per-type config validation (limit 1..24,
      custom_products product_ids required/existing), ordered index; product lookup JSON endpoint
      `GET /admin/products/lookup` (permission, throttle, query validation); tests; React pages
      with `ProductPicker` multi-select
- [x] `Admin\PageController` resource: slug auto/unique, publish/published_at logic, reserved
      slug delete block, validation; public reflection tests; React pages
- [x] `Admin\ContactMessageController` index/show/read/update: filters/search/pagination,
      ownership-free admin access, status transitions new→read→replied with read_at; tests;
      React pages with unread indicator/status actions

## E. Settings, payment methods, shipping methods

- [x] `Admin\SettingsController@edit/update`: group tabs and validation/conversion per group;
      permission per group (`settings.manage`, tax also `tax.manage`); changed-keys activity log;
      tests per group validation/update/permissions/effects (tax quote, currency formatting,
      unpaid expiry command behavior, low stock threshold, manual instructions, contact
      recipient)
- [x] `Admin\PaymentMethodController@index/update`: gateway list/enabled toggles, at least one
      enabled, manual instructions; settings persistence; checkout reflection tests; React page
- [x] `Admin\ShippingMethodController` resource: fields/validation/normalization/order/delete;
      tests CRUD + checkout reflection; React pages
- [x] React settings page with tabs; ensure all inputs validated inline and saved flash

## F. Users & roles (guards)

- [x] `Admin\UserController` resource: staff/admin scope (has `admin.access`), create/store/edit/
      update/destroy, password optional on update, roles sync (require admin.access role),
      `email_verified_at` now on create, email change resets verification + notification,
      is_active; guards: no self-delete/deactivate, last active admin protection, non-admin actor
      cannot assign `admin` role or modify admin users; tests
- [x] `Admin\RoleController` resource: name/label/description, permissions grouped sync; guards:
      system roles immutable/undeletable, admin role permissions locked, delete blocked when
      users assigned; tests role matrix persistence, guards, permission effect (create role with
      permission → user gains access; remove → denied)
- [x] React pages `admin/users/*`, `admin/roles/*` with grouped permission checkbox matrix
      (read-only admin role), role multi-select on user form

## G. Activity logs, reports, dashboard, nav

- [x] `Admin\ActivityLogController@index`: filters event/user/subject_type/date/search,
      pagination 30 newest, properties formatting; permission tests; React page
- [x] `Admin\ReportController@index` with sections sales/products/inventory:
      sales period 7/30/90 daily counts + net revenue; best sellers top 20; sales by type; sales
      by category; low stock/out-of-stock list; inventory movements filters/pagination; tests
      with seeded paid/partial/refunded/unpaid/cancelled fixtures matching documented revenue
      formula; React page with tabs, accessible table + CSS/SVG bars
- [x] Admin dashboard KPIs update (Phase 04 controller/page): net revenue all-time/month, AOV,
      order counts/statuses, customer count (new definition), product metrics, recent orders,
      recent activity; tests exact values on fixtures + empty DB
- [x] Admin nav grouped & permission-filtered with all live routes; mobile responsive; tests
      nav visibility per role (optional component/prop tests)
- [x] Ensure `checkout.require_account` not exposed; document reserved setting

## H. Quality & wrap-up

- [x] Feature tests for every admin route permission (guest/customer/staff with/without
      permission/admin) across new areas
- [x] N+1/query review on reports/dashboard/lists; eager loads; indexes adequate
- [ ] Manual browser acceptance: accessibility, keyboard navigation, and responsive layouts at
      375/768/1280 remain to be checked.
- [x] Update `TECHNICAL_NOTES.md`, `TESTING.md`, `DECISIONS.md` (revenue definition, deactivation
      policy, admin guards, verified staff email change), `DATABASE_DESIGN.md` (if any column/
      index change — none expected), `PROGRESS.md`
- [x] Full checks: tests, lint, PHPStan, TS types, build, `npm run check`
- [x] Completion report; wait for approval
