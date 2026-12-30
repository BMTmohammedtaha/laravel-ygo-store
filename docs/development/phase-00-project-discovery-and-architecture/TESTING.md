# Phase 00 — Testing & Acceptance

## Baseline Test Run (Discovery)

| Check | Result |
|---|---|
| `php artisan test` | **Fails** in delivered environment: HTTP tests rendering Inertia throw `ViteManifestNotFoundException` (missing `public/build/manifest.json` because `node_modules`/assets absent). No logic failures identified. |
| `php artisan migrate:status` | 7 migrations ran (SQLite) |
| `php artisan route:list` | 59 routes |
| `npm run types:check` | Not runnable — `node_modules` missing |
| `composer types:check` (Larastan) | Not yet run during discovery; run after baseline remediation |
| `composer lint:check` (Pint) | Not yet run during discovery; run after baseline remediation |

Existing test inventory: 96 methods across Auth (7 files), Settings (2), Teams (4), Dashboard (1),
Example (1), Unit (1).

## Post-Remediation Results (2026-12-30)

| Check | Result |
|---|---|
| `npm install` | Pass — 236 packages; `package-lock.json` created |
| `npm run build` | Pass — `public/build/manifest.json` + assets built (warnings: optional `fontaine`, chunk >500 kB; first attempt hit a transient Bunny Fonts fetch timeout, retry passed) |
| `php artisan storage:link` | Pass — `public/storage -> storage/app/public` |
| `php artisan test` | Pass — 96 tests, 344 assertions (with `withoutVite()`; assets also built) |
| `composer lint:check` (Pint) | Pass |
| `composer types:check` (Larastan level 7) | Pass — 0 errors after raising CLI memory limit to 1G in composer script (128M crashed worker) |
| `npm run types:check` (`tsc --noEmit`) | Pass |
| `npm run check` (`vp check`) | Pass — 82 formatted / 76 linted files after ignoring `docs/**` for formatter/linter |
| `composer ci:check` | Pass |

## Acceptance Criteria for Phase 00 Completion

1. **Owner approval** — architecture, database design, roadmap and ADRs accepted; open questions
   O-01…O-07 answered and recorded in `docs/DECISIONS.md`.
2. **Baseline test suite green** — `php artisan test` reports all 96 existing tests passing
   (0 failures, 0 errors). Verified both after `npm install && npm run build` and with
   `$this->withoutVite()` in `Tests\TestCase` so a fresh checkout passes without a frontend build.
3. **Frontend build passes** — `npm install` succeeds, `npm run build` produces
   `public/build/manifest.json` without errors.
4. **Static checks pass** — `composer lint:check`, `composer types:check` (Larastan level 7) pass.
5. **Frontend checks pass** — `npm run types:check` (`tsc --noEmit`) and `npm run check` (`vp check`)
   pass.
6. **Storage link** — `php artisan storage:link` succeeds (`public/storage` present).
7. **No feature code** — no domain tables/models/routes/components added; diff limited to baseline
   remediation (`tests/TestCase.php`, lockfile/node deps, docs, optional env/git setup).
8. **Documentation updated** — `TASKS.md` checked, `TECHNICAL_NOTES.md` results, `PROGRESS.md`
   status, completion report with remaining issues.

## Manual Verification

- `composer setup` path documented; its constituent steps verified individually (`npm install`,
  `npm run build`, migrations already applied; full `composer setup` not re-run to avoid re-keying).
- `.github/workflows/tests.yml` reviewed: already runs `composer setup` (migrate + `npm install` +
  `npm run build`) before `composer ci:check`; no edit required. Note build downloads fonts from
  `fonts.bunny.net` and therefore needs network access.
- `APP_NAME="YGO Store"` set in `.env` and `.env.example` (placeholder brand; change to final
  store name when chosen); no secrets added.
- Git repository not initialized (owner decision); recommend `git init` + baseline commit before
  Phase 01.
- Full `composer ci:check` run: pass (Pint, Larastan, PHPUnit 96 tests, `vp check`, `tsc`).
