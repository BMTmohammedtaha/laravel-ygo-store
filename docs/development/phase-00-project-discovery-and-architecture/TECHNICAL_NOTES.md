# Phase 00 — Technical Notes

## Verified Starter Inventory

| Item | Detail |
|---|---|
| Laravel | 13.50.0 (`laravel/framework ^13.50`), PHP `^8.3` (runtime PHP 8.5.14, Composer 2.10.2) |
| Frontend | `@inertiajs/react ^3.0`, `react ^19.2`, `typescript ^5.7`, `tailwindcss ^4`, shadcn new-york, Radix primitives, lucide-react, sonner, tw-animate-css |
| Build | `vite-plus 1.12` (`vp` CLI; `vite` aliased to `@voidzero-dev/vite-plus-core`), `@inertiajs/vite`, `@laravel/vite-plugin-wayfinder ^0.1.3`, `@tailwindcss/vite`, `laravel-vite-plugin ^3`, react compiler enabled |
| Backend packages | `inertiajs/inertia-laravel ^3.8`, `laravel/fortify ^1.45`, `laravel/wayfinder ^0.1.23`, `laravel/chisel ^0.1.1`, `laravel/tinker ^3.2`; dev: PHPUnit 12.5, Larastan 3.16 (level 7), Pint, Collision, Pail |
| Not installed | Sanctum, Spatie permission/activitylog, Media Library, Intervention Image, Pest, frontend test runner/testing-library |
| PHP extensions available | gd, intl, exif, fileinfo, mbstring, pdo_mysql, pdo_sqlite, sqlite3, zip, curl. `redis` loaded but has module API mismatch warning (unused) |
| Auth features enabled | registration, reset passwords, email verification, 2FA (confirm + confirmPassword), passkeys (confirmPassword), password confirmation; rate limiters login/two-factor/passkeys |
| Teams | Personal team created on registration; login/register redirect to `/{current_team}/dashboard`; `EnsureTeamMembership`; team settings/invitations; `TeamRole` owner/admin/member |
| DB | `.env`: SQLite (`database/database.sqlite`, 147 KB), `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database`, `MAIL_MAILER=log`; 7 migrations ran; 0 users/teams |
| Routes | 59 routes (Fortify + web + settings + teams + passkeys well-known) |
| Frontend | 45 `components/ui`, 4 layouts (app-sidebar default, app-header variant, auth, settings), pages: welcome, dashboard (placeholder pattern), auth/*, settings/*, teams/*; Wayfinder output not generated yet |
| Tests | 96 methods: Auth (Authentication, EmailVerification, PasswordConfirmation, PasswordReset, Registration, TwoFactorChallenge, VerificationNotification), Dashboard, Example, Settings (Profile, Security), Teams (Invitation, Member, Test, PruneExpired), Unit Example; 16 files use `RefreshDatabase` |
| CI | `.github/workflows/tests.yml`: PHP 8.3, Node 22, `composer setup` then `composer ci:check` (includes `npm run check`, `npm run types:check`, `composer test` = lint:check + phpstan + phpunit) |

## Baseline Failure Analysis

`php artisan test` in the delivered workspace fails HTTP tests with
`Illuminate\Foundation\ViteManifestNotFoundException: Vite manifest not found at public/build/manifest.json`
thrown from `resources/views/app.blade.php` (`@vite(...)`). Causes:

1. `node_modules/` is absent (dependencies never installed in this workspace).
2. `public/build/manifest.json` does not exist (assets never built).

No application-logic failure was observed. Remediated 2026-12-30: ran `npm install` +
`npm run build`, and added `$this->withoutVite()` to `Tests\TestCase::setUp()` so the test suite does
not depend on built assets. CI already builds assets via `composer setup` before `composer ci:check`
(no workflow edit required); build verification remains a separate step.

## Environment Observations

- PHP 8.5.14 runtime vs. CI PHP 8.3 — code must stay compatible with 8.3 syntax/stdlib.
- Redis PHP module warning appears on every artisan invocation; harmless because cache/queue/session
  use database drivers. Do not introduce Redis as a hard requirement.
- `.env` uses `APP_NAME=Laravel`, `APP_URL=http://localhost:8000`, SQLite database.
- No `public/storage` symlink (needed for uploaded images starting Phase 04).
- No `.git` directory — no version control history; recommend `git init` and baseline commit before
  Phase 01 so phase diffs are reviewable.
- No `README.md`.
- Chisel feature markers (`/* @chisel-* */`) exist across Fortify/auth files; preserve marker pairs
  when editing.
- Laravel 13 model attribute style is used (`#[Fillable]`, `#[Hidden]`) on `User`/`Team`; new models
  should follow the same convention for consistency (or documented `$fillable` where attributes are
  impractical).

## Baseline Remediation Notes

- `Tests\TestCase::setUp()` should call `parent::setUp()` then `$this->withoutVite()`; keep
  `config/inertia.php` `testing.ensure_pages_exist = true` so Inertia component names are validated.
- `composer setup` runs `composer install`, `.env` copy, key generate, migrate, `npm install`,
  `npm run build` — use it for fresh local setup docs.
- Build uses `vp build`; Wayfinder generates `resources/js/routes`, `resources/js/actions`,
  `resources/js/wayfinder` during build/dev (ignored by lint/format config). Pages import generated
  helpers; after adding routes, run build/dev to regenerate.
- SSR: `config/inertia.php` currently enables SSR (`http://127.0.0.1:13714`); do not run SSR in
  tests/production v1 unless explicitly deployed (ADR-016).

## Baseline Remediation Results (2026-12-30)

| Change | Detail |
|---|---|
| Dependencies | `npm install --no-audit --no-fund` added 236 packages; `package-lock.json` created (not previously present). `node_modules/.npmrc` has `ignore-scripts=true`. |
| Frontend build | `npm run build` succeeds, writes `public/build/manifest.json` + `fonts-manifest.json` + assets. Wayfinder types generated. Warnings only: optional `fontaine` package missing for optimized font fallbacks; main `app` chunk >500 kB. |
| Build network dependency | `laravel-vite-plugin` `fonts` plugin fetches Instrument Sans from `fonts.bunny.net` on first build; one attempt timed out (`ETIMEDOUT`) then a retry succeeded and cached files under `node_modules/.cache/laravel-vite-plugin/fonts`. CI/fresh installs need outbound network to Bunny CDN for the build. Consider local/fontsource font later if offline builds matter (not changed now). |
| Tests | `tests/TestCase.php`: `setUp()` calls `parent::setUp()` then `$this->withoutVite()`. `php artisan test`: 96 passed, 344 assertions. |
| Larastan | Default PHP CLI memory limit 128M crashed parallel worker. Updated `composer.json` `types:check` script to `phpstan analyse --memory-limit=1G`; passes 0 errors. |
| Frontend check | `vp check` failed on 32 docs Markdown files (formatter prints config); added `docs/**` to `lint.ignorePatterns` and `fmt.ignorePatterns` in `vite.config.ts` (docs are hand-maintained). `npm run check` passes 82 formatted/76 linted files; `npm run types:check` passes. |
| Storage | `php artisan storage:link` created `public/storage -> storage/app/public`. |
| App name | `APP_NAME="YGO Store"` in `.env` and `.env.example` (placeholder brand; owner can change final store name). |
| CI | `.github/workflows/tests.yml` already runs `composer setup` (includes `npm install` + `npm run build`) before `composer ci:check`; no edit needed. Spec said “CI installs/builds assets” — satisfied. Note build fetch needs network. |
| Git | Still not initialized; owner decision pending (recommended before Phase 01). |

## Constraints for Later Phases

- Preserve all existing routes, redirects, Fortify features and teams tests. Approved changes:
  O-05 post-login landing redirects (storefront `/`; admins `/admin` from Phase 04) and O-07 legal
  page draft templates.
- Keep migrations portable to SQLite and MySQL.
- No new dependency without recording an ADR; default to existing packages + Laravel features.
