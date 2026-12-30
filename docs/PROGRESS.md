# Progress Tracker

> Last updated: 2026-12-31 (Phase 01 implementation underway; acceptance checks pending)
> Current phase: **Phase 01 — foundation and design system implementation complete; verification pending**
> Store feature phases remain unstarted; see §1 for the ad-hoc slice.

## 1. Status Snapshot

| Item | Value |
|---|---|
| Discovery completed | Yes — full project inspection, baseline checks, risk list |
| Architecture / DB / roadmap / ADRs | Approved by owner 2026-12-30; O-01…O-07 resolved (`docs/DECISIONS.md`) |
| Phase docs | All 13 folders × 4 docs complete (52 files) |
| Application code changes | Phase 00 baseline remediation, ad-hoc pending-purchase lifecycle slice (ADR-024), and Phase 01 foundation implementation. Later phase work remains unstarted |
| Ad-hoc feature | **Implemented** — purchase holds card/product as `pending_purchase` and hides them publicly until admin approve/cancel; approve decrements stock, cancel restores |
| Roadmap approval | **Approved** (2026-12-30) |
| Test suite | **Pass** — 105 tests, 461 assertions (96 baseline + 9 pending-purchase lifecycle) |
| Static checks | **Pass** — Pint, Larastan level 7 (0 errors), `tsc --noEmit`, `vp check` |
| Frontend deps installed | Yes — 236 packages; `package-lock.json` created |
| Frontend build | **Pass** — `public/build/manifest.json` present (needs network to `fonts.bunny.net` on fresh builds) |
| Storage link | Present (`public/storage -> storage/app/public`) |
| Git repository | Initialized (`main`, baseline commit `e49cce1`) |
| Local DB | SQLite; run `php artisan migrate` to apply the pending-purchase migrations locally |

## 2. Phase Status

| Phase | Name | Status | Completion notes |
|---|---|---|---|
| 00 | Project Discovery and Architecture | Complete | Docs approved; baseline remediation done; completion report delivered |
| 01 | Foundation and Design System | In progress | Implementation is present; frontend build, TypeScript/lint, PHP lint and PHPStan pass. Tests and manual checks pending |
| 02 | Authentication and User Management | Not started | Redirect behavior updated for approved O-02/O-05 |
| 03 | Database and Product Catalog | Not started | |
| 04 | Admin Dashboard and Product Management | Not started | Includes `/admin` landing for admins (O-05) |
| 05 | Public Storefront | Not started | Includes legal draft templates (O-07) |
| 06 | Shopping Cart and Wishlist | Not started | |
| 07 | Checkout and Orders | Not started | |
| 08 | Customer Dashboard | Not started | |
| 09 | Advanced Admin Features | Not started | |
| 10 | Testing and Quality Assurance | Not started | |
| 11 | Performance and Security | Not started | |
| 12 | Production Readiness | Not started | |

Status vocabulary: `Not started`, `In progress`, `Blocked`, `Awaiting approval`, `Complete`.

## 3. Resolved Owner Decisions (2026-12-30)

- O-01: Checkout requires login (guest cart merges on login).
- O-02: Keep Teams routes/settings/invitations/dashboard; replace default login landing per O-05.
- O-03: Custom RBAC tables (`roles`, `permissions`, pivots); no Spatie package.
- O-04: GD-only `ImageProcessor`; no Intervention Image.
- O-05: Customers land on storefront `/` after login/registration; admins land on `/admin` from
  Phase 04; intended URL still honored.
- O-06: Inertia SSR disabled for v1; opt-in procedure documented in Phase 12.
- O-07: Seed clearly-marked draft legal templates (shipping, returns, privacy, terms) for owner/
  legal review; not legal advice.

## 4. Phase 00 Verification

| Check | Result |
|---|---|
| `npm install` | Pass (236 packages) |
| `npm run build` | Pass (fontaine optional warning, main chunk >500 kB) |
| `php artisan storage:link` | Pass |
| `php artisan test` | Pass — 96 tests, 344 assertions |
| `composer lint:check` | Pass |
| `composer types:check` | Pass — 0 errors (script now passes `--memory-limit=1G`) |
| `npm run types:check` | Pass |
| `npm run check` | Pass — 82 formatted, 76 linted |
| `composer ci:check` | Pass |

## 5. Baseline Metrics (from inspection)

- Laravel 13.50.0 / PHP 8.5.14 runtime (composer requires ^8.3)
- 7 migrations, 4 app models (`User`, `Team`, `Membership`, `TeamInvitation`) + Fortify passkey model
- 59 registered routes (Fortify auth + starter + teams/settings)
- 96 PHPUnit test methods in `tests/` (Auth, Settings, Teams, Dashboard, Example)
- ~45 shadcn/ui components, 4 layouts, 14 pages (welcome, dashboard, auth, settings, teams)
- No git repository; no README

## 6. Known Issues / Notes

| Issue | Owner | Resolution |
|---|---|---|
| PHP `redis` extension API mismatch warning (local) | Environment | Not used (database cache/queue/session); fix local extension if desired, do not require redis |
| Fresh `npm run build` needs network to `fonts.bunny.net` | Environment/CI | First attempt timed out, retry succeeded and cached locally; keep network available in CI or switch to local/Fontsource font later if offline builds matter |
| Build warnings (optional `fontaine` missing; `app` chunk >500 kB) | Later phases | Non-blocking; revisit asset splitting/font optimization in Phase 11 |
| `docs/**` excluded from `vp check` lint/format | Tooling | Docs are hand-maintained; avoids formatter churn |
| `APP_NAME` is placeholder `"YGO Store"` | Owner | Change to final brand name when chosen |

## 7. Next Action

1. Run the Phase 01 automated test suite.
2. Complete the light/dark contrast and existing auth/settings regression checks.
3. Record results, then present the Phase 01 completion report and wait for approval before Phase 02.

## 8. Change Log

| Date | Change |
|---|---|
| 2026-12-31 | Phase 01 implementation: settings foundation, typed money helpers, shared Inertia store props, error handling, brand tokens, layout shells and reusable store components. Frontend build/type/lint and PHP lint/PHPStan pass; tests and manual acceptance checks remain pending. |
| 2026-12-30 | Project inspected; global docs + all 13 phase doc sets completed; schema additions documented (`imports`, image thumb paths, `payments.refunded_amount_cents`, `orders.restocked_at`, `/card-sets`, contact recipient key); no code modified. |
| 2026-12-30 | Owner approved architecture/DB/roadmap/ADRs and resolved O-01…O-07. |
| 2026-12-30 | Phase 00 baseline remediation: `npm install` + build, `withoutVite()` in `Tests\TestCase`, PHPStan memory limit in composer script, `docs/**` ignored by `vp check`, storage link, `APP_NAME="YGO Store"`; 96 tests + lint/Larastan/TS/vp checks pass. Awaiting approval for Phase 01. |
| 2026-12-30 | Ad-hoc pending-purchase lifecycle (ADR-024): cards/products set to `pending_purchase` and hidden after checkout; admin approve/cancel restores availability; approve/cancel-confirmed adjusts stock via `InventoryService`; 9 lifecycle tests added (105 tests total, all checks passing). |
