# Phase 10 — Technical Notes

## Frontend test tooling (decide at implementation)

- Starter uses **Vite Plus** (`vp` CLI, package `vite-plus@1.12.0`, `vite` aliased to
  `@voidzero-dev/vite-plus-core@8.4.5000`) with scripts `dev/build/check/types:check` and
  React 19 + Inertia 3 + TS 5.7. Wayfinder generates route/action helpers under
  `resources/js/routes` / `resources/js/actions` (verify exact paths after build).
- Approach: add dev dependencies `vitest`, `jsdom`, `@testing-library/react`,
  `@testing-library/user-event`, `@testing-library/jest-dom`, `@types/...` as needed; check
  compatibility with React 19 (Testing Library 16+) and the Vite Plus core. Options:
  1. `vp test` if Vite Plus CLI exposes Vitest-backed `test` command with config in
     `vite.config.ts` (`test` key) — verify with `vp --help`/docs during implementation;
  2. Standalone `vitest run` with a dedicated `vitest.config.ts` (defineConfig from `vitest/config`,
     react plugin, `environment: 'jsdom'`, `setupFiles`, alias `@` → `resources/js`, exclude
     Wayfinder generated files from coverage) — preferred fallback if (1) is unsupported or
     unstable.
- Do not break `vp check`/`npm run build`/`npm run types:check`; exclude test files from
  production build if needed (Vite only bundles from entry, fine) and include Vitest globals types
  in a test-specific tsconfig or explicit imports (`import { describe, it, expect, vi } from
  'vitest'`) so `tsc --noEmit` passes.
- Add `"test:frontend": "vitest run"` (and optionally `"test:frontend:watch": "vitest"`); wire
  into `composer ci:check` after frontend install? Note: composer script runs npm commands; npm
  deps installed in CI before; add step or script entry (`npm run test:frontend`) so local
  `composer ci:check` requires node_modules (documented prerequisite, same as `npm run check`).
- Test layout: `resources/js/**/__tests__/*.test.tsx` or `tests/frontend/` — choose colocated
  `*.test.tsx` next to components/helpers (excluded from production bundle automatically);
  document pattern.
- Setup file: `resources/js/test/setup.ts` importing `@testing-library/jest-dom/vitest`; global
  cleanup; jsdom polyfills for `matchMedia`, `ResizeObserver`, `scrollIntoView` if components need
  them.

### Mocking

- `@inertiajs/react`: mock module in tests (`vi.mock('@inertiajs/react', ...)`) providing
  `Link` as anchor, `usePage` returning fixture shared props, `router` spies
  (`router.post/patch/delete/get/visit/reload`), `useForm` minimal if component uses it.
- Wayfinder route helpers: generated modules import from `@/routes/...`/`@/actions/...`; testing
  components that import them directly may require generated files (created by Vite plugin during
  build/dev). Prefer components that accept hrefs/callbacks as props OR mock the route module
  path in tests (`vi.mock('@/routes/cart', () => ...)`); verify generated modules exist in fresh
  clones (build generates them) — document to run `npm run build`/`vp build` before frontend tests
  in CI, or mock at module boundary consistently.
- Pure helpers preferred for logic-heavy tests (no DOM mocking needed):
  `resources/js/lib/catalog-filters.ts`:
  - `type CatalogFilters = { q?, category?, min_price?, max_price?, availability?, condition?,
    rarity?, language?, edition?, card_type?, attribute?, monster_type?, level_min?, level_max?,
    archetype?, set?, sealed_type?, accessory_type?, deck_format?, featured?, sort?, page? }`
  - `serializeCatalogFilters(filters, { defaults })`: drops empty/null/undefined, omits default
    sort/page, stringifies values, whitelists keys/sort; returns `Record<string, string>`.
  - `catalogFiltersFromParams(params)` or server props already provide normalized filters — keep
    helper for building router.get params on change (resets `page` when non-page filter changes).
  - Tests: all 7 sorts kept, invalid sort dropped, empty values omitted, page reset rule,
    price/level ranges, booleans (`featured=1`), query-string round-trip.
- `PriceDisplay` tests: integer cents → formatted string from props (no client currency math),
  original price strikethrough + discount percent display rules, null original price, zero.
- `QuantitySelector`: initial value, plus/minus calls onChange with clamped values, max=stock,
  min=1, disable at bounds/disabled prop, manual input parse/clamp, accessible labels.
- `ProductCard`: renders name, href, formatted price, availability badge, image alt/fallback,
  type badges; out-of-stock state.
- `CartSummary`: subtotal/count rendering, price-change notice/warnings passed via props, empty
  state; extract summary from cart page into `components/storefront/CartSummary.tsx` if not
  already separate (update page usage) before testing.
- Badges: `AvailabilityBadge` maps status → label/style/aria; `StatusBadge` maps order/payment/
  coupon/contact statuses → human label (unknown fallback).
- React 19 + Testing Library: use `userEvent.setup()`, `await user.click`, avoid `act` warnings;
  timer tests (`SearchBar` debounce) use `vi.useFakeTimers()` + `advanceTimersByTimeAsync`.

## Traceability matrix (maintain during phase)

Create table in this file (or TESTING.md) with columns: Requirement/area → Source (phase/ADR/
overview) → Test files/classes → Status (covered/gap-added/deferred-with-reason). Modules to
enumerate (at minimum):

1. Auth: registration, login, email verification, password reset, password confirmation, 2FA
   enable/confirm/disable/recovery codes, passkeys (existing starter tests regression), inactive
   account block, session middleware.
2. RBAC: roles/permissions seeding, Gate::before admin, route middleware per admin group,
   non-admin staff restrictions, last-admin/system-role/self guards, customer isolation.
3. Catalog admin: product CRUD 6 types, images, stock ledger, archive/restore, bulk, import/
   export, cards/printings/sets/references CRUD + delete guards, card import, activity logs.
4. Storefront: homepage banners/sections/fallback/empty, 9 catalog routes, facets, 7 sorts,
   pagination 24, product detail 6 types/404/related, card detail listings, card-sets, search
   fields/relevance/groups, suggestions JSON/rate limit, static pages/markdown sanitize/404,
   contact validation/honeypot/throttle/notification, SEO meta/noindex.
5. Cart/wishlist: guest cookie cart, persistence/isolation, add/update/remove/clear validation,
   totals/price-change, merge-on-login variants, prune command, wishlist auth/toggle/unavailable.
6. Pricing/checkout: calculators tax modes/shipping/free threshold/coupons scopes/limits/caps/
   rounding, gateway manager/disabled, checkout page guards/quote/coupon session, PlaceOrder
   success/rollback/snapshots/numbers/stock ledger/coupon usage/notifications, confirmation
   auth.
7. Orders admin: index/detail/filters/search, transitions matrix, record payment, cancel
   restock/guards, refund partial/full/restock guards/statuses, shipments create/update/deliver,
   print invoice/packing slip/escaping/hide prices, expire-unpaid command/schedule, best sellers.
8. Account: dashboard, orders isolation/detail/tracking/payment instructions, profile email
   verification reset/notification, password rules, addresses CRUD/default invariants/
   ownership, wishlist nav, legacy settings/teams regressions.
9. Admin advanced: customers/deactivation enforcement/login/middleware, coupons CRUD/scope/
   usage/delete guard, banners files/links, homepage sections config/lookup, pages publish/
   reserved slugs, contact inbox, settings groups/permissions/effects/conversions, payment
   methods toggles, shipping methods, users/roles CRUD/guards, activity filters, reports
   revenue formula/series/best sellers/category/low stock/movements, dashboard KPIs, low stock &
   account status notifications.
10. Cross-cutting: frontend helpers/components (this phase), print XSS, rate limits
    (suggestions/contact/checkout/lookup), file cleanup, empty DB states, error pages/403/404,
    mail queue config.

## MySQL concurrency procedure

Environment (when available): MySQL 8+ service; create database `ygo_store_test`; run
`DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 DB_DATABASE=ygo_store_test DB_USERNAME=...
DB_PASSWORD=... php artisan test` (phpunit.xml env overrides: ensure test env can be overridden
via environment variables — `phpunit.xml` `<env name="DB_CONNECTION" value="sqlite"/>` may force
SQLite; run with `--env` or temporarily override via `DB_CONNECTION=mysql` if phpunit respects
existing env only when not `force="true"`; document exact method found). Full suite pass on
MySQL validates migrations (index lengths etc.) and queries.

Oversell test design (documented script or env-gated PHPUnit test):

- Seed product stock = 1, user, cart with quantity 1, shipping method, gateway, address.
- Spawn two concurrent processes each invoking placement for separate users/carts (two users,
  each cart with same product qty 1) via a small PHP script bootstrapping Laravel or two parallel
  HTTP requests to a test route? Prefer `proc_open`/`pcntl_fork` script at
  `scripts/mysql-concurrency-check.php` (not loaded by app) that boots kernel and calls
  `PlaceOrder` twice in parallel with barrier; or use `artisan` command? Keep simple: two
  background `php artisan tinker --execute`? Tinker may not be installed. Provide standalone
  script using `require vendor/autoload.php` + bootstrap app, with DB transaction isolation and
  row locks; assert one success, one failure `ValidationException`, final stock 0, one order,
  one `sale` movement, ledger balanced. Document output/evidence.
- Coupon race: coupon usage_limit 1, two users/carts valid; parallel placements → one succeeds
  with usage row, other fails coupon validation; coupon usage count 1.
- If environment unavailable: mark procedure documented/not executed; SQLite suite unaffected
  (locks no-op). Record honestly in TESTING.md.

## CI workflow notes

- Existing `.github/workflows/tests.yml` (and root `tests.yml`?) — inspect during implementation;
  align actions with composer scripts:
  - PHP job: setup PHP (match `composer.json` platform/`^8.3`), composer install (cache),
    `cp .env.example .env` + `php artisan key:generate` (if needed for tests), `php artisan test`
    (SQLite), `composer lint:check`, `composer types:check`.
  - Node job (or combined): setup Node (match local version; `package.json` engines if any),
    `npm ci` or `npm install` (respect lockfile manager — note starter uses pnpm workspace file
    `pnpm-workspace.yaml` and `.npmrc`; verify package manager lockfile in repo root at
    implementation; Phase 00 noted `npm install` baseline; use whatever lockfile exists), `npm run
    types:check`, `npm run check`, `npm run test:frontend`, `npm run build`.
  - Optional MySQL matrix job: service mysql:8, env DB_*, migrate + test suite (can be
    continue-on-error? No — make it real job if MySQL available in CI; document runtime).
  - Ensure `composer ci:check` locally runs the same (it runs `npm run check`, `npm run
    types:check`, tests; consider adding `npm run test:frontend` + `composer lint:check` already
    included? composer ci:check shown: `npm run check`, `npm run types:check`, `@test` where
    `@test` includes lint? Starter `test` script begins with `@php artisan config:clear`, `@lint:
    check`? — inspect `composer.json` at implementation and document exact composition; add
    frontend test step to CI and/or script without duplicating heavy work).
- Failure propagation: default shell `set -e` in GH Actions steps; verify one intentionally
  failing check locally would fail command (no `|| true`).

## Responsive matrix template

| Surface | 375×667 | 390×844 | 768×1024 | 1280×800 | 1440×900 | Notes/fixes |
|---|---|---|---|---|---|---|
| Home | | | | | | |
| Catalogs + filter drawer | | | | | | |
| Product detail / gallery | | | | | | |
| Card detail / listings | | | | | | |
| Search + suggestions | | | | | | |
| Cart | | | | | | |
| Checkout / confirmation | | | | | | |
| Account pages | | | | | | |
| Admin dashboard/tables/forms | | | | | | |
| Admin order detail/dialogs | | | | | | |
| Settings/permission matrix | | | | | | |
| Reports | | | | | | |
| Print invoice/packing slip | | | | | | |

Criteria: no horizontal page overflow (tables may scroll within container), tap targets ≥44px,
drawer/nav/dialog usable with touch, focus visible, text not clipped, images maintain aspect,
sticky elements don't obscure content, print preview paginates cleanly.

## Accessibility checklist (audit + fixes)

- Landmarks (`header/nav/main/footer`), one `h1`/page, logical headings, skip-to-content link.
- Forms: every input associated label; required/invalid states announced (`aria-invalid`,
  `aria-describedby` error ids); error summary focus on submit failure where implemented.
- Buttons/links: accessible names for icon buttons (cart, menu, quantity +/-, remove, dialogs);
  external tracking links announce new tab (`rel`+sr-only text or aria-label).
- Dialogs: Radix Dialog handles focus trap/Escape typically — verify; ConfirmDialog destructive
  focus management.
- Combobox (search suggestions): roles/aria-expanded/aria-controls/aria-activedescendant,
  keyboard arrows/Enter/Escape, listbox/option ids.
- Tabs (settings/reports): Radix Tabs or custom with proper roles/aria-selected/keyboard.
- Nav: `aria-current="page"` on active items; mobile menu `aria-expanded`/`aria-controls`.
- Live regions: cart count updates and flash toasts announced (`aria-live="polite"`/sonner
  aria-live config), validation errors focusable.
- Tables: `<th scope="col">`, captions/aria-label for admin/report tables; responsive wrappers.
- Images: alt from data/fallback; decorative empty alt.
- Contrast: verify Tailwind theme tokens used meet AA; adjust classes (e.g. muted-foreground on
  muted backgrounds, destructive red) where flagged; focus ring contrast.
- Motion: respect `prefers-reduced-motion` for transitions/animations.
- Zoom 200%: no loss of content/functionality.
- Tools: Lighthouse accessibility category + axe DevTools; note score/date in TESTING.

## Severity definitions

- **S1** — data loss/corruption, security breach, payment/stock corruption, complete outage.
- **S2** — major flow broken (checkout, cart, admin order action, auth, catalog filters,
  authorization bypass).
- **S3** — minor functional bug/workaround exists, non-critical validation gap, notable a11y/
  responsive issue.
- **S4** — cosmetic/copy/minor polish.
Exit requires zero open S1/S2; S3/S4 logged with disposition.
# Current implementation notes

- Frontend tests use standalone Vitest 5 with jsdom and React Testing Library. The separate
  `vitest.config.ts` avoids loading Laravel/Wayfinder build plugins into test startup and maps
  `@` to `resources/js`.
- Tests live in `tests/frontend/`; `npm run test:frontend` runs them. Composer's `ci:check` calls
  this script, so the existing GitHub Actions Composer gate runs it as well.
- Initial coverage exercises DZD price rendering/discount visibility and quantity button,
  clamping, typed input, and blur behavior. The selector is controlled, so parent state owns
  value changes.
- `BulkCardDeletionTest` covers successful deletion with unused printings, atomic rejection when
  a selected card has a product listing, and guest/customer access denial.
- `php artisan test` passes with 211 tests and 1,871 assertions. The suite included stale
  expectations for the DZD default, ZR Express settings group, and admin account navigation;
  those were updated to match current behavior. A duplicate settings fixture now uses an upsert.
- First complete `composer test` attempt is blocked at Larastan with 13 reported type errors in
  product creation/serialization, YGOPRODeck catalog mapping, address normalization, and ZR
  Express response handling. Pint passes after formatting remediation.
