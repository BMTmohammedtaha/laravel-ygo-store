# Phase 12 — Tasks

Status: In progress (admin bootstrap commands, production environment guidance, SSR/proxy settings, and deploy examples implemented; fresh-install and restore evidence remain open).
Legend: `[x]` complete · `[ ]` pending · `[~]` in progress · `[-]` deferred.

## A. Artisan commands & seeders

- [x] `admin:create {email} {--name=} {--password=}` command: prompt hidden password if absent,
      validate email/unique, name, strong password (`Password::default()`), create verified
      active user + assign `admin` role; clear duplicate/invalid messages; activity log
      `admin.created`; tests (interactive prompt + options, duplicate email, weak password,
      invalid email, role assigned, verified, active)
- [x] `admin:promote {email}` command: existing user → assign admin role, ensure verified/active,
      report success/already admin/not found; tests
- [x] `DatabaseSeeder` already calls production-safe idempotent seeders (roles/permissions, settings,
      reference data, content pages/sections, shipping methods, default categories if provided);
      no demo users/products; verify every seeder idempotent via test running twice; document
      seeder list + expected counts
- [x] Verify `php artisan route:cache`, `config:cache`, `view:cache`, `event:cache`, `optimize`
      succeed (convert any app closure routes to controllers if needed); document

## B. Environment & config documentation

- [x] Update `.env.example` production-oriented grouped comments/variables (APP, DB MySQL,
      session/cache/queue database, mail SMTP, logging, trusted proxies, storage, Vite);
      preserve local ease; add drift test asserting required keys exist
- [x] Write env variable reference (required/optional/default/purpose/production value) in
      TECHNICAL_NOTES / deploy README
- [x] Verify SSR default disabled in `config/inertia.php` + document opt-in procedure; document
      HTTPS/TrustProxies configuration; storage link/permissions/upload limits; mail/SMTP +
      SPF/DKIM note; PHP/nginx requirements (`client_max_body_size` etc.)

## C. Deploy artifacts

- [x] `deploy/supervisor/ygo-worker.conf.example` (queue worker with restart/retry settings)
- [x] `deploy/cron/ygo-scheduler.example` (schedule:run cron)
- [x] `deploy/scripts/backup.example.sh` + `restore.example.sh` (mysqldump/upload archive/env
      placeholders, retention notes, obvious confirmation guards, no secrets)
- [x] `deploy/nginx.conf.example` (optional reference: HTTPS redirect, root to `public/`, PHP-FPM,
      client_max_body_size, security headers passthrough notes, static caching) — verify with
      docs/lint (not executed)
- [x] `deploy/README.md` runbook: prerequisites, first install (fresh), upgrade deploy, rollback,
      post-deploy smoke, backup/restore, queue/scheduler operations, admin bootstrap, reference
      seeding, go-live checklist, troubleshooting, monitoring/on-call checklist
- [ ] Health/logging/monitoring notes: `/up` endpoint check, log channels/levels/redaction,
      failed-job monitoring, scheduler heartbeat, backup alerts, uptime checks

## D. Verification runs & evidence

- [ ] Fresh production-like install executed using ONLY runbook: MySQL if available else SQLite
      prod-like (document status); follow every command; seed; admin:create; storage link;
      optimize; queue/scheduler notes; smoke checklist (home/catalog/product/search/card/pages/
      contact/cart/checkout test order/admin order workflow/print/`/up`/headers)
- [ ] Verify `APP_DEBUG=false`, `APP_ENV=production` behavior (no debug leakage, CSP/headers per
      Phase 11 with built assets, secure cookie/HSTS notes with proxy header simulation)
- [ ] Restore test: backup fresh install DB + uploads via scripts/procedure, restore into new DB,
      verify migrate:status, catalog/orders/images/admin login/`/up`; record date/steps/results
- [ ] Record fresh-install + restore evidence summary in TECHNICAL_NOTES/TESTING

## E. Final acceptance & wrap-up

- [ ] Build final acceptance checklist mapping every functional/non-functional requirement
      (PROJECT_OVERVIEW + DECISIONS + phase exit criteria) → implementation location + test
      evidence + status; explicitly list deferred v1-excluded items; owner sign-off block
- [ ] Update `TECHNICAL_NOTES.md`, `TESTING.md`, `DECISIONS.md` (SSR/ops decisions confirmed,
      admin bootstrap, backups retention/RPO/RTO), `PROGRESS.md` (all phases complete, awaiting
      owner acceptance/approval)
- [ ] Final checks: `composer ci:check`, `composer test`, lint, PHPStan, `npm run types:check`,
      `npm run check`, `npm run test:frontend`, `npm run build`; verify production build output
- [ ] Completion report for Phase 12 + project launch summary; owner acceptance/sign-off; wait
      for approval
