# Technical Notes

## Decisions

- Supported locales live in one application-level registry/config (`en`, `fr`, `ar`) with display label, text direction (`ltr`/`rtl`), and fallback. English remains the default and fallback locale.
- Locale resolution order is user account preference → session → configured store default → `en`. Locale values are validated against the supported list on every write path; invalid stored/session values are ignored in favor of the next source.
- Persist guest choice in session via a validated language-switch route and authenticated choice in nullable `users.locale`. A user's saved preference takes precedence across public, admin, and account panels. Switching as a guest does not require authentication; switching while authenticated updates both session and account.
- Store default locale is a `store_settings` key (general group, allowed locale value) editable by admins with settings permissions, falling back to `en` when unset/invalid.
- Backend localization uses Laravel's native translator and `lang/{locale}` files (validation, auth, passwords, pagination, notifications, flash/status, emails, error views). Stay within Laravel's built-in localization; do not add a backend i18n package.
- Frontend localization uses explicit translation catalogs shared with the configured locale and English fallback. Prefer a small typed translator helper (namespaced keys + placeholder interpolation + pluralization) over adding a heavy runtime dependency; translation catalogs must be statically bundled/type-checked so `npm run types:check` catches malformed keys. English remains the source catalog.
- Both frontend and backend catalogs must keep identical key sets per locale; automated parity tests treat missing keys as failures (and the runtime falls back to English defensively).
- `<html lang>` and `dir` are rendered server-side from the active locale (including print views), and the Inertia shared props expose `locale`, `direction`, supported locale options, and translation catalog/namespace data needed by React. Avoid duplicating locale metadata between PHP and TypeScript; derive frontend metadata from the shared props.
- RTL uses Tailwind logical utilities (`ms-*`, `me-*`, `ps-*`, `pe-*`, `start-*`, `end-*`) and `rtl:`/`ltr:` variants instead of hard-coded left/right classes. Directional icons (arrows, chevrons, back links) are mirrored only where meaning changes; non-directional icons and brand assets stay unchanged.
- Formatting stays presentation-only: `Intl.NumberFormat`/`Intl.DateTimeFormat` use the active locale while money continues to use integer minor units and the single DZD currency. Backend `Money` formatting and print views use the request/recipient locale.
- Queued notifications and emails must not render in the locale of the admin/request that triggered them. Capture/derive the recipient's preferred locale when sending (or render the localized template in the recipient's locale at send time).
- Catalog/content data and canonical card game values are not translated. Only UI labels/chrome are localized; filters/search/sorting operate on stored data unchanged.

## Translation key and catalog conventions

- Namespaced keys by surface, e.g. `common.*`, `nav.*`, `storefront.*`, `auth.*`, `cart.*`, `checkout.*`, `account.*`, `admin.*`, `orders.*`, `emails.*`, `enums.*`, `validation.*` (Laravel built-ins stay in their native files).
- Backend PHP files: `lang/{en,fr,ar}/{validation,auth,passwords,pagination,notifications,emails,messages}.php` as appropriate. JSON/PHP parity where used by the frontend must be checked.
- Frontend React strings are accessed only through the translator helper; no hard-coded user-facing strings in covered pages/components. Keep constants/enums mapped to translation keys rather than literal labels.
- Dynamic labels coming from the backend (`adminNav` labels, flash messages, status labels) should be sent as translation keys or localized strings at render time; never send English-only labels to the client and try to translate by matching text.

## Schema and lifecycle notes

- Add nullable `users.locale` string (2–5 chars), optionally indexed; validation restricts values to supported locales. Existing users default to `null` (fall back to session/store default/`en`).
- Add a `store_settings` key for default locale in the general/interface group; existing settings service caching/invalidation applies. Document the setting key and default.
- No changes to product, order, cart, or payment tables. Order/invoice/email content remains derived from snapshots and existing stored data.

## RTL and layout review notes

- Audit layouts (`store`, `admin`, `account`, `auth`) and shared components for directional classes, icon rotation, drawers/modals, tables, pagination, breadcrumbs, toasts, and form controls.
- Arabic typography should remain legible with the existing font stack; add a fallback font only if system fonts render poorly, without blocking on external network fonts.
- Mixed LTR content inside RTL UI (SKUs, card numbers, set codes, emails, URLs, prices) must keep appropriate direction/`bdi` handling where needed.

## Open implementation checks

- Inventory all visible strings across the 75 page modules and shared components, admin nav, flash/notification messages, validation attributes, print views, and error pages before translating; create a coverage checklist per surface.
- Confirm existing tests that assert English text are either updated to translated output or to translation keys without weakening behavior assertions.
- Confirm starter Teams/legacy settings page scope: shared shell/navigation translates, but legacy Teams page internals remain out of scope unless already covered by shared components.
- Confirm recipient-locale behavior for all queued notifications/emails and the primary-admin platform-owned notification recipient.
- Confirm locale session behavior for guest pages and ensure language switching is not cached across users.

## Implementation status

In progress. Locale configuration, user/session resolution, switching, shared Inertia metadata, default-locale settings, typed frontend catalogs, public storefront/cart/checkout/contact translation, backend auth/validation/error/order-email messages, locale-aware formatting, and focused tests are implemented. Admin/account page-by-page translation, complete notification/print coverage, and the full RTL visual audit remain.
