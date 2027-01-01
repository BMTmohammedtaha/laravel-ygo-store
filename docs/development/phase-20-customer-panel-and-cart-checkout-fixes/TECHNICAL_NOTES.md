# Technical Notes

## Investigation findings

### Cart page

- `resources/js/pages/cart/show.tsx` renders the cart table, subtotal summary, clear-cart button, and empty state, but has no checkout link/button.
- `resources/js/types/cart.ts` (`CartPayload`) and `app/Services/Cart/CartCalculator.php` expose `has_blocking_issues`; the cart page already shows a warning when it is true.
- `routes/checkout.php` protects `/checkout` with `auth`, `verified`, and `throttle:checkout`.
- `app/Http/Controllers/Checkout/CheckoutController.php` redirects back to `cart.show` with a toast when the cart is empty or has blocking issues.

### Post-login 403 / intended redirects

- Confirmed reproduction: a guest requests `/admin` and is redirected to `/login`; the session stores `/admin` as `url.intended`. A customer then logs in through `LoginResponse`, which calls `redirect()->intended(...)`, and is sent to `/admin`, where authorization fails with 403.
- `RedirectsToStorefront::redirectPathToStorefront()` only changes the default redirect for users with `admin.access`; it does not validate the existing intended URL. The same pattern exists in the other custom Fortify responses (`RegisterResponse`, `TwoFactorLoginResponse`, `PasskeyLoginResponse`, `VerifyEmailResponse`, `RedirectAsIntended`) and should be reviewed together.
- `routes/account.php` uses `['auth', 'verified']`; `User` implements `MustVerifyEmail`. Unverified browser requests are redirected to `verification.notice`, while JSON-expecting requests receive 403 from Laravel's `EnsureEmailIsVerified`. Do not weaken account authorization; verify the customer flow redirects cleanly to verification.
- Inactive-account access is handled by `EnsureAccountIsActive`, which redirects to login with an error message rather than 403.
- Existing tests to review/update carefully:
  - `tests/Feature/Auth/AuthenticationTest.php` (`test_login_preserves_the_intended_destination` currently uses `route('profile.edit')`).
  - `tests/Feature/Settings/ProfileUpdateTest.php`, `tests/Feature/Settings/SecurityTest.php` (expect starter settings endpoints/components).
  - `tests/Feature/Account/WishlistTest.php` and `tests/Feature/Admin/AccountEnforcementAndNotificationsTest.php` for unverified/account expectations.
  - `tests/Feature/Auth/EmailVerificationTest.php` (unverified request to starter appearance route redirects to verification notice).

### Starter UI leaks

- `resources/js/app.tsx` global layout mapping:
  - `settings/*` and `teams/*` → `[AppLayout, SettingsLayout]` (starter shell).
  - `account/*` → `[StoreLayout, AccountLayout]`.
  - `storefront/*` → each page renders legacy `StorefrontLayout` itself (except `storefront/checkout`, mapped to `StoreLayout`).
- Customer-visible starter links/pages:
  - `resources/js/components/account/account-nav.tsx`: `Security` used to link to `/settings/security`.
  - `resources/js/pages/account/profile.tsx`: “Manage two-factor authentication & passkeys” used to link to `/settings/security`.
  - `resources/js/components/user-menu-content.tsx`: non-admin `Settings` used to link to `/settings/profile`; admin branch uses `/admin/settings`.
  - `resources/js/layouts/storefront-layout.tsx`: user name link used to point to `/settings/profile`.
  - `resources/js/layouts/settings/layout.tsx`: starter sidebar includes Profile, Security, Teams, Appearance.
  - `resources/js/pages/settings/security.tsx` is the only UI containing password + two-factor + passkey management and renders under starter layout; `/settings/security` uses `RequirePassword` middleware.
  - `resources/js/pages/dashboard.tsx`, `welcome.tsx`, and `resources/js/pages/teams/*` are starter pages; Teams routes remain per O-02.
- No existing `account/security` page exists. `account/profile.tsx` has a separate profile form and password update form; its outer `max-w-7xl px-4 ...` wrapper sits inside the store/account shell and should be reviewed for nested padding consistency.

### Missing address edit page

- `app/Http/Controllers/Account/AddressController.php::edit()` renders `account/addresses/edit` with an `address` prop and `meta`, but `resources/js/pages/account/addresses/` only contains `index.tsx`. The route `account.addresses.edit` (`GET /account/addresses/{address}/edit`) currently points at a nonexistent Inertia page.

## Implementation approach

### Cart CTA

- Add the primary CTA in the order summary area using the existing `Button`/`Link` components; use an `href` to `/checkout` when enabled and a disabled button (or equivalent accessible disabled control) when `cart.has_blocking_issues` is true. Connect the disabled explanation with `aria-describedby` and keep the existing warning banner.
- Keep the empty state unchanged (no CTA). Guest CTA points to `/checkout` and relies on auth middleware + safe intended-URL preservation.
- Do not duplicate checkout validation logic on the client beyond the existing `has_blocking_issues` flag; the server remains authoritative.

### Safe post-authentication redirects

- Extract intended-URL resolution into one shared helper/service used by all custom Fortify response classes (`app/Http/Responses/*`) rather than duplicating path checks.
- Read the intended URL from the session using Laravel's intended mechanism, but validate it before use:
  - Resolve path against the application host and reject external/relative unsafe values.
  - Determine the user's landing permissions: users with `admin.access` may use admin intended paths (and fallback to `/admin`); customers may use allowed storefront/cart/checkout/account/order paths and fallback to the storefront home (or allowed configured default).
  - Reject all admin/restricted intended paths for customers and fall back safely; do not leak admin route details.
  - Keep default behavior aligned with O-05 (customers → storefront `/`, admins → `/admin`) while still honoring allowed intended URLs.
- Ensure consumption/forgetting of `url.intended` is consistent so stale intended URLs do not survive logout or subsequent logins. Verify session regeneration/invalidation on logout/login as part of the audit.
- Unverified accounts: let `verified` middleware redirect browser/Inertia requests to `verification.notice`; make sure any custom post-login redirect resolves to verification or an allowed page rather than an admin 403. Add tests for both browser and JSON-request behavior so the intentional API contract is documented.

### Account security and settings routes

- Add `GET /account/security` (`account.security.edit` or similarly named) guarded by `auth`, `verified`, and password-confirmation middleware matching `/settings/security` where required. Reuse the existing security form/components (`ManageTwoFactor`, `ManagePasskeys`, password update UI) and controller props (password rules, two-factor/passkey state) under `store`+`account` layouts. Avoid duplicating business logic; extract shared view-data logic or parameterize the existing controller if cleaner.
- Point account navigation and profile security links to `/account/security`. Keep password update behavior consistent with existing `/account/password` and settings security endpoints.
- For non-admin authenticated customers, redirect legacy GET `/settings`, `/settings/profile`, `/settings/security`, `/settings/appearance` to the corresponding customer account routes (or equivalent safe fallback for appearance). Keep admin behavior and required POST/PATCH/DELETE compatibility endpoints working; update affected tests deliberately and document any preserved endpoint.
- Keep Teams routes/tests and O-02 behavior intact; do not add customer-facing links to Teams/dashboard starter screens. Starter `AppLayout`/`SettingsLayout` may remain for legacy/Teams/admin compatibility but must not be reachable from customer account/storefront navigation.

### Customer links and layout

- Update `UserMenuContent` non-admin settings link to `/account/profile` (or `/account`); preserve admin branches.
- Update `StorefrontLayout` user link to `/account` (or `/account/profile`).
- Ensure `account/security` uses `StoreLayout` + `AccountLayout` through the existing `account/` layout mapping in `app.tsx`.
- Review account page outer containers for double width/padding against the account layout; normalize where it affects shared customer panel appearance without redesigning pages.
- Add `resources/js/pages/account/addresses/edit.tsx` (probably sharing a form component with the address create flow) using the passed `address` and `meta` props, with validation error display, default flags, and the status/DZ baladiya selectors matching the addresses index/create form.

## Compatibility and documentation notes

- This phase changes customer-facing legacy settings GET destinations and intended-URL behavior; update the affected tests (`ProfileUpdateTest`, `SecurityTest`, `AuthenticationTest`, etc.) to assert the new customer behavior while keeping admin/legacy/Teams coverage explicit.
- No database schema changes are planned.
- New UI labels should use the Phase 19 translation conventions/keys or be structured so the upcoming multilingual catalogs can include them without refactoring.
- Update `docs/PROGRESS.md` and `docs/DEVELOPMENT_ROADMAP.md`; add a decision entry only if the intended-redirect policy or legacy settings redirect policy needs an ADR (otherwise document in these notes).

## Open implementation checks

- Confirm which legacy settings write routes must remain functional for existing tests (`profile.update`, `profile.destroy`, `user-password.update`, `security.edit`) versus redirect only GET pages.
- Confirm how `/settings` and `/settings/appearance` should redirect customers (likely `/account/profile` and `/account`/`/account/profile` or account preferences if no appearance equivalent).
- Confirm whether admin/owner accounts should keep starter settings access or be redirected to `/admin/account`/`/admin/settings`; preserve admin behavior unless tested/decided otherwise.
- Confirm any Inertia header/version or flash-toast interactions for the account security page under password confirmation.
- Confirm the account address form supports edit mode without duplicating the entire create-form markup.

## Implementation status

- `/account/security` now renders the existing security controls inside the account layout, with password updates using `/account/password`.
- Customer account/storefront links target `/account/*`; legacy `/settings`, `/settings/profile`, `/settings/security`, and `/settings/appearance` GET requests redirect into the account panel.
- The old React settings profile, security, and appearance pages were removed. Legacy profile and password write endpoints remain for compatibility, and Teams routes keep their existing shell.
- Automated verification has not been run for this change.
