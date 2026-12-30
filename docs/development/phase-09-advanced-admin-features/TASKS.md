# Phase 09 — Tasks

Status: Not started (blocked by Phase 08 approval).
Legend: `[x]` complete · `[ ]` pending · `[~]` in progress · `[-]` deferred.

## A. Settings coverage, notifications, account enforcement

- [ ] Audit all `StoreSetting` keys used in Phases 01–08 vs `StoreSettingSeeder`; add missing
      defaults (contact recipient, notifications admin email, low stock enabled, gateway methods,
      manual instructions, unpaid expiry, inventory threshold, currency locale/symbol, tax flags)
- [ ] Align contact notification recipient (`store.contact_recipient` → `store.email` →
      config fallback); update Phase 05 contact code/tests
- [ ] `InventoryService` low-stock hook: crossing threshold downward (effective threshold =
      product override ?? global, including to zero), setting `notifications.low_stock_enabled`,
      queued `LowStockNotification` to admin email; tests (no spam when already below, respects
      toggle, per-product override, disabled setting)
- [ ] `CustomerAccountStatusChanged` queued notification; recipient customer email
- [ ] Fortify inactive-account login block (authenticateUsing or pipeline action; preserves 2FA
      flow), `EnsureAccountIsActive` middleware (logout, invalidate, rotate remember token,
      redirect login with message); register in web group/auth routes; tests login blocked, active
      sessions terminated, reactivated login works, 2FA user inactive blocked
- [ ] Verify all notification recipients/settings keys; notification tests

## B. Customers admin

- [ ] `Admin\CustomerController@index/show/status`; customer scope query
      (`whereDoesntHave roles.permissions name admin.access`); Update Phase 04 dashboard customer
      count to same definition + adjust Phase 04 tests
- [ ] Index filters/search/sort/pagination; show props (profile, orders count/value/last order,
      addresses, recent orders, roles); 404 for staff/admin targets
- [ ] Status update request (`is_active` boolean), action/controller, activity log, notification,
      guards (no staff targets); tests
- [ ] React pages `admin/customers/index.tsx`, `show.tsx`; nav entry; permission tests

## C. Coupons admin

- [ ] `Admin\CouponController` resource + requests + actions: code normalization/unique;
      value conversion fixed minor units / percentage ↔ bps; scope products/categories sync;
      date validation; index filters (status active/inactive/scheduled/expired, search);
      usage summary + usage list on show/edit; delete restricted when usages exist
- [ ] Tests: create/update each type/scope, validation errors (percent >100, value 0, expires
      before starts, missing scope items, duplicate code), usage display excludes cancelled
      orders, delete with/without usages, pivot cleanup, permission `marketing.manage`
- [ ] React pages index/create/edit/show (use shared `ProductPicker`/multi-select for scope,
      category multi-select, money/percent inputs, usage table)

## D. Banners, homepage sections, pages, contact inbox

- [ ] `Admin\BannerController` resource: image upload/replace/delete (old file cleanup),
      link validation (http(s) or `/...`), placement/schedule; tests CRUD + file cleanup +
      validation; React pages
- [ ] `Admin\HomepageSectionController` resource: per-type config validation (limit 1..24,
      custom_products product_ids required/existing), ordered index; product lookup JSON endpoint
      `GET /admin/products/lookup` (permission, throttle, query validation); tests; React pages
      with `ProductPicker` multi-select
- [ ] `Admin\PageController` resource: slug auto/unique, publish/published_at logic, reserved
      slug delete block, validation; public reflection tests; React pages
- [ ] `Admin\ContactMessageController` index/show/read/update: filters/search/pagination,
      ownership-free admin access, status transitions new→read→replied with read_at; tests;
      React pages with unread indicator/status actions

## E. Settings, payment methods, shipping methods

- [ ] `Admin\SettingsController@edit/update`: group tabs and validation/conversion per group;
      permission per group (`settings.manage`, tax also `tax.manage`); changed-keys activity log;
      tests per group validation/update/permissions/effects (tax quote, currency formatting,
      unpaid expiry command behavior, low stock threshold, manual instructions, contact
      recipient)
- [ ] `Admin\PaymentMethodController@index/update`: gateway list/enabled toggles, at least one
      enabled, manual instructions; settings persistence; checkout reflection tests; React page
- [ ] `Admin\ShippingMethodController` resource: fields/validation/normalization/order/delete;
      tests CRUD + checkout reflection; React pages
- [ ] React settings page with tabs; ensure all inputs validated inline and saved flash

## F. Users & roles (guards)

- [ ] `Admin\UserController` resource: staff/admin scope (has `admin.access`), create/store/edit/
      update/destroy, password optional on update, roles sync (require admin.access role),
      `email_verified_at` now on create, email change resets verification + notification,
      is_active; guards: no self-delete/deactivate, last active admin protection, non-admin actor
      cannot assign `admin` role or modify admin users; tests
- [ ] `Admin\RoleController` resource: name/label/description, permissions grouped sync; guards:
      system roles immutable/undeletable, admin role permissions locked, delete blocked when
      users assigned; tests role matrix persistence, guards, permission effect (create role with
      permission → user gains access; remove → denied)
- [ ] React pages `admin/users/*`, `admin/roles/*` with grouped permission checkbox matrix
      (read-only admin role), role multi-select on user form

## G. Activity logs, reports, dashboard, nav

- [ ] `Admin\ActivityLogController@index`: filters event/user/subject_type/date/search,
      pagination 30 newest, properties formatting; permission tests; React page
- [ ] `Admin\ReportController@index` with sections sales/products/inventory:
      sales period 7/30/90 daily counts + net revenue; best sellers top 20; sales by type; sales
      by category; low stock/out-of-stock list; inventory movements filters/pagination; tests
      with seeded paid/partial/refunded/unpaid/cancelled fixtures matching documented revenue
      formula; React page with tabs, accessible table + CSS/SVG bars
- [ ] Admin dashboard KPIs update (Phase 04 controller/page): net revenue all-time/month, AOV,
      order counts/statuses, customer count (new definition), product metrics, recent orders,
      recent activity; tests exact values on fixtures + empty DB
- [ ] Admin nav grouped & permission-filtered with all live routes; mobile responsive; tests
      nav visibility per role (optional component/prop tests)
- [ ] Ensure `checkout.require_account` not exposed; document reserved setting

## H. Quality & wrap-up

- [ ] Feature tests for every admin route permission (guest/customer/staff with/without
      permission/admin) across new areas
- [ ] N+1/query review on reports/dashboard/lists; eager loads; indexes adequate
- [ ] Accessibility: settings tabs, permission matrix, checkboxes, dialogs, picker keyboard nav,
      report tables; responsive 375/768/1280
- [ ] Update `TECHNICAL_NOTES.md`, `TESTING.md`, `DECISIONS.md` (revenue definition, deactivation
      policy, admin guards, verified staff email change), `DATABASE_DESIGN.md` (if any column/
      index change — none expected), `PROGRESS.md`
- [ ] Full checks: tests, lint, PHPStan, TS types, build, `npm run check`
- [ ] Completion report; wait for approval
