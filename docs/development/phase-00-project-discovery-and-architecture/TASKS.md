# Phase 00 — Tasks

Status: Complete — discovery, docs and baseline remediation done; awaiting approval to start Phase 01.
Legend: `[x]` complete · `[ ]` pending · `[~]` in progress · `[-]` deferred (reason required).

## A. Project discovery

- [x] Inventory project structure, config, routes, models, migrations, seeders
- [x] Record framework/library versions (Laravel 13.50, PHP ^8.3, Inertia 3, React 19, TS 5.7, Tailwind 4)
- [x] Inspect authentication (Fortify features, 2FA, passkeys, Teams personal team + redirects)
- [x] Inspect frontend architecture (layouts, pages, components, Wayfinder, styling, appearance)
- [x] Inspect database (SQLite local, 7 migrations, MySQL config, 0 users) and test environment
- [x] Identify reusable functionality (UI primitives, layouts, auth, settings, teams)
- [x] Identify missing dependencies/capabilities (RBAC, catalog, orders, cart, payments, media,
      search, admin, storefront, content, API-less Inertia approach)
- [x] List architectural limitations and risks
- [x] Run baseline commands: `php artisan test`, `php artisan migrate:status`, `php artisan route:list`
- [x] Document findings in `docs/PROJECT_OVERVIEW.md`

## B. Architecture & planning documentation

- [x] `docs/ARCHITECTURE.md` (as-is + target architecture, routes, flows, conventions)
- [x] `docs/DATABASE_DESIGN.md` (schema dictionary, ERD, indexes, invariants, migration phases)
- [x] `docs/DEVELOPMENT_ROADMAP.md` (phases, milestones, risks, definition of done)
- [x] `docs/DECISIONS.md` (ADR-001…ADR-023, resolved questions O-01…O-07)
- [x] `docs/PROGRESS.md` (status tracker)
- [x] Phase 01–12 folders with `PLAN.md`, `TASKS.md`, `TECHNICAL_NOTES.md`, `TESTING.md`
- [x] Present roadmap/risk summary and stop for approval

## C. Approval gate

- [x] Owner approves architecture, database design, roadmap and decisions (2026-12-30)
- [x] Owner answers open questions O-01…O-07 (or accepts recommendations) — decisions recorded
- [x] Record approval date and accepted ADRs in `docs/DECISIONS.md`

## D. Baseline remediation (after approval)

- [x] Install frontend dependencies (`npm install`; lockfile created/updated)
- [x] Verify `npm run build` produces `public/build/manifest.json`
- [x] Add `$this->withoutVite()` to `Tests\TestCase::setUp()` so feature tests do not require built assets
- [x] Re-run `php artisan test` — all 96 existing tests pass
- [x] Run `composer lint:check`, `composer types:check`, `npm run types:check`, `npm run check`
- [x] Create public storage symlink (`php artisan storage:link`)
- [x] Configure local display name (`.env` `APP_NAME` for store; no secrets committed)
- [ ] Recommend/perform git initialization + baseline commit (owner decision; not initialized)
- [x] Review CI workflow (`.github/workflows/tests.yml`) asset build step needs
- [x] Update `TECHNICAL_NOTES.md` and `PROGRESS.md` with results; present completion report and
      wait for approval before Phase 01
