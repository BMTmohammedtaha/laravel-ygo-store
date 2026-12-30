# Phase 01 — Testing & Acceptance

## Automated Tests

**Current result:** frontend build, TypeScript, frontend lint, PHP lint, and PHPStan pass. The
feature tests below are present but were not run in this implementation pass. Do not treat the phase
as accepted until the suite passes and the manual checks are recorded.

| Check | Result |
|---|---|
| `npm run types:check` | Pass |
| `npm run check` | Pass — 106 files formatted, 100 linted |
| `npm run build` | Pass — existing optional `fontaine` notice and large app chunk warning |
| `composer lint:check` | Pass |
| `composer types:check` | Pass — 0 errors |
| `composer test` | Not run |
| Manual light/dark contrast and auth/settings regression | Not run |

### Settings & money (Unit/Feature)

- `StoreSettingService` returns seeded defaults when no row exists; casts bool/int/json correctly.
- `set()` persists and flushes cache; second `get()` reflects new value; bulk `setMany()` flushes once.
- `StoreSettingSeeder` is idempotent (run twice → same row count/values).
- `Money::format` cases: 0 → `$0.00`, 12345 → `$123.45`, large values, custom currency, negative
  not expected in domain but deterministic formatting.
- Frontend `formatMoney` logic covered indirectly by `tsc`; unit tests added in Phase 10.

### Shared props & errors (Feature)

- Existing `GET /` page has Inertia props `store.currency.code`, `store.name` plus all legacy props
  (`name`, `auth`, `sidebarOpen`, `currentTeam`, `teams`).
- Unknown URL returns 404 with Inertia component `errors/error` for HTML requests; `Accept:
  application/json` returns JSON 404.
- Forbidden abort(403) renders error component for HTML and JSON 403 for JSON requests.
- Production-mode 500 response does not leak exception message/stack to HTML error page (test with
  `app()->detectEnvironment(fn () => 'production')` or config override; no secrets exposed).

### Regression

- All 96 pre-existing tests pass unchanged.

## Acceptance Criteria (Measurable)

1. `store_settings` table exists; service typed access + caching tested; defaults documented.
2. `store` shared prop present on existing Inertia pages with correct currency/name; legacy props
   unchanged.
3. Error pages render for 403/404/419/429/500/503 in HTML, JSON preserved for JSON clients.
4. Base components exist at documented paths with typed props; `PriceDisplay` accepts integer cents
   and formats them for display; badges map condition/rarity/stock values correctly (type-checked).
5. `StoreLayout`, `AccountLayout`, `AdminLayout` components compile and are reachable through
   resolver rules for future page prefixes; **no temporary/fake routes or placeholder pages were
   added**.
6. `npm run build`, `npm run types:check`, `npm run check` pass.
7. `composer lint:check`, `composer types:check`, `composer test` pass (all tests green).
8. Light/dark tokens audited manually for contrast on primary buttons and stock/condition badges;
   notes recorded in `TECHNICAL_NOTES.md`.

## Manual Checks

- Toggle appearance (light/dark/system) on existing auth/settings pages — no visual regression.
- Existing login/register/settings/team pages still redirect and submit correctly (cookie/CSRF
  behavior unchanged).
- Error page 404 shows home link; mobile viewport renders correctly.
- Flash toast still appears for profile/password updates.
