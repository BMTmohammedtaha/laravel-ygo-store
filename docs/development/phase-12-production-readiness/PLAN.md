# Phase 12 — Production Readiness

## Objective

Make the store deployable and operable by following documentation alone: production environment
template and config notes, reproducible build/optimize steps, MySQL fresh-install and migration
plan, queue worker/scheduler, storage/mail/HTTPS/SSR decisions, health/logging/monitoring,
backup/restore with a verified restore, admin bootstrap and reference-data seeding
procedures, deployment runbook with rollback, and a final requirement-to-implementation/tests
acceptance checklist signed off by the owner.

## Scope

### In scope

- **Production environment & commands**:
  - Update `.env.example` with documented production-oriented defaults/comments (grouped):
    `APP_NAME`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, `APP_KEY`,
    `APP_LOCALE=en`, timezone UTC; `DB_CONNECTION=mysql` host/port/database/username/password;
    `SESSION_DRIVER=database`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`,
    `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`; `CACHE_STORE=database` (note redis
    alternative); `QUEUE_CONNECTION=database`; `FILESYSTEM_DISK=local` + public disk storage
    link note; `MAIL_MAILER=smtp` + host/port/username/password/encryption/from address/name;
    `LOG_CHANNEL=stack`, `LOG_LEVEL=warning`; `BROADCAST_CONNECTION=log`; `TRUSTED_PROXIES`
    guidance; Vite `VITE_APP_NAME`. Keep local-dev values easy to switch; document every variable
    in TECHNICAL_NOTES table (required/optional/default). Add automated test asserting required
    production keys exist in `.env.example` (documentation drift guard).
  - Production bootstrap commands documented + verified in fresh install: `composer install
    --no-dev --optimize-autoloader`, frontend install/build (`npm ci` or lockfile manager command
    + `npm run build` — includes Wayfinder generation), `php artisan migrate --force`,
    `php artisan db:seed --force`, `php artisan storage:link`, `php artisan optimize`
    (`config:cache`, `route:cache`, `view:cache`, `event:cache`; verify no app closure routes
    break `route:cache` — convert starter closures to controllers if any), `php artisan
    queue:restart`, `php artisan optimize:clear` for rollback/troubleshooting. Cache invalidation
    rule: any env change requires re-running `config:cache`/`optimize`.
  - Verify `config:cache`, `route:cache`, `view:cache`, `event:cache` all succeed in a clean
    production-like environment check (documented commands/output).
- **MySQL deployment & fresh-install verification**:
  - Document MySQL 8+ provisioning: database `ygo_store` `utf8mb4`/`utf8mb4_unicode_ci`,
    dedicated least-privilege user (`SELECT/INSERT/UPDATE/DELETE/CREATE/ALTER/INDEX/DROP/
    REFERENCES` for migrations; fewer at runtime optional note), timezone UTC, `max_allowed_packet`
    not a concern, connection charset/collation, SQL mode defaults.
  - Fresh-install procedure: from empty DB follow docs only → env → composer/build → migrate →
    seed → admin bootstrap → storage link → optimize → queue/scheduler → smoke verification
    (home/catalog/product/search/static/contact/cart/checkout test order/admin login/order
    management/`/up`). Execute locally on MySQL when available (Phase 00 confirmed MySQL/PHP
    extension present); if unavailable execute on SQLite production-like config and document
    explicit MySQL status/procedure; record commands/output summary as evidence.
  - Migration/upgrade plan: pre-deploy backup, `php artisan migrate --force`, zero-downtime
    notes (single-server maintenance window acceptable v1), migration rollback strategy +
    destructive-migration warnings (backup first; `migrate:rollback --step=N` where reversible),
    post-migration verification (`migrate:status`).
- **Queue worker, scheduler, storage, mail, SSR, HTTPS**:
  - Supervisor config sample for `php artisan queue:work database --sleep=3 --tries=3
    --max-time=3600 --backoff=10` (deliver `deploy/supervisor/ygo-worker.conf.example`), restart
    on deploy (`php artisan queue:restart`), failed job handling (`queue:failed`, `queue:retry`,
    monitoring), notification/queue dependencies list (order/contact/low-stock/account emails +
    any queued listeners).
  - Scheduler cron example (`* * * * * cd /path && php artisan schedule:run >> /dev/null 2>&1`,
    deliver `deploy/cron/ygo-scheduler.example`), scheduled tasks list (`orders:expire-unpaid`
    every 15 min, `carts:prune` daily) and manual verification (`php artisan schedule:list`).
  - Storage: `php artisan storage:link`, permissions for `storage/`, `bootstrap/cache/`, web user
    ownership, PHP upload limits (`upload_max_filesize`, `post_max_size`, `max_file_uploads`) and
    proxy client body size notes; public uploads backup inclusion; no direct PHP execution in
    storage notes.
  - Mail/SMTP: env setup, from address/name, provider notes (SPF/DKIM/DMARC, port 587/465),
    verification steps (send test mail / trigger password reset/contact/order confirmation and
    inspect queue + logs), queue worker required; failure handling (message persistence for
    contact; failed jobs visible/retryable).
  - SSR decision (ADR-016 / O-06): document v1 launches with SSR **disabled**
    (`config/inertia.php` ssr enabled false, `npm run build` only, no Node runtime needed);
    include exact enablement procedure if owner opts in later (`npm run build:ssr`, set SSR env
    `INERTIA_SSR_ENABLED=true`/config, run `php artisan inertia:start-ssr` under supervisor,
    smoke check, rollback disable) and note client-only guards required (`typeof window`).
    Verify current config default disabled and document in runbook.
  - HTTPS/TrustProxies: TLS termination at proxy/LB; `APP_URL=https://...`; configure
    `TRUSTED_PROXIES` / `bootstrap/app.php` `trustProxies(at: ...)` for actual proxy IPs/CIDRs;
    redirect HTTP→HTTPS at proxy; verify secure cookies/HSTS behavior (SecurityHeaders Phase 11)
    when `X-Forwarded-Proto: https` is trusted; mixed-content check (no http asset URLs);
    certificate renewal notes (certbot/managed).
- **Logging, monitoring, health**:
  - Verify `/up` health endpoint returns 200 (Laravel health route); document uptime check target
    and expected response.
  - Logging: `LOG_CHANNEL=stack`/`daily`, `LOG_LEVEL=warning`, log rotation/retention, redaction
    from Phase 11; no debug leakage (`APP_DEBUG=false` check in smoke).
  - Monitoring/alerting recommendations: uptime on `/up`, error tracking (Sentry/Laravel
    Nightwatch optional integration note), queue failed-job count + worker process supervision,
    scheduler execution heartbeat (e.g. alert if `orders:expire-unpaid` output/log missing),
    disk space/backup success alerts, mail bounce monitoring. Document operational checks (daily/
    weekly) and where logs live.
- **Backup & restore**:
  - Strategy: daily MySQL logical backup (`mysqldump --single-transaction --quick --routines
    --triggers --default-character-set=utf8mb4`) compressed + encrypted to offsite storage,
    retention (e.g. 7 daily/4 weekly/3 monthly), uploads (`storage/app/public`) synced/archived,
    `.env`/secrets backed up separately securely; pre-deploy backup step; RPO ≤24h/RTO target
    documented.
  - Restore procedure + **execute restore test**: fresh DB restore from dump + uploads restore +
    config → verify migrations status, sample catalog/orders/images, admin login, `/up`;
    record test date/steps/results in TECHNICAL_NOTES/TESTING. Provide `deploy/backup` example
    commands/script (`deploy/scripts/backup.example.sh` and `restore.example.sh` with env vars
    placeholders, not containing secrets).
- **Admin bootstrap & seeders**:
  - Add artisan commands: `admin:create {email} {--name=} {--password=}` (prompts hidden password
    when not provided, validates email unique/strong password, creates verified active user,
    assigns `admin` role; refuses duplicate email with guidance) and `admin:promote {email}`
    (assigns admin role to existing user, ensures verified/active; reports). Tests for both
    (success, duplicate, invalid email/password, promote existing/customer).
  - Update `DatabaseSeeder` to run production-safe idempotent seeders only (no demo users/
    products): `RolePermissionSeeder`, `StoreSettingSeeder`, `ReferenceDataSeeder`, content
    seeders (pages/sections), `ShippingMethodSeeder`, default categories if provided; verify
    every seeder idempotent (re-run `db:seed --force` safe; test with `RefreshDatabase` calling
    seeder twice); document individual seeder commands, expected reference data counts (roles/
    permissions, conditions, rarities, languages, archetypes, pages, sections, shipping methods),
    and note legal page content is drafted as clearly-marked templates requiring owner/legal
    review (O-07 approved).
  - Admin bootstrap documented in runbook: after migrate + seed run `php artisan admin:create
    ...`; verify login/2FA setup; no default hardcoded credentials shipped.
- **Deployment runbook, rollback, final acceptance**:
  - Runbook document (in TECHNICAL_NOTES or `docs/`? keep phase docs; deliver
    `deploy/README.md`? Avoid new global docs? A deploy README as an operational artifact is
    appropriate: `deploy/RUNBOOK.md` or within phase-12 TECHNICAL_NOTES; choose
    `deploy/README.md` referenced from phase docs; include in deliverables): pre-deploy
    checklist (backup, maintenance window, env review, `composer ci:check` green, release
    artifact), deploy steps with exact commands, post-deploy smoke checklist, rollback
    procedure (code release revert, `optimize:clear`/recache, DB restore from pre-deploy backup
    or reversible migrate rollback, queue restart, maintenance mode), incident contact/
    escalation template, first-run go-live steps (settings, admin user, categories/reference
    data, legal page review, payment instructions, shipping methods, test order).
  - Final acceptance checklist mapping every requirement from PROJECT_OVERVIEW/DECISIONS/phase
    EXIT criteria to implementation locations (routes/controllers/services/pages) and test
    evidence, with status and owner sign-off block; explicit list of deferred/post-launch items
    (real payment gateways, guest checkout, returns workflow, SSR if disabled, etc.) marked out
    of v1 scope per decisions.
  - Run final `composer ci:check` + production build + fresh-install verification; record results.

### Out of scope

- Provisioning actual servers/domains/certificates/mail accounts (documentation + reusable
  example configs only); real payment gateway integration; external monitoring SaaS setup;
  feature development.

## Approach

1. Add `admin:create`/`admin:promote` commands + tests; update `DatabaseSeeder` production-safe
   seeders + idempotency tests; verify `route:cache` compatibility.
2. Update `.env.example` with production documentation + drift test; write config reference.
3. Add deploy artifacts (`deploy/supervisor/...`, `deploy/cron/...`, `deploy/scripts/...`,
   `deploy/README.md` runbook) and SSR/HTTPS notes.
4. Execute fresh production-like install + smoke test + restore test + backup script dry run;
   record evidence.
5. Build final acceptance checklist, run full checks/build, update docs (`TECHNICAL_NOTES.md`,
   `TESTING.md`, `PROGRESS.md`, `DECISIONS.md` if SSR/ops decisions confirmed), completion
   report; owner acceptance/sign-off; wait for approval/launch.

## Deliverables

- Updated `.env.example` + env reference; `admin:create`/`admin:promote` commands + tests; updated
  `DatabaseSeeder` (idempotent production seeders); deploy artifacts (`deploy/README.md` runbook,
  supervisor/cron/backup/restore examples); fresh-install + restore test evidence; SSR/HTTPS/mail/
  storage/logging documentation; final acceptance checklist with sign-off; full checks passing.

## Dependencies

- All phases 00–11 approved; Phase 11 security headers/redaction; Phase 10 QA sign-off; MySQL
  availability for fresh-install verification (SQLite fallback evidence documented).

## Risks

- `route:cache`/`config:cache` failures from closures or env usage outside config — test early;
  fix any closure routes/env() calls in app code (env only in config files).
- Fresh-install steps missing a command or seed dependency — execute literally from docs on
  empty DB to catch omissions; keep commands copy-pasteable with placeholders clearly marked.
- Destructive migration rollback expectations — document backups as primary rollback; never
  promise reversible data after drops.
- Seeder idempotency gaps — tests re-run seeders; avoid duplicate keys/errors; no demo users.
- SSR confusion — clearly document disabled default and exact opt-in path; do not leave
  contradictory `.env.example` `INERTIA_SSR_ENABLED` guidance.
- Backup/restore scripts containing secrets or destructive defaults — use env vars, refuse
  running without confirmation? examples clearly commented, no hardcoded credentials; restore
  test on isolated database only.
- Queue/scheduler missing in deploy → notifications/expiry fail silently; runbook checklist and
  monitoring callouts; document `queue:restart` on every deploy.
- Acceptance checklist drift from actual implementation — derive from PROJECT_OVERVIEW + phase
  docs/tests, link real test names/files; mark genuinely deferred items explicitly.
- O-06 (SSR disabled v1) and O-07 (owner-authorized legal templates) are decided; keep final
  owner/legal review of live policy content as a go-live checklist item.

## Exit Criteria

- `.env.example` fully documented and production-complete; config reference in docs; drift test
  passes.
- `admin:create`/`admin:promote` work and tested; production-safe seeders idempotent, documented
  counts, no demo data; runbook admin bootstrap verified.
- Build/cache commands succeed (`optimize`, route/config/view/event cache); SSR disabled default
  documented with opt-in steps; HTTPS/TrustProxies, storage, mail, queue/supervisor, scheduler
  cron, logging/monitoring, `/up` health all documented with example artifacts.
- Fresh production-like install executed end-to-end using only documentation (MySQL when
  available; otherwise SQLite with explicit MySQL status), smoke checklist passes; evidence
  recorded.
- Backup/restore strategy documented and restore test executed successfully with recorded
  results; example scripts provided.
- Deployment runbook + rollback + final acceptance checklist complete with implementation/test
  mapping; owner sign-off section ready/completed.
- `composer ci:check` + production build (`npm run build`) + full suites pass; docs updated;
  completion report delivered.
