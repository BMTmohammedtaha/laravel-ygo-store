# Phase 08 — Customer Dashboard

## Objective

Deliver the authenticated customer area under `/account`: a dashboard with real account
overview, order history and order detail with tracking (own orders only), profile editing
(email change resets verification), password change using Fortify-equivalent rules, a full
address book with single-default shipping/billing rules, the wishlist page integrated into the
account navigation, and links to the existing `/settings/security` for 2FA/passkeys. No admin
features, no fake data.

## Scope

### In scope

- `routes/account.php` completed and required from `web.php` (Phase 06 added wishlist routes):
  prefix `/account`, name `account.*`, middleware `auth`, `verified` for all customer account
  routes (profile, password, addresses, orders, wishlist, dashboard).
  - `GET /account` → `account.dashboard`
  - `GET /account/orders` → `account.orders.index`
  - `GET /account/orders/{order:ulid}` → `account.orders.show`
  - `GET /account/profile` → `account.profile.edit`; `PATCH /account/profile` →
    `account.profile.update`
  - `PATCH /account/password` → `account.password.update`
  - `GET /account/addresses` → `account.addresses.index`; `POST /account/addresses` →
    `account.addresses.store`; `GET /account/addresses/{address}/edit` →
    `account.addresses.edit`; `PATCH /account/addresses/{address}` →
    `account.addresses.update`; `DELETE /account/addresses/{address}` →
    `account.addresses.destroy`
  - Wishlist routes from Phase 06 retained (`account.wishlist.index/store/destroy`).
- `AccountLayout` finalized: header/user identity, desktop sidebar + mobile nav (`AccountNav`)
  with links: Dashboard, Orders, Addresses, Wishlist, Profile, Security (link to existing
  `/settings/security`), and Continue shopping (`/`); active state via current URL/route; user
  menu retains logout; no dead links; responsive; accessible landmarks/nav labels.
- Account dashboard (`Account\DashboardController@index`): profile summary (name/email/phone),
  recent orders (latest 5 with number, date, items count, grand total, status/payment badges,
  link to detail), default shipping address and default billing address (or explicit "No default
  address" with link to address book), wishlist item count with link, quick links. No invented
  metrics.
- Orders:
  - `Account\OrderController@index`: authenticated user's orders only (`$user->orders()`), newest
    first, pagination 10, optional status filter (`?status=` whitelisted) with empty state;
    rows: order number, placed date, item count, grand total, order status badge, payment status
    badge; link to detail. Query string preserved.
  - `@show`: route binding by ulid, authorizes via `OrderPolicy@view` (owner or admin; other
    users 403, unknown 404); props: order number, dates, status/payment badges, items with
    snapshots, totals breakdown (subtotal, discount, shipping, tax, grand total, coupon code),
    shipping/billing address snapshots, shipping method snapshot, payment method + status +
    customer-facing instructions when pending (manual/COD), shipments (carrier, service,
    tracking number, safe external tracking link `target="_blank" rel="noopener noreferrer
    nofollow"` — only http/https, status, shipped/delivered dates), timeline timestamps, customer
    note, store contact link for questions. Empty shipments state honest ("No shipment yet").
  - Reuses/extracts Phase 07 order presentation resources so admin/customer/confirmation data stay
    consistent (e.g. `OrderResource` / `OrderItemResource` payment instructions from gateway).
- Profile:
  - `Account\ProfileController@edit/update`; form: name, email, phone (optional, validated
    format/length). Email normalized lowercase, unique ignoring self (`Rule::unique('users')
    ->ignore($user->id)`); changing email sets `email_verified_at = null` and sends the standard
    email verification notification (`$user->sendEmailVerificationNotification()` on the
    `MustVerifyEmail` contract) — unchanged email keeps verification state; non-email changes
    update normally. Phone optional, update; name required. Uses existing shared user prop
    refresh after save; flash toast. Existing `/settings/profile` untouched and still works.
- Password:
  - `Account\PasswordController@update`: current password required + `current_password` rule,
    new password required + confirmed + `Password::default()` (same rules as Fortify/starter via
    shared `PasswordValidationRules`/Fortify config), max length; updates hashed password (model
    cast), flash success; validation errors inline. Link on profile page and nav to existing
    `/settings/security` for 2FA/passkeys/password settings; no duplicate security features.
- Address book:
  - `AddressService` shared with checkout (Phase 07) extended with create/update/delete/default
    management: all queries scoped to the authenticated user; route binding with ownership
    enforcement (policy `AddressPolicy` or scoped query + 404; tests for cross-user access).
  - Rules: `is_default_shipping` / `is_default_billing` booleans; when setting a default flag on
    an address, unset that flag on all other addresses of the same user within a transaction
    (single default per type per user; independent flags); first address created when user has
    no default shipping/billing is auto-marked default for missing flags (consistent with
    checkout-created addresses); unchecking a default is allowed (leaves no default); deleting a
    default address does not auto-promote another (no default remains); deleting an address
    never affects orders (orders store snapshots); all mutations transactional.
  - UI: index lists addresses as cards (label, name, address lines, phone, default badges,
    Edit link, Delete with `ConfirmDialog`), "Add address" form (inline/modal or dedicated page
    using route `account.addresses.edit` for update and a create form on index; keep consistent),
    shared `AddressFields` component (from Phase 07 checkout), checkbox toggles for defaults,
    validation errors, empty state with add CTA.
- Wishlist: page from Phase 06 retained/refined within `AccountLayout` (nav active state,
  consistent product rows/cards, remove + add-to-cart available states).
- SEO/noindex: all account pages flagged `noindex`; titles per page.
- Shared React components: `AccountNav`, `AccountPageHeader`, `OrderStatusBadge`/`StatusBadge`
  (reuse across account/admin where practical), `OrderItemsSummary`, `AddressCard`,
  `AddressForm`, `TrackingPanel`, `EmptyState` reuse, `ConfirmDialog` reuse.

### Out of scope

- Admin customer management UI (Phase 09); customer-initiated order cancellation/refund (not in
  requirements); multiple wishlists; loyalty/rewards; downloading invoices from account (print
  HTML invoice remains admin-only; customer receives notifications/confirmation; could expose
  later).
- Email change confirmation link/verification UX changes — reuses existing Laravel/Fortify
  verification flow unchanged.

## Approach

1. Complete `routes/account.php` (or split into `routes/account.php` requiring existing wishlist
   routes); verify middleware and route names; update ARCHITECTURE if needed.
2. Build `AccountLayout`/`AccountNav` and shared order/address components; implement
   `Account\DashboardController`, `Account\OrderController`, `Account\ProfileController`,
   `Account\PasswordController`, `Account\AddressController` + Form Requests.
3. Extend `AddressService` (default toggles transaction, delete clearing defaults, ownership) with
   unit/feature tests; reuse validation rules from checkout.
4. Build React pages (dashboard, orders index/show, profile, addresses, wishlist placement) and
   wire account user menu link (`/account`) in storefront header for authenticated users.
5. Tests for authorization/ownership, profile email verification reset, password rules, address
   defaults invariants, dashboard/order props; accessibility/responsive; full checks; docs;
   completion report.

## Deliverables

- Completed `routes/account.php`, account controllers/requests, `AddressPolicy` (or scoped
  binding), extended `AddressService`, shared order resource/helpers, `AccountLayout`/`AccountNav`,
  React pages: `account/dashboard.tsx`, `account/orders/index.tsx`, `account/orders/show.tsx`,
  `account/profile.tsx`, `account/addresses/index.tsx` (+ edit/create), wishlist integration,
  shared components, tests.

## Dependencies

- Phase 07 orders/addresses/OrderPolicy/payment instructions; Phase 06 wishlist/cart;
  Phase 02 auth/Fortify/verification/AccountLayout shell; Phase 05 storefront header/account menu.

## Risks

- Ownership leaks (IDOR) — every order query through `$user->orders()` + `OrderPolicy@view`;
  addresses scoped by `user_id` in queries and policy; tests for other-user access on order and
  address actions (expect 403/404).
- Email change verification — `MustVerifyEmail` contract present on `User`? Starter's `User`
  implements `MustVerifyEmail`; `sendEmailVerificationNotification()` is available; ensure
  `email_verified_at` reset happens only when email actually changed (case-insensitive compare);
  keep unverified users from accessing verified account routes via `verified` middleware.
- Default-address concurrency — wrap flag updates in transaction; lock user's addresses rows
  (`lockForUpdate`) or update via two statements (unset others, set target) inside transaction;
  SQLite tests serialized; document MySQL behavior; tests for both flags independent.
- Route model binding for `{address}` — implicit binding by id would allow probing others' IDs;
  use `Address::where('user_id', $request->user()->id)->findOrFail($id)` custom resolution or
  policy + abort 403/404; choose 404 for cross-user (avoid enumeration); tests.
- Reusing checkout vs account address forms — shared `AddressFields` + shared validation rules
  to avoid drift; checkout saved-address creation and account default logic consistent via
  `AddressService`.
- Phase 06 wishlist route conflict — don't duplicate route definitions; consolidate in
  `routes/account.php`.
- Legacy settings/teams routes — leave untouched; account nav links to existing
  `/settings/security` (and optionally `/settings/profile` not needed since account profile
  exists); tests confirm existing Fortify/settings tests still pass.
- Password rules drift — reuse starter `PasswordValidationRules` (or Fortify's
  `Password::default()` config) rather than duplicating; tests for weak/compromised? (local
  rules) password rejection.
- Large order snapshot payloads — eager load items/addresses/payments/shipments; paginate orders;
  no N+1.

## Exit Criteria

- `/account` and all account sub-routes require auth + verified; guests redirected to login with
  intended URL; unverified users redirected to verification notice.
- Dashboard shows real recent orders/defaults/wishlist count/profile; no fake metrics.
- Customers see only their own orders/addresses; other users' order detail denied (403/policy)
  and address actions denied (404); admin can view order detail via policy (documented) or
  denied per policy tests.
- Profile update works; email change resets verification and sends verification email; password
  change enforces current password + rules; links to `/settings/security`.
- Address CRUD works with transactional single-default rules (independent shipping/billing),
  first-address defaults, delete behavior, validation errors, ownership enforcement.
- Wishlist page is part of account nav and works with existing Phase 06 behavior.
- Account pages noindex, responsive, keyboard accessible; legacy settings/teams tests pass.
- Full checks pass; docs updated; completion report delivered for approval.
