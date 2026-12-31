# Phase 20 — Cart Checkout Button and Customer Panel Fixes

## Goal

Add a clear path from the cart page to checkout and fix the customer account/panel experience so logged-in customers never hit a 403 error after authentication and only see the store/customer panel UI (not built-in starter-kit layouts and pages) from customer-facing pages and links.

## Reported problems

1. The cart page shows items, quantities, and subtotal but has no button to proceed to checkout; users must know to visit `/checkout` manually.
2. Customers can receive a 403 error immediately after logging in instead of landing in an allowed storefront or account destination.
3. Some customer panel pages and links open the starter-kit UI (`AppLayout`/`SettingsLayout`, starter profile/security/teams/dashboard screens) instead of the current store/customer panel shell.

## Scope

### 1. Cart-to-checkout action

- Add a primary `Proceed to checkout` button/link in the cart order summary when the cart has items, linking to `/checkout`.
- The CTA is enabled when `cart.has_blocking_issues` is false.
- When `cart.has_blocking_issues` is true, keep the existing warning visible and disable the CTA with an accessible explanation instead of sending the customer to a rejected checkout.
- When the cart is empty, keep the existing empty state without a checkout CTA.
- For guests, the CTA links to `/checkout`; the existing auth gate redirects to login, and after login the customer is returned to the intended checkout page.
- Preserve existing quantity update, remove, clear-cart, subtotal, and guest-cart messaging behavior; make the CTA responsive and keyboard/accessibility friendly.

### 2. Customer login 403 and account access fixes

- Audit every post-login/registration/verification redirect path and validate the session intended URL against the authenticated user's role and permissions before using it.
  - Admin/staff with `admin.access` keep admin landing and allowed intended admin URLs.
  - Customers never get redirected to admin-only or otherwise forbidden intended URLs (for example a guest visiting `/admin` before logging in); they fall back to an allowed storefront/customer destination instead of receiving a 403.
  - Allowed customer intended URLs (storefront, cart, checkout, account pages) remain preserved after login.
  - Clear or replace stale/unsafe intended URLs on logout and between sessions.
- Ensure unverified customers who sign in and access account/checkout pages are redirected to the email-verification notice rather than shown a generic 403; keep the JSON/API-style 403 behavior documented and add regression coverage.
- Audit the `/account` middleware, controllers, and ownership checks so active verified customers can load and use every account page (dashboard, orders, addresses create/edit/update/delete, profile, password, wishlist, shipment tracking) and invalid input still returns appropriate 4xx responses.
- Fix the broken account address edit page: `account.addresses.edit` renders `account/addresses/edit` but no such page exists; add the edit page using the account UI or otherwise align the route/controller/component so editing an address works.

### 3. Customer panel UI consistency

- Route customer-facing account/profile/settings/security links to customer account pages rendered with `StoreLayout` + `AccountLayout`, not starter-kit pages:
  - Add an account security page at `/account/security` (reusing the existing password, two-factor, and passkey management UI/props) and link the account navigation `Security` item and profile security link to it.
  - Update the account navigation, account profile page, storefront header user link, and customer user menu so customer-facing settings/profile/security links point to `/account/*` pages.
  - Update/redirect legacy customer-facing starter settings GET pages (`/settings`, `/settings/profile`, `/settings/security`, `/settings/appearance`) to their customer account equivalents so customers do not land on the starter `SettingsLayout` UI through old URLs; preserve required settings write endpoints and backward compatibility wherever needed.
- Keep the existing Teams routes/settings/invitations/dashboard functional per O-02, but do not expose starter Teams/dashboard navigation or links from customer-facing storefront/account UI.
- Ensure customer account pages share consistent spacing/width within the account layout and that navigation active states work for the new account routes.
- Preserve admin-specific links (`/admin/account`, `/admin/settings`, admin dashboard) unchanged.

## Acceptance criteria

1. A cart containing eligible items shows a working `Proceed to checkout` button that navigates to `/checkout`; an empty cart shows no CTA; a cart with blocking issues shows a disabled CTA with an explanation and the existing issues warning.
2. A guest clicking checkout is sent to login and returned to `/checkout` after successful login.
3. No active verified customer receives a 403 after normal login, registration, email verification, or return to an allowed intended URL; customers never land on admin-only intended URLs; admins still land on `/admin` and retain allowed admin intended URLs.
4. Unverified customers accessing account/checkout are redirected to the verification notice (browser) instead of a generic 403, with the existing email-verification flow usable; inactive accounts keep the existing deactivation flow.
5. Active verified customers can open every `/account` page, including address edit, without 404/403 errors, with ownership still enforced for other customers' records.
6. All customer-visible profile/settings/security links and visible customer account pages use the store/customer panel shell (`StoreLayout` + `AccountLayout`), not `AppLayout`/`SettingsLayout`; the account security page exposes working password, two-factor, and passkey controls.
7. Legacy customer-facing `/settings/profile` and `/settings/security` URLs no longer render starter UI for customers, and admin/starter/Teams compatibility tests remain green or are updated explicitly with rationale.
8. Automated tests cover the new CTA states, post-login redirect safety, unverified handling, account page/access flows, address edit, and customer link/layout targets; existing suite and required checks pass.
9. New or changed customer-facing labels remain compatible with the Phase 19 translation catalogs (translation keys or English source strings ready for localization).

## Out of scope

- Redesigning storefront, checkout, account, or admin visual systems beyond fixing the listed UI consistency issues.
- Changing checkout pricing, shipping, tax, coupon, payment, or order-placement logic.
- Changing the email-verification requirement for account access (Phase 08 policy); unverified users are redirected to verification, not granted unverified access.
- Removing Teams features/routes/tables or migrating team data (O-02 compatibility is preserved); only starter UI exposure from customer panel is fixed.
- Translating UI strings or completing Phase 19 multilingual work; coordinate new strings with Phase 19 catalogs.
- Changing admin panel workflows beyond safe post-login/intended redirect behavior.
