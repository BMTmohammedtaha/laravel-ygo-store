# Phase 12 — Testing & Acceptance

## Automated Tests

### Implemented slice verification (2026-12-31)

- `php artisan test tests/Feature/ProductionReadinessTest.php` — passed (7 tests, 35 assertions).
- Tests cover admin create/promote, duplicate/weak-password/missing-user failures, environment
  example drift, idempotent seeding without demo users/products, SSR default, and `/up`.
- `bash -n deploy/scripts/backup.example.sh deploy/scripts/restore.example.sh` — passed.
- `php artisan route:cache`, `config:cache`, `view:cache`, `event:cache`, and `optimize` — passed;
  `optimize:clear` ran afterward to leave the working environment uncached.
- Full backend suite — passed (222 tests, 1,954 assertions); Pint, frontend format/lint,
  TypeScript, frontend tests (4), production build, and deployment script syntax checks pass.
- `composer types:check` remains blocked by 13 pre-existing Larastan errors in product/card and
  shipping/address services; Phase 12 added no new static-analysis errors.
- MySQL fresh install, backup/restore execution, live SMTP, proxy/TLS simulation, and browser CSP
  checks have not been performed. `pdo_mysql` is present and local MariaDB responds, but access
  is denied for the current `bmt` account; no isolated database credentials were available.
- PHP CLI reports a local Redis extension ABI warning; SQLite tests are unaffected.

### Commands & seeding

- `admin:create`: creates verified active user with `admin` role, hashed password, name/email
  normalized; succeeds with `--password` option and with interactive hidden prompt (if testable);
  duplicate email fails with guidance; weak password/mismatched confirmation fails; invalid email
  fails; missing admin role (seeders not run) gives clear error; activity log recorded.
- `admin:promote`: promotes existing customer → admin role, marks verified if null, active true,
  success output; missing user fails; already-admin idempotent (no duplicate role rows);
  activity log recorded.
- `DatabaseSeeder`: runs production-safe seeders only; no users/products/orders created; expected
  reference data counts (roles/permissions, conditions, rarities, languages, archetypes, pages,
  homepage sections, shipping methods, categories); running `db:seed` twice leaves counts
  unchanged and owner-edited pages untouched (if firstOrCreate strategy used).
- `.env.example` drift test: required production keys present, no secrets. Config cache/route
  cache/view cache/event cache/optimize commands run successfully (documented command run in
  fresh-install verification; add test asserting `route:cache` doesn't fail on closure routes if
  feasible via artisan call in isolated env? at minimum verified in fresh install).

### Deployment artifact checks

- Example scripts/config files exist and are syntactically valid where checkable (`bash -n`
  backup/restore scripts; nginx config manually reviewed/documented; supervisor/cron examples
  reviewed); backup/restore scripts refuse missing required env/confirmation guards (dry run).
- `/up` health route returns 200 without auth.
- SSR disabled default config assertion test (`config('inertia.ssr.enabled')` false) and
  `npm run build` works without SSR; if opt-in documented commands verified compile (`npm run
  build:ssr` optional check, documented result).

## Fresh Production-Like Install Verification (executed)

- Follow `deploy/README.md` literally on a clean database/environment (MySQL 8+ when available;
  otherwise SQLite production-config run with explicit MySQL environment note):
  - copy `.env.example` → configure production-style values → `composer install
    --no-dev --optimize-autoloader` (or existing vendor with note) → `npm ci`/install → `npm run
    build` → `php artisan migrate --force` → `php artisan db:seed --force` → `php artisan
    storage:link` → `php artisan admin:create ...` → `php artisan optimize` → queue worker +
    scheduler instructions verified (`schedule:list`).
  - Smoke checklist (recorded pass/fail): `/up` 200; home renders sections from real seeded
    reference data/empty states; catalog filters/sorts; product detail; card detail; search +
    suggestions; static pages; contact form stores message + queued notification processed by
    worker; register/login/email verification; cart add; checkout manual/COD order with stock
    decrement; admin login; admin order detail/payment/shipment/print invoice+packing slip;
    account order detail; `APP_DEBUG=false` error page (no traces); security headers/CSP present
    with built assets (no console CSP violations recorded); queue worker processed notifications;
    scheduler lists expiry/prune commands.
  - Evidence summary (date/environment/commands/results/issues) recorded in TESTING.md and
    TECHNICAL_NOTES; any gaps fixed and re-run.

## Restore Verification (executed)

- Run backup script/procedure against the fresh install (DB + uploads), restore into a new
  isolated database/app directory using restore procedure, verify: `migrate:status` all ran,
  counts of products/orders/users match source, uploaded product image renders via storage link,
  admin login works, order print view works, `/up` 200. Record date, steps, results, and any
  caveats (e.g. APP_KEY requirement, symlink recreation).

## Manual Production Checks

- HTTPS/proxy simulation or real server: `X-Forwarded-Proto: https` with trusted proxy config →
  secure cookies (`Secure`, `HttpOnly`, `SameSite=Lax`), HSTS present, no mixed content; without
  proxy trust, spoofed header ignored.
- `APP_ENV=production`, `APP_DEBUG=false`: 404/500 views branded, no stack traces/secrets in
  responses or logs; `/up` 200.
- Mail: SMTP provider test (or log driver in local verification): password reset/contact/order
  confirmation/low-stock notifications delivered/queued and processed; failed job visible via
  `queue:failed`.
- Scheduler cron entry manually invoked (`schedule:run`) processes due tasks without errors.
- Monitoring checklist reviewed: uptime target, failed-job check, backup success check, log
  location/rotation confirmed.
- Owner go-live checklist: store settings (name/email/currency/tax/shipping/payment instructions)
  configured; legal/static pages reviewed per O-07; reference data verified; test order placed
  end-to-end and refunded/cancelled as appropriate; staff users/roles created; 2FA enabled on
  admin account.

## Final Acceptance Checklist

- Complete requirement → implementation → test evidence table (PROJECT_OVERVIEW features +
  non-functional requirements + DECISIONS ADRs + phase exit criteria) with status Verified /
  Deferred (with reason & scope note) / Owner sign-off item.
- Deferred/out-of-v1-scope list explicitly documented (real payment gateways beyond manual/COD,
  guest checkout, returns/RMA, multi-currency, SSR disabled unless opted in, etc.).
- Owner sign-off block completed/ready (name/date/decision/notes) — recorded after user review.

## Acceptance Criteria

1. Fresh production-like install succeeds end-to-end using only `deploy/README.md`
   documentation (commands, outputs, smoke checklist recorded; MySQL verified when available or
   explicit fallback note).
2. `composer ci:check`, backend tests, lint, PHPStan, TS check, frontend lint/tests, and
   production `npm run build` pass; `optimize` caches (config/route/view/event) succeed.
3. `admin:create`/`admin:promote` work and tested; production-safe seeders idempotent with no
   demo data; admin bootstrap and reference seeding documented and verified.
4. `.env.example`/env reference complete; SSR default disabled documented with opt-in steps;
   HTTPS/TrustProxies, storage, mail, queue/supervisor, scheduler/cron, logging/monitoring/health
   documented with example artifacts.
5. Backup/restore strategy documented and restore test executed with recorded evidence.
6. Deployment runbook + rollback + final acceptance checklist complete; owner sign-off section
   ready/completed; docs updated; completion report delivered.
