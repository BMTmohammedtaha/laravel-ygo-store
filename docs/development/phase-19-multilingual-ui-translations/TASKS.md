# Tasks

## Planning

- [x] Define supported locales (`en`, `fr`, `ar`), default/fallback behavior, and RTL requirements.
- [x] Define locale resolution precedence and persistence for guests and authenticated users.
- [x] Inventory public, auth, cart/checkout, customer account, admin, email/notification, error-page, and print-view surfaces for translation coverage.
- [x] Confirm non-translated catalog/content boundaries and single-currency behavior.

## Implementation

- [x] Add supported-locale configuration and locale metadata (label, direction, fallback).
- [x] Add `users.locale` preference migration and store default locale setting with validation.
- [x] Add locale-resolution middleware, locale-aware shared Inertia props, and session/user persistence.
- [x] Add language-switch endpoint and language switcher to storefront, admin, and account layouts.
- [ ] Create `lang/en`, `lang/fr`, and `lang/ar` backend message files and translate validation, auth, pagination, flash, error, notification/email, and print-view messages.
- [x] Add frontend translation catalogs and a typed translator with English fallback.
- [x] Translate public storefront pages and components (home, catalog/search, product/card detail, static/contact, cart, checkout).
- [ ] Translate customer account pages and components.
- [ ] Translate admin panel pages, shared admin navigation, and admin components.
- [ ] Implement Arabic RTL document direction, layout mirroring, logical utilities, and directional icon handling.
- [x] Apply locale-aware date/number/DZD formatting without altering stored values or calculations.
- [ ] Update all queued notifications/emails to render in the recipient's preferred locale.
- [x] Add initial focused tests for resolution, persistence, switching, frontend translation coverage/parity, and RTL.
- [ ] Update architecture, database design, decisions, roadmap, and progress documentation.
- [ ] Run focused tests and relevant repository checks; record results in `TESTING.md`.
