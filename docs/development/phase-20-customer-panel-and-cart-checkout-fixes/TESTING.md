# Verification

## Manual acceptance

- Add an eligible product to the cart, open `/cart`, and confirm a primary `Proceed to checkout` button appears in the summary and navigates to `/checkout`.
- Empty the cart and confirm the empty state remains and no checkout CTA is shown.
- Create a cart with a blocking issue (unavailable/out-of-stock item or quantity above available stock) and confirm the warning is shown, the checkout CTA is disabled with an explanation, and the customer cannot proceed from the cart.
- As a guest, click the cart checkout CTA: confirm redirect to login and, after successful login, return to `/checkout`.
- As a guest, visit `/admin`, then log in as a verified customer: confirm the customer lands on an allowed storefront/account page and does not see a 403. Repeat for stale intended URLs after logout/next login.
- Log in as an admin: confirm normal landing on `/admin` and an allowed admin intended URL still works.
- Sign in as an unverified customer and visit `/account` and `/checkout` in a browser: confirm redirect to the email-verification notice rather than 403, and confirm the verification flow remains usable. Verify inactive-account behavior remains the existing redirect.
- As a verified customer, visit `/account`, orders, addresses (list, add, edit, update, delete), profile, password, wishlist, and order tracking pages: confirm all load under the store and account panel chrome with no 403/404 and no starter sidebar/header.
- Log in as a customer and inspect all customer-facing links (storefront header user name, store header user menu, account navigation, account profile): confirm Profile/Settings/Security links open `/account/*` pages using the customer panel UI.
- Open `/account/security`: confirm password, two-factor, and passkey controls render inside the account layout and work (including password-confirmation redirect when enabled).
- Directly request legacy `/settings`, `/settings/profile`, `/settings/security`, and `/settings/appearance` as a customer: confirm they redirect to customer account destinations and never render the starter SettingsLayout UI. Automated redirect coverage was added for all four URLs.
- Confirm Teams routes/settings/admin account remain functional per compatibility requirements and are not linked from customer storefront/account navigation.
- Check desktop and mobile layouts for the cart summary CTA, account security page, and address edit page for overflow, spacing, focus states, and readable disabled-state messaging.

## Automated checks

- Test cart CTA rendering for empty, eligible, and blocking-issue carts; verify the eligible CTA target is `/checkout`, empty hides it, blocking disables it with explanation, and guest auth return preserves `/checkout`.
- Test post-login/registration/verification intended redirects: customer with guest intended `/admin` falls back safely (no 403); customer with intended `/checkout` or `/account/orders` returns there; admin intended `/admin/...` returns there; admin default lands `/admin`; stale intended URL does not leak across logout/login.
- Test unverified customer browser request to `/account`/`/checkout` redirects to `verification.notice`; test JSON-expecting behavior remains as documented; test inactive account behavior.
- Test active verified customer can access all `/account` pages including `account.addresses.edit` and address update; test another customer's address remains inaccessible.
- Test `/account/security` route authorization, password-confirmation middleware parity, props/components, and security management endpoints.
- Test legacy customer `/settings/profile`, `/settings/security`, `/settings/appearance` GET redirects to account equivalents; test required settings write/Teams/admin compatibility tests after updating expectations.
- Test customer-facing components render account destinations (account nav, profile link, storefront user link, user menu) and no customer panel route/link resolves to starter SettingsLayout.
- Test account layout/page wrappers render correctly where component tests exist; run existing full PHP/frontend suites.

## Results

Not started. No code, tests, or checks have been run for this phase yet.
