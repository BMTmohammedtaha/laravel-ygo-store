# Phase 10 — Tasks

Status: Not started (blocked by Phase 09 approval).
Legend: `[x]` complete · `[ ]` pending · `[~]` in progress · `[-]` deferred.

## A. Traceability & backend test gaps

- [ ] Build requirement → test traceability matrix (all modules/acceptance criteria from
      PROJECT_OVERVIEW, DECISIONS, phase TESTING docs); record file/class per requirement
- [ ] Identify untested acceptance criteria/edge cases; add PHPUnit tests (critical paths: auth
      incl. 2FA/passkey regressions, RBAC/admin auth per route, catalog filters/search,
      cart/merge, checkout math/gateways/rollback, inventory ledger, orders workflow/cancel/
      refund/expiry, account ownership, admin guards/settings effects)
- [ ] Add edge-case tests: pagination boundaries, invalid query params, XSS escaping in print/
      static pages, empty states, concurrent-ish double submit (sequential), notification
      rollback safety, coupon boundaries, tax rounding, timezone/date boundaries
- [ ] Run full PHPUnit suite; fix failures/flaky tests (freeze time/IP isolation where needed)
- [ ] Document matrix + coverage approach in TECHNICAL_NOTES (coverage tool optional if xdebug/
      pcov available; otherwise traceability checklist)

## B. Frontend test tooling & component tests

- [ ] Evaluate/install Vitest + `@testing-library/react` + `@testing-library/user-event` +
      `@testing-library/jest-dom` + jsdom (compatible with Vite Plus/vp); configure
      `vitest.config.*` + setup file + TS types; add npm script `test:frontend` (`vitest run`);
      verify it doesn't break `vp build`/`vp check`/`npm run types:check`
- [ ] Extract pure helpers where needed: catalog filter/query serialization (`parse`/`serialize`
      for facets, sorts whitelist, page reset, empty omission), price/discount formatting helpers;
      unit tests cover all 7 sorts, facets, invalid values, round-trip
- [ ] Component tests: `PriceDisplay`, `AvailabilityBadge`, `StatusBadge`, `ProductCard`,
      `QuantitySelector`, `CartSummary` (extract if embedded), `SearchBar` debounce/abort (fake
      timers) where practical, `DeckBuilder`/`ProductPicker` core logic if practical
- [ ] Mock setup for Inertia (`Link`, `usePage`, `router`) and Wayfinder route modules; tests
      runnable in CI headless
- [ ] Wire `test:frontend` into quality gate: add to `composer ci:check` or CI workflow (document
      chosen gate), README/dev notes

## C. MySQL concurrency verification

- [ ] Document MySQL test setup (`DB_CONNECTION=mysql`, test DB, env overrides); run full PHPUnit
      suite against MySQL when available; fix dialect issues (raw SQL DATE/grouping, locks,
      unique/index lengths)
- [ ] Create repeatable oversell concurrency test (script/artisan helper or PHPUnit test gated
      by env) — parallel checkout same product stock=1 → one order, stock 0, balanced ledger;
      record results
- [ ] Coupon usage-limit race test (usage_limit=1 parallel placements → single usage); record
      results
- [ ] Document procedure, commands, expected outcomes, and environment status in
      TECHNICAL_NOTES/TESTING (explicit if not executed locally)

## D. Responsive manual test matrix

- [ ] Test viewports 375×667, 390×844, 768×1024, 1280×800, 1440×900 across surfaces (home,
      catalogs + filter drawer, product, card, search/suggestions, cart, checkout, confirmation,
      account pages, admin dashboard/products/orders/settings/users/roles/reports/nav, print
      views)
- [ ] Record results (pass/issues); fix layout/navigation/overflow/touch-target defects; re-test
      affected surfaces
- [ ] Document matrix + results in TESTING.md

## E. Accessibility audit

- [ ] Automated scan (Lighthouse/axe DevTools where available) on key pages; log issues
- [ ] Manual keyboard audit: skip link, focus order/visibility, dialogs (trap/Escape/return
      focus), menus/nav, search combobox, tabs, filter drawer, forms, permission matrix, toasts
- [ ] Manual semantics/screen-reader checks: labels, errors associations (`aria-invalid`,
      `aria-describedby`), landmarks/headings, button names, `aria-current`, live regions, alt
      text, table headers
- [ ] Contrast/visual checks: text ≥4.5:1, large/UI ≥3:1, focus indicators, color not sole
      indicator, reduced motion, 200% zoom usability
- [ ] Fix issues with regression tests where feasible; re-run audit; document findings/fixes +
      residual S3/S4 notes

## F. CI workflow verification

- [ ] Review `.github/workflows/tests.yml`, root `tests.yml`, `composer ci:check`; update to run:
      PHP tests (SQLite; optional MySQL service job matrix), Pint check, PHPStan, npm install/ci,
      TS typecheck, `npm run check`, frontend tests, production build
- [ ] Ensure caching/versions match local (PHP 8.3/8.4, Node version), failure propagation,
      concurrency config; verify locally equivalent commands all pass (`composer ci:check`, npm
      scripts)
- [ ] Document workflow changes + local verification in TECHNICAL_NOTES

## G. Defects, sign-off, wrap-up

- [ ] Defect log with severity (S1–S4), fix S1/S2 (and reasonable S3) with regression tests;
      record residual known issues with severity
- [ ] QA sign-off section in TESTING.md: traceability summary, automated totals, MySQL status,
      responsive matrix, accessibility status, CI verification, defect status, sign-off statement
- [ ] Update `TECHNICAL_NOTES.md`, `TESTING.md`, `PROGRESS.md`, `DECISIONS.md` (if new decisions:
      frontend test tooling choice, CI gate) 
- [ ] Final full checks: `composer test`, `composer lint:check`, `composer types:check`,
      `npm run types:check`, `npm run check`, `npm run test:frontend`, `npm run build`,
      `composer ci:check`
- [ ] Completion report; wait for approval
# Phase 10 implementation tracker

- [x] Add Vitest + Testing Library + jsdom and a dedicated frontend test command.
- [x] Add initial `PriceDisplay` and `QuantitySelector` behavior tests.
- [x] Include frontend tests in `composer ci:check`.
- [ ] Complete requirement-to-test traceability and backend coverage gaps.
- [x] Add bulk card deletion feature coverage for success, referenced-card atomic rejection,
  and guest/customer authorization.
- [ ] Add remaining required component/helper tests.
- [ ] Run MySQL concurrency checks and document evidence or environment limitation.
- [ ] Complete responsive and accessibility audits and record findings.
- [ ] Verify all CI gates and record QA sign-off.
