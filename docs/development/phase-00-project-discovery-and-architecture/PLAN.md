# Phase 00 — Project Discovery and Architecture

## Objective

Complete a full inspection of the Laravel + React starter, document the current state, define the
target architecture/database/roadmap, resolve open decisions with the owner, and fix only the
baseline environment/build/test gaps before feature work starts.

## Status

- Discovery and documentation: **complete** (this documentation set); owner approved architecture,
  database design, roadmap and ADRs on 2026-12-30 with O-01…O-07 resolved.
- Baseline environment remediation: **complete** (2026-12-30); 96 tests, PHP lint/Larastan, TS
  typecheck and frontend lint/format all pass.
- **Awaiting approval to start Phase 01.** No store feature code, migrations, routes or domain
  dependencies added.

## Scope

### In scope

- Inspect project structure, dependencies, versions, auth, frontend architecture, DB, tests.
- Record reusable functionality, missing dependencies, architectural limitations and risks.
- Produce `docs/PROJECT_OVERVIEW.md`, `ARCHITECTURE.md`, `DATABASE_DESIGN.md`,
  `DEVELOPMENT_ROADMAP.md`, `DECISIONS.md`, `PROGRESS.md` and all 13 phase doc folders.
- After approval: repair local baseline tooling only — install frontend dependencies, build assets,
  create storage symlink, make feature tests independent of built assets (`withoutVite()` in
  `Tests\TestCase`), verify lint/static analysis/test/build commands.
- Recommend git initialization and baseline commit.

### Out of scope

- Any product/card/order/cart/admin/storefront code, migrations, routes or dependencies.
- Changing existing behavior, removing Teams, or adding packages.

## Approach

1. Inspect code/config/routes/tests and run baseline commands (done).
2. Write global and phase documentation (done).
3. Present architecture, DB strategy, roadmap and risks; **stop for approval**.
4. After approval: apply baseline remediation, run verification commands, update `TASKS.md` and
   `PROGRESS.md`, present completion report, await approval for Phase 01.

## Key Findings (Summary)

- Laravel 13.50, PHP ^8.3, Inertia 3, React 19, TypeScript 5.7, Tailwind v4, shadcn/Radix, Fortify
  1.45 with registration/password reset/email verification/2FA/passkeys, Wayfinder, Teams feature.
- Local DB is SQLite (7 migrations, 0 users); MySQL is configured and available; test environment
  uses SQLite `:memory:`; 96 PHPUnit test methods exist.
- No store domain code exists (no products, cards, orders, cart, admin, RBAC, content).
- Frontend `node_modules` and `public/build/manifest.json` are missing; tests that render Inertia
  pages currently fail with `ViteManifestNotFoundException`. No git repo, no storage symlink.
- Detailed facts are in `docs/PROJECT_OVERVIEW.md` §5 and `TECHNICAL_NOTES.md`.

## Deliverables

- Complete documentation set under `docs/` (globals + Phase 00–12 four-document sets).
- Approved decisions/open questions resolved in `DECISIONS.md` (O-01…O-07).
- Baseline environment working: `npm run build`, `npm run types:check`, `composer lint:check`,
  `composer types:check`, `composer test` all pass.

## Dependencies

- None (first phase).

## Risks

- Approving architecture without resolving O-01 (guest checkout) or O-03 (RBAC) late can cause
  rework; resolve in this phase.
- Baseline test failure can mask real regressions until fixed; fix first.
- PHP `redis` extension mismatch warning is environmental; project uses database drivers.

## Exit Criteria

- Owner approves `ARCHITECTURE.md`, `DATABASE_DESIGN.md`, `DEVELOPMENT_ROADMAP.md` and decisions.
- Baseline test suite passes (96 existing test methods) with frontend assets built and/or `withoutVite()`.
- Frontend build and type checks pass; PHP lint and Larastan pass.
- `TASKS.md` and `PROGRESS.md` updated; completion report presented.
