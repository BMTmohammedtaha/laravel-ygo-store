# Phase 10 — Testing and Quality Assurance

## Objective

Systematically validate the entire application against requirements before performance/security
hardening and launch: audit test coverage and close gaps, add frontend component tests, document
and execute MySQL concurrency verification where available, run responsive and accessibility
audits with fixes, verify the CI workflow, triage and fix defects. Exit only when critical paths
are covered, all automated checks pass, and QA sign-off is documented with no open Severity-1/2
defects.

## Implementation status

In progress. The frontend test runner, initial price/quantity component tests, bulk card deletion
feature tests, and regression expectation updates for recent DZD/ZR Express/admin navigation
changes are implemented. PHPUnit passes (211 tests / 1,871 assertions); frontend checks pass.
The full Composer gate remains blocked by 13 Larastan errors in newer product, YGOPRODeck, and
shipping code. Requirement traceability, broader component/backend gap coverage, MySQL
concurrency execution, browser accessibility/responsive audits, and QA sign-off remain open.

## Scope

### In scope

- **Coverage audit**: requirement-to-test traceability matrix covering every functional area
  (auth/registration/verification/2FA/passkeys/settings/teams regressions, RBAC/admin
  authorization, catalog CRUD, cards/reference/import-export, storefront catalogs/filters/sorts/
  search/static/contact, cart/merge, wishlist, checkout/pricing/tax/coupons/payment gateways,
  orders/workflow/payments/shipments/cancel/refund/expiry/printing, account profile/password/
  addresses/orders, admin customers/coupons/content/settings/shipping/users/roles/activity/
  reports/dashboard). For each requirement record covering test files/classes, mark gaps, add
  missing tests (unit + feature + authorization + validation + edge cases). Critical-path suite
  explicitly listed and verified passing.
- **Frontend component tests** (new dev dependencies: Vitest + `@testing-library/react` +
  `@testing-library/user-event` + `@testing-library/jest-dom` + jsdom; verify whether the
  Vite Plus CLI (`vp test`) or standalone `vitest` should be used with the existing Vite Plus
  config — choose the working configuration, document it). Setup: `vitest.config.*`, test setup
  file with jest-dom matchers, jsdom environment, TS types; npm script `test:frontend`
  (`vitest run`) added and wired into quality gates/CI. Mock Inertia (`@inertiajs/react`)
  router/Link/usePage and Wayfinder-generated route helpers in tests.
  - Required component tests: `PriceDisplay` (formatting, discount/original price display, zero/
    large values), badges (`AvailabilityBadge` in_stock/low_stock/out_of_stock,
    `StatusBadge`/order statuses), `ProductCard` (name/link/price/availability/image/alt, badges),
    `QuantitySelector` (increment/decrement, min/max clamping, disabled, keyboard/input handling,
    onChange args), `CartSummary` (subtotal/count/line items summary/empty state/price-change
    notice if part of component), catalog filter query serialization (pure helper extracted from
    filter components: `serializeCatalogFilters`/`parseCatalogFilters` — round-trip, omits
    defaults/empty, preserves pagination reset on filter change, whitelists sorts, handles
    invalid values). Add tests for `SearchBar` debounce/abort logic if feasible with fake timers,
    `DeckBuilder`/`ProductPicker` core add/remove logic where practical.
  - Ensure components are testable (extract pure helpers; avoid heavy context coupling).
- **MySQL concurrency testing**: document exact procedure and, when a MySQL environment is
  available, run and record results:
  - Configure test DB (`DB_CONNECTION=mysql`, test database, `.env.testing` notes), run full test
    suite against MySQL (portable SQL check), document any dialect fixes.
  - Oversell test: product stock = 1/limited; two parallel checkout placements (or service calls
    in separate processes via `artisan` command/script or HTTP requests) for same product; expect
    exactly one successful order, stock never negative, ledger balanced, loser receives
    validation error, no partial rows.
  - Coupon usage-limit race test: coupon usage_limit=1, two parallel placements; only one order
    consumes coupon.
  - Provide repeatable script/command (e.g. `docs`-documented PHP script or artisan test helper
    not shipped in app, or PHPUnit test skipped unless `DB_CONNECTION=mysql` + env flag) and
    record measured outcomes. SQLite notes: row locks are no-ops; MySQL is the authoritative
    concurrency verification.
- **Responsive manual test matrix**: viewports 375×667, 390×844 (mobile), 768×1024 (tablet),
  1280×800, 1440×900 (desktop); surfaces: home, catalogs + filter drawer, product detail, card
  detail, search/suggestions, cart, checkout, confirmation, account dashboard/orders/addresses/
  profile/wishlist, admin dashboard/products/orders/settings/users/roles/reports/nav, print
  invoice/packing slip. Check no horizontal overflow, touch targets ≥ 44px, nav/drawer usable,
  tables scroll or stack readably, images/forms not clipped, sticky bars don't hide content,
  dialogs fit. Record results; fix defects found.
- **Accessibility audit (WCAG 2.1 AA-oriented)**: automated scan (Lighthouse/axe DevTools where
  available) + manual keyboard/screen-reader checks on key templates: header/nav/search combobox/
  mobile menus, catalog filters/sort/pagination, product gallery/deck builder, cart quantity/
  remove, checkout forms/address/billing/shipping/payment/coupon, account forms, admin tables/
  forms/dialogs/permission matrix/tabs, toasts/flash, print views. Verify: form labels/errors
  (`aria-invalid`, `aria-describedby`), button/icon names, heading hierarchy/landmarks, visible
  focus, skip link, dialog focus trap/Escape/return focus, combobox ARIA pattern, tabs ARIA,
  `aria-current` nav, live regions for cart count/toasts/errors, alt text/empty alt for
  decorative, contrast ≥ 4.5:1 text / 3:1 large & UI, color not sole indicator, reduced motion
  respected, zoom 200% usable. Fix issues found; record residual low-severity notes.
- **CI workflow verification**: inspect `.github/workflows/tests.yml` + `composer ci:check` +
  root `tests.yml`; update workflow to run PHP tests (SQLite + optional MySQL service job matrix),
  Pint lint check, PHPStan, `npm ci`/install, `npm run types:check`, `npm run check` (or
  format/lint), `npm run build`, `npm run test:frontend`; verify steps locally equivalent
  (`composer ci:check` and new frontend script); ensure caching/versions (PHP 8.3/8.4? match
  composer platform), concurrency, and that failing checks fail the build. Record workflow diff
  and local dry-run results.
- **Defect management**: severity definitions (S1 data loss/security/data corruption; S2 major
  broken flow; S3 minor functional; S4 cosmetic); log issues found during audits, fix S1/S2 (and
  S3 where reasonable) with regression tests; final known-issue list (if any) documented with
  severity/owner.
- **QA sign-off**: record matrix results, frontend test summary, MySQL concurrency results (or
  explicit environment-unavailable note with procedure), responsive matrix, accessibility
  findings/fixes, CI verification, remaining defects, and sign-off statement in
  `TESTING.md`/`TECHNICAL_NOTES.md` and `PROGRESS.md`.

### Out of scope

- Performance profiling/optimizations and security hardening beyond fixes for issues found
  (Phases 11); production deployment runbook (Phase 12); new product features; E2E browser
  automation framework (manual matrices + component/feature tests only unless tiny smoke).

## Approach

1. Build traceability matrix from PROJECT_OVERVIEW/DECISIONS/phase TESTING docs against actual
   tests; list uncovered acceptance criteria; add PHPUnit tests for gaps (prioritize critical
   paths and authorization).
2. Add frontend test tooling, extract pure helpers (filter serialization, formatters), write
   component tests, wire scripts/CI.
3. Run audits in order: automated suite locally (SQLite) → MySQL suite/concurrency (if available)
   → responsive matrix → accessibility (automated + manual) → CI workflow check; log and fix
   defects with regression tests; re-run checks after fixes.
4. Write QA sign-off + update docs (`TESTING.md`, `TECHNICAL_NOTES.md`, `PROGRESS.md`);
   completion report; wait for approval.

## Deliverables

- Traceability matrix + gap-filling tests; Vitest/RTL setup, helper extraction, component tests,
  `test:frontend` script; MySQL concurrency procedure/results + any dialect fixes; responsive
  matrix results; accessibility audit results + fixes; updated CI workflow verified; defect log
  with fixes; QA sign-off documentation; full checks passing.

## Dependencies

- All prior phases (00–09) complete and approved; existing PHPUnit suite and built frontend.

## Risks

- Vite Plus test tooling compatibility — `vp` wraps Vite; verify how Vitest integrates (use
  standalone `vitest` with its own config reusing plugins/aliases if `vp test` unsupported);
  avoid breaking `vp build`/`vp check`; document exact working config; pin compatible versions
  (Vitest 3/4 with Vite 8? test install before committing to approach).
- Mocking Inertia/Wayfinder — keep component tests focused on pure props/UI; mock `@inertiajs/
  react` (`Link` renders anchor, `usePage` returns fixture, `router` spies); route helper imports
  from `@/routes`/`@/actions` may require generated files (present after build) — mock modules or
  pass URLs as props; prefer passing hrefs/route helpers via small wrapper functions for
  testability.
- MySQL unavailable in environment — document procedure, provide skipped test/script, record
  explicit "not executed locally; procedure documented" (still validate SQL portability by
  reviewing raw queries for dialect differences; run SQLite full suite). Do not claim executed
  results falsely.
- Audit scope creep — time-box manual audits; fix S1/S2 and high-impact S3; record S3/S4 backlog
  honestly.
- Accessibility fixes causing visual regressions — re-run responsive/component checks after
  changes; update snapshots if any.
- CI workflow diverging from local scripts — make CI call the same composer/npm scripts tested
  locally; verify `composer ci:check` includes frontend tests (add to script or CI step).
- Test flakiness (time-based reports, throttle counters, queue) — freeze time, unique IPs,
  reset rate limiter, sync queue config.
- Dependency additions increasing lockfile/CI time — minimal dev-only deps; Phase 11 runs audit.

## Exit Criteria

- Traceability matrix shows every requirement mapped to passing tests; identified gaps closed.
- Frontend component tests pass and are part of quality gate/CI; pure helper tests cover filter
  query serialization for all 7 sorts and facets.
- MySQL test/concurrency procedure documented; executed with recorded evidence when environment
  available (otherwise explicit note + portable SQL review + SQLite full suite green).
- Responsive matrix completed across listed viewports/surfaces with no S1/S2 layout defects;
  accessibility audit completed with S1/S2 issues fixed and verified by re-check.
- CI workflow updated and locally verified to run all checks (PHP tests, lint, PHPStan, TS,
  frontend tests, build); failure propagation confirmed.
- All automated checks pass (`composer test`, `composer lint:check`, `composer types:check`,
  `npm run types:check`, `npm run check`, `npm run build`, `npm run test:frontend`);
  `composer ci:check` passes.
- QA sign-off documented with defect status (no known open S1/S2); docs updated; completion report
  delivered for approval.
