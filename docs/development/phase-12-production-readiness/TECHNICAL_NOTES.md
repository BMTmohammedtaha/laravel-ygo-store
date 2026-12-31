# Phase 12 — Technical Notes

## Implementation status (2026-12-31)

- Added `admin:create` and `admin:promote`; the existing `store:create-admin` command remains
  available. Creation rejects duplicate accounts, prompts for hidden credentials when omitted,
  validates a strong password, and creates a verified active administrator. Promotion is
  idempotent and activates/verifies the existing user.
- `DatabaseSeeder` already runs the production-safe role, settings, reference, location, content,
  and shipping seeders. Tests seed twice and confirm demo users/products are not created.
- `.env.example` retains local SQLite/log-mail settings and documents production MySQL, HTTPS
  sessions, SMTP, proxy trust, and SSR-off settings. `TRUSTED_PROXIES` accepts comma-separated
  trusted addresses/CIDRs through Laravel's proxy middleware.
- Inertia SSR is disabled by default per O-06 and can be opted into with
  `INERTIA_SSR_ENABLED=true` after building the SSR bundle and supervising the SSR process.
- Converted the passkey well-known route closure to a controller. Route/config/view/event cache
  commands and `optimize` succeeded locally.
- Added deployment runbook, Nginx, Supervisor, cron, backup, and guarded restore examples. Shell
  syntax passes; backup/restore and live deployment remain unverified.

## Requirement status map

| Area | Status | Evidence / remaining work |
|---|---|---|
| Admin bootstrap | Implemented | `ProductionReadinessTest`; confirm staff 2FA during go-live |
| Safe seeders | Implemented | Seeder-twice test; reference counts need recording |
| Environment and SSR | Implemented | `.env.example`, drift test, SSR config test |
| Framework caches | Verified | artisan cache commands passed locally |
| Deploy runbook/artifacts | Implemented | `deploy/README.md`; host-specific review needed |
| MySQL fresh install | Open | `pdo_mysql` is installed and local MariaDB responds, but `mysqladmin ping` is denied for the current `bmt` account; no deployment test credentials were available |
| Backup/restore | Open | No isolated MySQL instance; restore not executed |
| SMTP/proxy/CSP/browser | Open | Requires configured provider/proxy and production-like browser run |
| Final owner sign-off | Pending | Go-live configuration and legal page review remain owner tasks |

## Admin bootstrap commands

```php
// app/Console/Commands/CreateAdminCommand.php
protected $signature = 'admin:create {email} {--name=} {--password=}';
```

- Normalize email lowercase/trim; validate email format; if user exists (withTrashed? users not
  soft-deletable) → error "A user with this email already exists. Use admin:promote to grant
  admin access." exit FAILURE.
- Name: option or prompt ("Admin name", default "Store Admin" using `Str::headline(explode('@',
  email)[0])`); validate required max 255.
- Password: option or `$this->secret('Password (min 8, strong)')` with confirmation prompt (if
  secret twice mismatch → error); validate via `Password::default()` using
  `Validator::make`; option `--password` supported for automation but documented as less secure
  (shell history); never echo password.
- Create user: `name`, `email`, `password` (hashed cast), `email_verified_at = now()`,
  `is_active = true`; assign role `admin` (`Role::where('name','admin')->firstOrFail()`; ensure
  seeders ran, else error instructing `php artisan db:seed --class=RolePermissionSeeder`).
- Activity logger `admin.created` (actor = created user or null; properties email/name); output
  success line with email and next steps (login URL `/login`, enable 2FA under `/settings/security`).
- Tests (PHPUnit console): `$this->artisan('admin:create', ['email' => ..., '--name' => ...,
  '--password' => ...])->assertSuccessful()`; assert user row, verified, active, has role admin,
  password hash valid; duplicate fails with message; weak password fails; interactive test with
  `expectsQuestion`/`expectsOutput` (secret question mocking via `expectsQuestion` works for
  hidden? Laravel `expectsQuestion` matches prompt; test options path primarily + one interactive
  path if feasible).

`admin:promote {email}`: find user or FAILURE "User not found."; if already has admin role →
INFO "already an administrator" SUCCESS; else attach role admin, ensure `is_active = true`,
`email_verified_at ??= now()`, save; activity log `admin.promoted`; output success. Tests:
customer promoted (role attached, verified set if null, active true), missing user fails, idempotent.

## DatabaseSeeder (production-safe, idempotent)

- `DatabaseSeeder::run()` calls: `RolePermissionSeeder`, `StoreSettingSeeder`, `ReferenceDataSeeder`,
  `ContentSeeder` (Phase 05 pages + homepage sections), `ShippingMethodSeeder` (Phase 07), and
  default category seeder if present in Phase 03 (`ProductCategorySeeder` — if Phase 03 shipped
  one; otherwise add minimal default categories: Singles, Decks, Product Sets, Sealed Products,
  Lots, Playmats, Sleeves, Accessories with appropriate `product_type` hints; idempotent by slug).
- No users, no products, no orders, no demo/dummy content. `PerformanceSeeder` never called.
- Idempotency: every seeder uses `updateOrCreate`/`firstOrCreate`/`upsert` on natural keys (role
  name, permission name, setting key, condition slug, rarity name/slug, language code, archetype
  name, page slug, section type+title? use stable identity e.g. type+sort_order or slug-like
  key in config; shipping code, shipping code, category slug). Pivot syncs (`syncWithoutDetaching`)
  safe on re-run. ContentSeeder must not overwrite owner-edited page content on re-run? Decide:
  `firstOrCreate` for pages (creates if missing, leaves edits intact) and `firstOrCreate` for
  default sections (by type+title); document. Reference data updates fields via
  `updateOrCreate` except pages.
- Verify with test: `$this->seed()` twice produces same counts, no exceptions; assert no users/
  products created; expected counts documented.

## Environment reference (`.env.example` + docs)

| Variable | Local/dev | Production | Notes |
|---|---|---|---|
| `APP_NAME` | Store name | Store name | Used in titles/mails fallback |
| `APP_ENV` | `local` | `production` | Enables prod-only hardening (CSP/HSTS) |
| `APP_KEY` | generated | generated on server (`php artisan key:generate --show`) | Never commit; changing invalidates encrypted data/cookies |
| `APP_DEBUG` | `true` | `false` | Must be false in production |
| `APP_URL` | `http://localhost` | `https://store.example.com` | Used in links/assets/mails |
| `APP_TIMEZONE`? | `UTC` | `UTC` | Laravel default UTC; keep UTC |
| `DB_CONNECTION` | `sqlite` | `mysql` | MySQL 8+ recommended/required prod |
| `DB_HOST/PORT/DATABASE/USERNAME/PASSWORD` | local | set | utf8mb4 database/user |
| `SESSION_DRIVER` | `database` | `database` (or redis) | Sessions table migration exists |
| `SESSION_LIFETIME` | `120` | `120` | Minutes |
| `SESSION_ENCRYPT` | `false` | `true` | Encrypt session payload |
| `SESSION_SECURE_COOKIE` | `false` (`null`) | `true` | HTTPS only cookies; requires trusted proxy detection |
| `SESSION_HTTP_ONLY` / `SESSION_SAME_SITE` | `true` / `lax` | same | Defaults in config; document explicit |
| `CACHE_STORE` | `database` | `database` (or redis) | Settings/homepage/nav/page cache |
| `QUEUE_CONNECTION` | `database` | `database` | Notifications/jobs; worker required |
| `FILESYSTEM_DISK` | `local` | `local` | Public uploads use `public` disk explicitly + `storage:link` |
| `MAIL_MAILER` etc. | `log` | `smtp` | host/port/username/password/encryption/from address/name |
| `LOG_CHANNEL` / `LOG_LEVEL` | `stack` / `debug` | `stack` (daily) / `warning` | Redaction processor enabled (Phase 11) |
| `TRUSTED_PROXIES` | empty | proxy IPs/CIDRs or `*` only inside trusted network | Used by `trustProxies` config; required for correct HTTPS detection/secure cookies behind LB |
| `VITE_APP_NAME` | `${APP_NAME}` | `${APP_NAME}` | Build-time frontend title fallback |
| `INERTIA_SSR_ENABLED` | `false` | `false` (v1 default) | See SSR section if opted in |

- Confirm exact variable names/defaults against starter `config/*.php` and Laravel 13 conventions
  during implementation; keep `.env.example` executable for local setup (`cp .env.example .env &&
  php artisan key:generate && ...` still works; local overrides documented in comments or
  `.env` needed). If starter `.env.example` has local defaults, production notes clearly list
  required overrides instead of making local setup harder; choose clear structure:
  local-ready defaults + `# Production:` comments per block.
- Test `EnvExampleTest`: required keys exist in `.env.example` (`APP_KEY`, `APP_URL`,
  `DB_CONNECTION`, `SESSION_*`, `CACHE_STORE`, `QUEUE_CONNECTION`, `MAIL_*`, `TRUSTED_PROXIES`
  mention, etc.); no real secrets.

## Build & optimize commands

```
composer install --no-dev --optimize-autoloader
npm ci                      # or npm install if package-lock absent; verify lockfile/manager in repo
npm run build               # vp build (includes Wayfinder generation + assets)
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan admin:create admin@example.com --name="Store Admin"
php artisan optimize        # config:cache + event:cache + route:cache + view:cache
php artisan queue:restart
```
- Note: `npm run build` must run before `view:cache`/request serving so `public/build/manifest.json`
  exists; Wayfinder generated route helpers are part of the frontend build step (committed or
  generated pre-build per starter plugin).
- `optimize:clear` reverts caches. After any `.env` change: `php artisan optimize:clear && php
  artisan optimize`.
- Verify `php artisan route:cache` succeeds (no Closure routes in app routes; if starter has
  closure routes e.g. `/` or settings redirects, they must already be controller actions from
  Phases 05/02; check `routes/*.php` and `bootstrap/app.php`; vendor/Fortify routes are cacheable).
- `php artisan schedule:list` verify tasks: `orders:expire-unpaid` (`*/15 * * * *` /
  everyFifteenMinutes) and `carts:prune` (daily).
- Maintenance mode: `php artisan down --render=errors::503 --retry=60` (custom 503 view exists
  Phase 11) during install/migration window; `php artisan up`.

## MySQL deployment plan

- Provision: `CREATE DATABASE ygo_store CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;` user
  with password + grants on `ygo_store.*` (ALL PRIVILEGES for simplicity on single app DB; or
  migrate-time DDL privileges + runtime DML note). `config/database.php` mysql charset
  utf8mb4/collation utf8mb4_unicode_ci (starter default) — verify.
- `.env`: DB_* + `DB_CONNECTION=mysql`; run `php artisan config:clear` before
  migrate/seed; `php artisan migrate --force --seed`? (seeders idempotent; run separately per
  runbook) → `db:seed --force`.
- Migration rollback: take pre-deploy backup; prefer forward-fix; `php artisan migrate:rollback
  --step=N --force` only for reversible latest migrations and after confirming backups; document
  destructive ones (`drop` migrations lose data).
- Fresh-install verification steps & expected outcomes recorded in TESTING.md with date,
  environment (MySQL version or SQLite note), commands run, smoke checklist results.

## Deploy artifacts

- `deploy/supervisor/ygo-worker.conf.example`:

```
[program:ygo-queue]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/ygo-store/artisan queue:work database --sleep=3 --tries=3 --backoff=10 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/ygo-store/storage/logs/worker.log
stopwaitsecs=3600
```

- `deploy/cron/ygo-scheduler.example`:
  `* * * * * cd /var/www/ygo-store && php artisan schedule:run >> /dev/null 2>&1`
- `deploy/scripts/backup.example.sh`: env placeholders `DB_*`, `APP_DIR`, `BACKUP_DIR`,
  `RETENTION_DAYS`; `mysqldump --single-transaction --quick --routines --triggers
  --default-character-set=utf8mb4 ... | gzip > ...`; archive `storage/app/public` (tar/rsync);
  prune old backups; `set -euo pipefail`; no secrets hardcoded; comments for encryption/offsite
  upload (rclone/aws s3); not executable by default? `chmod +x` okay with safe defaults
  requiring env vars set.
- `deploy/scripts/restore.example.sh`: requires explicit target DB env + confirmation env
  `CONFIRM_RESTORE=yes`; gunzip | mysql target; restore uploads into `storage/app/public`;
  refuses to run without confirmation; comments to restore into fresh DB first.
- `deploy/nginx.conf.example`: server 80 redirect → 443; 443 TLS; root `/var/www/ygo-store/public`;
  `index index.php`; `location / { try_files $uri $uri/ /index.php?$query_string; }`;
  `client_max_body_size 12m`; `location ~ \.php$` fastcgi_pass unix socket; `fastcgi_param
  HTTPS on` or `HTTP_X_FORWARDED_PROTO`; note app's SecurityHeaders adds headers; static asset
  caching note; deny dotfiles.
- `deploy/README.md`: single operational runbook combining env reference link, first install,
  upgrade, rollback, queue/scheduler, backup/restore, admin bootstrap, seed reference data,
  health/monitoring, troubleshooting, go-live checklist (owner review of pages/legal content
  O-07, settings, payment instructions, shipping rates, test order end-to-end, test mail).

## SSR (ADR-016 / O-06)

- v1 default: SSR disabled — verify `config/inertia.php` `ssr.enabled` false (or env
  `INERTIA_SSR_ENABLED=false`); production build `npm run build` only; PHP serves HTML shell;
  no Node process required. Document.
- Opt-in later: `npm run build:ssr` (starter `build:ssr` script exists), install Node runtime on
  server, set env/config `INERTIA_SSR_ENABLED=true` + `INERTIA_SSR_URL=http://127.0.0.1:13714`
  (verify starter config keys in `config/inertia.php`), supervisor program `php artisan
  inertia:start-ssr` (uses Node SSR bundle), smoke test pages + rollback (disable env + restart
  PHP/clear config, remove supervisor program). Check SSR code paths guard browser APIs
  (`typeof window !== 'undefined'`); test `npm run build:ssr` at implementation to confirm it
  compiles even while disabled.

## HTTPS / TrustProxies

- Behind proxy/LB: configure trusted proxies via `bootstrap/app.php` `$middleware->trustProxies(at:
  [...])` reading `explode(',', env('TRUSTED_PROXIES', ''))` (or Laravel 11 `TrustProxies`
  config); document exact syntax for starter version; only trust actual proxy IPs (or `*` if app
  port not directly reachable).
- `APP_URL=https://...`; proxy terminates TLS + redirects 80→443; forwarding `X-Forwarded-Proto:
  https`, `X-Forwarded-For`, `X-Forwarded-Host` required for `$request->isSecure()` → HSTS and
  secure cookie generation. Smoke verify: cookies have `Secure; HttpOnly; SameSite=Lax`, HSTS
  header present in prod HTTPS, no mixed-content URLs (`asset()`/`Storage::url()` use https).
- Certificates: Let's Encrypt/certbot or managed LB; renewal monitoring note.

## Logging, monitoring, health

- `/up` route exists (`bootstrap/app.php` `health: '/up'`); returns 200 HTML; document uptime
  monitor against `https://store.example.com/up`.
- Log channel: stack/single or daily; production `.env` `LOG_LEVEL=warning`; storage/logs
  permissions; Phase 11 redaction tap remains; rotation (daily + retention or logrotate).
- Monitoring checklist table: uptime `/up` (1 min); error tracking (Sentry/Laravel Nightwatch/
  Bugsnag optional); queue: supervisor running + failed_jobs count alert (`php artisan queue:failed`
  schedule check); scheduler: expected side effects (orders expired/carts pruned) + heartbeat log/
  alert; disk usage (uploads, logs, backups); backup job success monitor; SSL expiry monitor; mail
  deliverability (bounce complaints/dashboard). Daily/weekly operator checklist.
- Failed jobs: runbook `queue:failed`, `queue:retry all`, `queue:flush` (only after review).

## Backup & restore

- Strategy: daily off-peak cron; DB dump compressed (+encryption/offsite copy e.g. gpg + rclone/s3);
  uploads archive (`tar czf uploads-$(date).tar.gz -C storage/app public`); retention 7 daily/4
  weekly/3 monthly (document actual chosen policy + RPO 24h / RTO ~2–4h target); `.env`/APP_KEY
  stored in password manager/secret store separate from backups (needed to decrypt/verify);
  pre-deploy ad-hoc backup step in runbook.
- Restore test procedure (execute): fresh DB `ygo_restore_test`; load latest dump; extract
  uploads to temp storage path or fresh app dir; point `.env` DB to restored DB; `php artisan
  migrate:status`, `config:clear`, `storage:link`; verify counts via tinker (`Product::count()`,
  `Order::count()`, `User::count()`), open home/product images/admin login/order print/`/up`;
  record date, backup source, steps, results, issues.
- Sample scripts under `deploy/scripts/`; runbook documents manual equivalent commands.

## Acceptance checklist source mapping

- Build final checklist table columns: # / Requirement (source: PROJECT_OVERVIEW feature or
  non-functional, DECISIONS ADR, phase exit criterion) / Implementation (routes/controllers/
  services/pages) / Test evidence (test class/method or manual audit reference) / Status
  (Verified / Deferred (out of v1 scope) / Owner sign-off item).
- Include deferred items explicitly: real payment gateways (manual/COD only), guest checkout
  (auth required), returns/RMA workflow, multi-currency, email reply sending, SSR disabled default
  unless owner chose otherwise, advanced analytics beyond reports, mobile apps/API. Link ADRs.
- Owner acceptance block: name/date/decision/notes; recorded in PROGRESS + TESTING after approval
  (in this documentation task, acceptance remains pending until user approves).

## Fresh-install evidence template

```
Date:
Environment: MySQL x.y (or SQLite fallback note)
Steps executed (copy-paste from deploy/README.md):
1. ...
Results: [pass/fail per smoke item]
Smoke checklist: /up 200; home sections; catalog filters; product/card details; search +
suggestions; static pages; contact form stored; register/login; cart add; checkout manual order;
admin login; order paid/shipped; print invoice/packing slip; queue worker processed
notifications; scheduler listed.
Issues found/fixed:
```
