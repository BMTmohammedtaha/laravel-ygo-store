# Phase 10 — Testing & Acceptance

## Current run (2026-12-31)

- `npm run test:frontend`: **Pass**, 2 files / 4 tests (PriceDisplay and QuantitySelector).
- `php artisan test --filter=BulkCardDeletionTest`: **Pass**, 3 tests / 14 assertions.
- `php artisan test`: **Pass**, 211 tests / 1,871 assertions.
- `vendor/bin/pint --test`, `npm run check`, and `npm run types:check`: **Pass**.
- `composer test`: **Blocked** at Larastan (13 errors in product, catalog, address, and shipping
  code). The PHPUnit suite was run separately and passed.
- Frontend test command is wired into `composer ci:check` and therefore `.github/workflows/tests.yml`.
- Full automated gate, broad backend coverage audit, MySQL concurrency, responsive matrix,
  accessibility audit, defect triage, and QA sign-off have **not yet been completed**. No manual
  browser or MySQL result is claimed here.

## Test Suites & Commands

- Backend: `composer test` (PHPUnit 12, SQLite `:memory:`, `withoutVite()`), `composer lint:check`,
  `composer types:check` (PHPStan level 7 / Larastan), `composer ci:check`.
- Frontend: `npm run types:check`, `npm run check`, `npm run test:frontend` (Vitest + Testing
  Library), `npm run build`.

## Coverage Audit (Traceability Matrix)

- Complete requirement → test mapping per TECHNICAL_NOTES module list; every row status
  `covered` or `gap-closed` (test added this phase) with file/class references; any
  `deferred` requires explicit reason and owner acceptance risk note. Record final matrix
  summary in TESTING.md/PROGRESS at completion.
- Critical paths explicitly verified covered: auth incl. 2FA/passkey regressions, RBAC admin
  authorization, catalog filters/search/sorts, cart + guest merge, checkout pricing/rollback/
  gateways, inventory ledger, order workflow/cancel/refund/expiry, account isolation, admin
  guards/settings effects.

## Added Backend Tests (minimum expected gaps)

- Authorization sweep: every admin route × guest/customer/staff-without-permission/staff-with/
  admin matrix (data-provider or grouped assertions); account routes auth/verified/ownership.
- Edge cases: pagination bounds, invalid/unknown query params ignored, empty DB pages,
  XSS escaping in print/static/order detail outputs, markdown sanitization, coupon boundary
  values/rounding, tax inclusive/exclusive rounding, free-shipping exact threshold, sort
  determinism, search special characters (`%`, `_`) treated safely (escaping/LIKE behavior
  documented), notification not sent on rollback.
- Regression tests for every defect fixed in this phase.

## Frontend Component Tests (Vitest + Testing Library)

- Helper tests `catalog-filters`: all 7 sorts preserved, invalid sort removed, empty values
  omitted, default page omitted, page reset on filter change (not needed for same filter),
  price/level strings, boolean featured, round-trip, query string encoding.
- `PriceDisplay`: formatted price, original price + discount %, null original, zero/large value.
- `AvailabilityBadge`/`StatusBadge`: every enum value label/style/accessible text; unknown
  fallback.
- `ProductCard`: name/href/price/image alt/fallback/badges/out-of-stock; no dead add-to-cart.
- `QuantitySelector`: min/max clamp, +/- handlers, disabled, input parsing/edge, accessible
  labels; keyboard interaction via user-event.
- `CartSummary` (cart page summary component): totals/count render, price-change/unavailable
  notices, empty state, guest hint; formatted strings passed from server not recomputed.
- `SearchBar` (if practical): debounce fires once with query, aborts previous request, Enter
  navigation call spy, Escape closes; mocked router/route modules.
- Optional practical tests: `DeckBuilder` add/remove/zone validation core (pure reducer helper),
  `ProductPicker` selection/dedupe pure helper.

## MySQL Verification (documented + executed when available)

- Full PHPUnit suite on MySQL 8+: all pass (dialect/DDL validated).
- Oversell check: parallel placements for stock=1 → exactly 1 order, stock final 0, ledger
  balanced, loser gets validation failure, no orphan payment/usage rows.
- Coupon race check: usage_limit=1 parallel → 1 usage.
- Record procedure/commands/results; if environment unavailable record explicit not-executed
  status + review of locking/queries (no false claims).

## Responsive Manual Matrix

- Execute viewport × surface matrix (TECHNICAL_NOTES template); record pass/issues per cell;
  fix and re-test; final results summarized in TESTING.md (no open S1/S2 layout defects).

## Accessibility Audit

- Automated: Lighthouse/axe on home, catalog, product, cart, checkout, account, admin
  dashboard/order/settings, login/register; record score/issues.
- Manual: keyboard-only pass (skip link, nav, search combobox, filters/drawer, gallery, quantity,
  forms, dialogs, tabs, permission matrix, toasts, print), focus visibility/trap/return, screen-
  reader labels/landmarks/headings, error announcements, aria-current/live regions, contrast,
  reduced motion, 200% zoom.
- Fix issues (with tests where feasible); re-check; record residual S3/S4 items.

## CI Workflow Verification

- Workflow file runs: PHP tests, Pint check, PHPStan, frontend type check, lint/format check,
  frontend tests, production build; optional MySQL job configured when feasible.
- Local dry-run of equivalent commands all pass; intentional failure propagation checked;
  versions/caching documented.

## Defects & QA Sign-off

- Defect log (ID/severity/description/status/fix test) with S1–S4 definitions; no open S1/S2 at
  exit; S3/S4 backlog documented.
- QA sign-off block in TESTING.md: date, build/commit reference, automated suite totals
  (tests/assertions), traceability summary, MySQL status, responsive matrix result,
  accessibility result, CI result, known issues, sign-off statement.

## Acceptance Criteria

1. Traceability matrix complete with every requirement mapped to passing tests/gap-closed items;
   critical paths covered.
2. Frontend test tooling installed/configured without breaking existing build/check scripts; all
   required component/helper tests pass and run in the quality gate/CI.
3. MySQL procedure documented; results recorded if environment available (or explicit
   unavailable note + dialect review); concurrency tests designed to prove no oversell/coupon
   overuse.
4. Responsive matrix completed across all listed viewports/surfaces with no open S1/S2 issues.
5. Accessibility audit completed; S1/S2 issues fixed and verified; residual issues documented.
6. CI workflow updated and verified locally (`composer ci:check` + npm scripts + frontend tests +
   build all pass).
7. Defect log complete, no open S1/S2; QA sign-off documented.
8. Full checks pass; docs updated; completion report delivered for approval.
