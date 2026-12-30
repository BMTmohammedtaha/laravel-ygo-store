# Phase 08 — Tasks

Status: Not started (blocked by Phase 07 approval).
Legend: `[x]` complete · `[ ]` pending · `[~]` in progress · `[-]` deferred.

## A. Routes, layout, shared UI

- [ ] Complete `routes/account.php` (consolidate Phase 06 wishlist routes + new dashboard/orders/
      profile/password/address routes per ARCHITECTURE §2.4); `auth`,`verified` on all; verify
      route names/prefix
- [ ] Finalize `AccountLayout` + `AccountNav` (desktop sidebar + mobile nav, active states, live
      links: Dashboard, Orders, Addresses, Wishlist, Profile, Security → `/settings/security`,
      Continue shopping); account menu link from storefront header (`/account`)
- [ ] Shared React components: `StatusBadge`/`OrderStatusBadge`, `AccountPageHeader`,
      `OrderItemsSummary`, `AddressCard`, `AddressForm`/`AddressFields` reuse from checkout,
      `TrackingPanel`, empty states; `SeoHead` noindex for account
- [ ] Route middleware tests: guest/customer/unverified redirects for every account route

## B. Account dashboard

- [ ] `Account\DashboardController@index`: profile summary, latest 5 own orders (number/date/
      items count/total/status badges), default shipping/billing addresses, wishlist count
- [ ] `account/dashboard.tsx` page with summary cards, recent orders table/empty state, default
      addresses, quick links
- [ ] Tests: own orders only, limit/order, no orders empty state, default addresses selected by
      flags, wishlist count, props structure

## C. Orders history & detail

- [ ] `Account\OrderController@index`: `$user->orders()` paginate 10 newest first, optional
      whitelisted status filter, props resource; tests (isolation, pagination, filter, empty)
- [ ] `@show`: ulid binding + `OrderPolicy@view`; props via shared order resource: items snapshots,
      totals, addresses, shipping method, payment method/status/instructions for pending, shipments
      with tracking links/status/dates, timeline, note; tests (owner, other user 403, admin allowed
      per policy, guest redirect, unknown 404, tracking link safety)
- [ ] `account/orders/index.tsx` + `account/orders/show.tsx`; empty states; tracking panel;
      contact link; no fake download/cancel buttons
- [ ] Feature tests for resource consistency (order totals formatting, snapshots unaffected by
      product edits — reuse Phase 07 invariants)

## D. Profile

- [ ] `Account\ProfileController@edit/update` + `UpdateProfileRequest`: name required, email
      required/email/unique ignoring self/lowercase, phone optional validation
- [ ] On email change (case-insensitive compare): set `email_verified_at = null`, send verification
      notification; on unchanged email keep state; update name/phone; flash; tests with
      `Notification::fake()` asserting `VerifyEmail` sent only on change and `email_verified_at`
      reset (also unchanged-email keeps verified and no notification)
- [ ] `account/profile.tsx` form (name/email/phone, verification notice when unverified, link to
      password section/security settings), error display, save state

## E. Password

- [ ] `Account\PasswordController@update` + request reusing starter/Fortify rules
      (`current_password`, `Password::default()`, confirmed, max length); update hash; flash
- [ ] `account/password` section/form (within profile page or separate component) + link to
      `/settings/security`
- [ ] Tests: wrong current password, weak password, confirmation mismatch, success + hash check,
      unverified redirect

## F. Address book

- [ ] `AddressService` extensions (or dedicated `AddressBookService`): `createForUser`,
      `updateForUser`, `delete`, default flag transaction handling (unset other user's flag, set
      target), first-address defaults when none exist, delete default behavior (no promotion),
      scoped lookups
- [ ] `AddressPolicy` or scoped resolution + `Account\AddressController`:
      index/store/edit/update/destroy; Form Requests shared address rules (fields, country size 2,
      postal code, phone, default booleans) + ownership rules
- [ ] Tests: validation errors; create first address defaults both; create second with shipping
      default unsets first shipping only; billing independent; both flags on same address allowed;
      update toggling defaults; unchecking default clears; deleting default leaves none; deleting
      address does not alter orders; cross-user edit/update/delete → 404 and unchanged; index
      shows own only; transactions (simulate failure rollback optional)
- [ ] `account/addresses/index.tsx` + create/edit form page/component using `AddressFields`,
      `AddressCard`, default checkboxes, delete confirm dialog, empty state
- [ ] `account/addresses/edit.tsx` (dedicated page per route map) pre-filled, update/delete

## G. Wishlist & integration

- [ ] Move/ensure wishlist page under finalized `AccountLayout` + nav entry; consistency with
      account components; existing Phase 06 wishlist tests still pass
- [ ] Storefront header account menu link to `/account` when authenticated (customer/admin)
- [ ] Optional: product detail header/link to account; logout preserved

## H. Quality & wrap-up

- [ ] Query review: account dashboard/orders/addresses eager loads; no N+1
- [ ] Accessibility: account nav landmarks/current page aria, forms labels/errors, dialogs,
      tracking external link cues; responsive 375/768/1280
- [ ] Legacy `/settings/*` and teams tests still pass; `/settings/security` link reachable
- [ ] Update `TECHNICAL_NOTES.md`, `TESTING.md`, `PROGRESS.md`, `DECISIONS.md` if needed
- [ ] Full checks: tests, lint, PHPStan, TS types, build, `npm run check`
- [ ] Completion report; wait for approval
