# Phase 08 — Testing & Acceptance

## Automated Tests

### Access control

- Guest hits each account route (dashboard, orders index, order show, profile GET/PATCH,
  password PATCH, addresses index/store/edit/update/destroy, wishlist) → redirect to login.
- Unverified authenticated user hits each account route → redirect to verification notice.
- Verified customer accesses all account pages → 200 (or redirect for mutations).
- Account order detail: other customer's order → 404/403; unknown ulid → 404; admin allowed or
  denied per documented choice (tests match implementation).
- Address edit/update/delete by non-owner → 404; owner's address unchanged; index excludes other
  users' addresses.
- Legacy `/settings/security`, `/settings/profile`, teams routes unchanged (existing tests still
  pass).

### Dashboard

- Shows latest 5 own orders only, newest first with correct counts/totals/statuses; ignores other
  users' orders.
- Empty state with no orders; no errors with no addresses/wishlist.
- Default shipping/billing addresses reflect flags independently; none → null + link copy.
- Wishlist count matches items; dashboard does not create wishlist/cart rows.
- Profile summary shows current user data.

### Orders history & detail

- Index lists only own orders, paginates 10, newest first; status filter returns matching own
  orders only; invalid status ignored; empty state.
- Detail props contain items with snapshot values, totals breakdown (subtotal/discount/shipping/
  tax/grand total), shipping/billing snapshots, shipping method name, payment method label/status
  and instructions when pending (manual instructions from settings, COD note), shipments with
  tracking info/status/dates, timeline timestamps, customer note.
- Payment instructions absent for paid orders; shipments empty state honest.
- Tracking URL rendered only for http/https; unsafe schemes/javascript URLs omitted.
- After product price/name change post-order, account order detail still shows snapshot values.
- Paid vs pending vs cancelled vs refunded orders show correct badges and timeline.

### Profile

- Valid update of name/phone with same email keeps `email_verified_at` unchanged and sends no
  verification notification; flash success.
- Change email to new unique email (including uppercase input normalized): saved lowercase,
  `email_verified_at` null, `VerifyEmail` notification sent; subsequent account request redirects
  to verification notice.
- Email duplicate of another user → validation error, no change; own current email allowed
  (including different case? `User@Example.com` → lowercase equals own email → treated unchanged,
  keeps verified; test).
- Invalid email/empty name/long phone → validation errors, no update.
- Unverified user cannot access profile page (verified middleware).

### Password

- Wrong current password → error on `current_password`, password unchanged.
- Weak/short password or missing confirmation/mismatch → error on `password`, unchanged.
- Valid update (current password correct, strong new password + confirmation) → hash updated,
  flash success; old password no longer valid; response redirects back.

### Address book

- Index lists own addresses, defaults first, correct badges/countries; empty state.
- Store valid address → row created; first address auto-defaults both flags even if submitted
  false; subsequent address respects submitted flags.
- Setting `is_default_shipping` true on second address unsets first shipping only; billing flags
  unaffected; setting billing unsets prior billing; both true clears both on others.
- Update fields changes values; toggling default true/false obeys single-default rule; setting
  false leaves no default if it was the only default.
- Delete address removes row; deleting default leaves no default; orders previously placed with
  that address keep their snapshots unchanged; no FK/exception.
- Validation errors: missing required fields, country length, invalid phone, label too long,
  non-boolean flags; no DB changes.
- Cross-user edit/update/delete → 404; count/rows for owner unchanged.

### Wishlist placement

- Account nav present on wishlist page; route still works per Phase 06 tests (regression).
- Header account menu links authenticated customer to `/account`; guest sees Sign in/Register.

### UI / accessibility

- Component/prop assertions for account pages; manual keyboard/landmark checks; active nav
  `aria-current`; forms labeled errors; mobile/desktop responsive.

## Acceptance Criteria

1. All account routes require auth + verified; guest and unverified redirects tested; customer
   isolation for orders/addresses enforced (owner-scoped, no IDOR).
2. Dashboard shows real recent orders, default addresses, wishlist count, profile; no fake stats.
3. Order history/detail show snapshots, totals, addresses, payment instructions when pending, and
   tracking with safe links; own orders only.
4. Profile edit works; email change resets verification and sends verification email; password
   update enforces current-password + Fortify-equivalent rules; links to `/settings/security` work.
5. Address CRUD maintains single-default rules per type transactionally, first-address defaults,
   delete semantics, validation, ownership.
6. Wishlist page integrated in account nav; storefront header links authenticated users to account.
7. Legacy settings/teams routes and tests unchanged; account pages noindex, responsive and
   accessible.
8. Full checks pass (`composer test`, lint, PHPStan, `npm run types:check`, `npm run build`,
   `npm run check`); completion report delivered.

## Manual Checks

- Register → verify email → place an order → visit `/account`: dashboard recent order, order list
  and detail tracking/payment instructions reflect purchase; default address from checkout shown.
- Edit profile name/phone; change email and confirm verification email arrives (mail log/fake),
  account routes redirect to verification until re-verified.
- Change password with wrong current then valid; verify warning/errors and success.
- Address book: add/edit/delete addresses, toggle defaults, confirm single-default behavior in UI
  and that checkout address list reflects them.
- Wishlist page within account nav: remove/add to cart; mobile nav; keyboard navigation.
- Check `/settings/security` link opens existing security page (2FA/passkeys) intact.
- Responsive check 375/768/1280; screen reader labels on nav/forms.
