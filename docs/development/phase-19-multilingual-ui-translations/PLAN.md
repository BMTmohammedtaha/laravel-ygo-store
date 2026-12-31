# Phase 19 — Multilingual UI Translations (English, French, Arabic)

## Goal

Make the public storefront, admin panel, and customer (client) account area usable in English, French, and Arabic, with a persistent language switcher and correct right-to-left (RTL) rendering for Arabic.

## Supported locales

- `en` — English (default and fallback), left-to-right.
- `fr` — French, left-to-right.
- `ar` — Arabic, right-to-left.

## Locale resolution and persistence

- Resolve the active locale in this order: authenticated user's saved language → session language (for guests and before the user has saved one) → configured store default locale → `en` fallback.
- Switching language is an explicit action available in the public storefront, admin panel, and client account layouts. It updates the session immediately and, for authenticated users, saves the preference on their account.
- Unsupported locale codes are rejected by validation and always fall back to `en` when stored/legacy values are invalid.
- One language preference applies to the same user across panels; admins can also set the store's default locale in store settings.

## Translation scope

- Backend user-facing messages: Laravel validation, authentication/password, pagination, flash/status messages, error pages, notifications and transactional emails, and printable invoice/packing-slip views.
- Frontend UI strings in React/Inertia pages and components: public storefront (home, catalogs, search, product/card detail, static pages, contact), auth pages, cart/checkout, customer account (dashboard, orders, addresses, profile, wishlist, security/settings), and admin panel (dashboard, navigation, products, cards/reference data, orders, customers, coupons, content, shipping/payment, users/roles, logs, reports, settings).
- Shared navigation labels, enums/status badges, form labels/placeholders, validation errors, empty states, dialogs, toasts, and accessibility labels/ARIA text.
- Arabic RTL: document `lang`/`dir` attributes, mirrored layout/navigation, logical spacing/alignment, mirrored directional icons, and readable forms/tables/modals on mobile and desktop.
- Locale-aware display formatting for dates, numbers, and DZD currency while preserving stored values and existing money calculations.

## Non-translated data

- Catalog and user-entered content remains as entered: product/card names, card metadata, set names, archetypes, conditions, rarities, descriptions, images, static page bodies, banners, coupon/user names, addresses, and admin-entered notes. Admin UI labels around these records are translated; the records themselves are not machine-translated.
- Card game domain values used as canonical data (e.g. card names, set codes, archetype names) are displayed unchanged; only surrounding UI chrome and reference labels are localized.

## Scope

- Add supported-locale configuration, locale resolution middleware, and locale persistence for guests (session) and users (account preference).
- Add a validated language-switch endpoint and language switcher to the public, admin, and account layouts.
- Add a store default locale setting in admin store settings.
- Provide complete `en`, `fr`, and `ar` translation catalogs for backend messages and frontend UI, with English fallback for any missing key and a documented key convention.
- Translate all covered public, auth, cart/checkout, customer account, admin, email/notification, error-page, and print-view strings.
- Add RTL support for Arabic, including document direction, layout mirroring, and component review.
- Add tests for resolution precedence, persistence, validation/rejection, translation key parity, representative localized pages, localized messages, and RTL attributes.
- Update architecture, database, decisions, roadmap, and progress documentation.

## Acceptance criteria

1. English, French, and Arabic are selectable from public, admin, and client account layouts; switching immediately reflects in the current page and persists across navigation.
2. Guest language choice persists for the session; authenticated users' choice persists in their account, survives logout/login, and is shared across public/admin/account panels.
3. Locale resolution follows the documented precedence; unsupported/invalid locale codes never crash the app and fall back to English.
4. Covered public, auth, cart/checkout, customer account, and admin surfaces display translated labels, navigation, validation/flash messages, empty states, dialogs, toasts, and accessibility text; no visible raw translation keys or untranslated hard-coded English remains on covered surfaces.
5. Arabic renders right-to-left (`<html lang="ar" dir="rtl">`), mirrored navigation/layouts, correct text alignment and spacing, and no clipped/overlapping controls on mobile and desktop.
6. Backend messages (validation, auth, notifications/emails, print views) use the recipient/request locale, and queued notifications use the recipient's preferred locale.
7. Translation catalogs for `en`, `fr`, and `ar` have matching key coverage enforced by automated checks, with English fallback behavior tested.
8. Dates, numbers, and DZD currency format according to the active locale without changing stored amounts or totals.
9. Existing functionality, authorization, checkout/order invariants, and the existing test suite remain green; automated tests cover the new behavior and relevant checks pass.

## Out of scope

- Additional languages beyond English, French, and Arabic.
- Translating catalog/product/card data, CMS page bodies, banners, or user-entered content; per-locale content tables or machine translation.
- Locale-prefixed URLs/subdomains, localized slugs, `hreflang`, or per-locale SEO metadata.
- Multi-currency conversion or changing the single DZD store currency.
- RTL support for admin-managed rich text/Markdown content direction beyond rendering container direction.
- Translating legacy starter Teams pages beyond shared navigation/shell strings.
