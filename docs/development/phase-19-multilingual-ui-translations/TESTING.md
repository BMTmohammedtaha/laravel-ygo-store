# Verification

## Manual acceptance

- Visit public storefront, auth, cart/checkout, customer account, and admin pages; switch between English, French, and Arabic and confirm each page updates without untranslated visible strings or raw translation keys.
- Confirm guest language choice persists while browsing and after login; confirm an authenticated user's chosen language persists after logout/login and matches across public, admin, and account panels.
- Set an invalid/unsupported locale via request/session manipulation and confirm it is rejected and the UI falls back to English.
- Confirm admin can change the default store locale in settings and guests without a session preference see it.
- Confirm Arabic renders RTL: `<html lang="ar" dir="rtl">`, mirrored navigation/drawers/alignment, readable tables/forms/modals/pagination/breadcrumbs, mirrored directional icons, and unbroken mixed-direction values (SKU, email, set code, price).
- Confirm validation errors, flash toasts, error pages, notifications/emails, and invoice/packing-slip print views appear in the expected locale; queued notifications use the recipient's preferred locale.
- Confirm dates, numbers, and DZD currency display localized while totals and stored amounts are unchanged.
- Confirm user/catalog content remains unchanged across languages (product/card names, descriptions, static pages, banners).
- Check mobile and desktop for both LTR and RTL overflow/overlap.

## Automated checks

- Test locale resolution precedence: user preference → session → store default → `en`.
- Test the language-switch endpoint validates supported locales, updates the session, persists authenticated user preference, and rejects unsupported values.
- Test guest persistence across requests and user preference across logout/login.
- Test `<html lang dir>` and Inertia shared locale props for `en`, `fr`, `ar`, including Arabic `rtl`.
- Test translation catalog parity across `en`, `fr`, and `ar` for backend and frontend keys; test English fallback for a missing key.
- Test representative localized responses/pages for public storefront, auth, customer account, and admin panels in all three locales.
- Test localized validation/auth/error/flash messages and recipient-locale queued notification/email rendering.
- Test localized date/number/currency formatting does not alter stored values or order totals.
- Run focused tests and the required repository checks after implementation.

## Results

Checks completed so far:

- `php artisan test --compact tests/Feature/LocalePreferenceTest.php tests/Feature/SharedInertiaPropsTest.php` — passed (7 tests, 89 assertions).
- `npm run test:frontend -- tests/frontend/i18n.test.ts` — passed (2 tests).
- `npm run types:check` — passed.
- `npm run check` — passed (190 files formatted, no lint warnings/errors).
- `npm run test:frontend -- tests/frontend/i18n.test.ts` — passed after the public catalog expansion (2 tests).

PHP printed a startup warning because the installed Redis extension was compiled for a different PHP module API; it did not affect these test results. Manual RTL acceptance and admin/account page coverage have not been completed, and broader backend/frontend suites have not been run.
