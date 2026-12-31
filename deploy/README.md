# Production deployment runbook

This runbook targets a single Linux host with PHP-FPM, Nginx, MySQL 8+, and a release layout
under `/var/www/ygo-store`. Replace example paths and hostnames before use. Keep `.env`, database
credentials, TLS keys, and backup encryption keys in a secret manager; never place them in a
release directory or source control.

## First install

1. Provision MySQL with `utf8mb4` / `utf8mb4_unicode_ci` and UTC time. As a privileged database
   operator, create the database and a dedicated account with a secret password, then grant that
   account access only to this database. Keep DDL grants available for deployment migrations;
   runtime can use a reduced DML grant set.
2. Create a release and shared `storage` directory. Ensure the PHP-FPM user can write
   `storage/` and `bootstrap/cache/`. Configure production values from `.env.example`: HTTPS
   `APP_URL`, `APP_ENV=production`, `APP_DEBUG=false`, generated `APP_KEY`, MySQL, encrypted secure
   sessions, database cache/queue, SMTP, and actual `TRUSTED_PROXIES` IPs/CIDRs. Set
   `INERTIA_SSR_ENABLED=false` for v1.
3. Build the release:

    ```sh
    composer install --no-dev --optimize-autoloader
    npm ci
    npm run build
    php artisan migrate --force
    php artisan db:seed --force
    php artisan storage:link
    php artisan admin:create admin@example.com --name="Store Admin"
    php artisan optimize
    php artisan schedule:list
    ```

    `admin:create` prompts for a password if `--password` is omitted. Do not put production
    passwords on shell command lines. Seeders are idempotent and do not create demo users/products.

4. Point Nginx root at `public/`, install TLS certificates, redirect HTTP to HTTPS, and pass
   forwarded protocol/host/client headers only from trusted proxies. `deploy/nginx.conf.example`
   is a starting point, not a complete TLS policy. Public uploads are under
   `storage/app/public`; the storage link exposes them. Prevent PHP execution in storage.
   Set PHP `upload_max_filesize` and `post_max_size` to at least 12M and configure
   `max_file_uploads` for the product image batch limit. Keep the Nginx body limit aligned.
5. Install `deploy/supervisor/ygo-worker.conf.example` and the cron line in
   `deploy/cron/ygo-scheduler.example`. Reload Supervisor and run `php artisan queue:restart`
   after every deploy. Queue workers process notifications; failed jobs are inspectable with
   `php artisan queue:failed` and retryable with `php artisan queue:retry <id>`.
6. Smoke check `/up`, home, catalog, product/card pages, search, policy pages, login, cart,
   checkout, admin login, and admin order management. Verify secure cookies and production
   security headers over HTTPS. Send a real SMTP test and confirm a queued notification is
   processed.

For SMTP, use authenticated TLS on the provider's submission port, verify the sender domain, and
configure SPF, DKIM, and DMARC with that provider. Inspect bounces in the provider dashboard.

## Upgrade and rollback

Before deployment, take and verify a database and upload backup. Build a new release, switch
traffic during a maintenance window, run `php artisan migrate --force`, then
`php artisan optimize`, `php artisan queue:restart`, and the smoke checks. Follow the expand/contract
approach for schema changes that must coexist with old code.

For rollback, switch to the prior code release and run `php artisan optimize:clear` followed by
`php artisan optimize`; restart queue workers. Prefer a forward migration fix. Roll back a
migration only after reviewing its `down()` behavior and the pre-deploy backup. Restore data only
into a deliberately selected database using the guarded restore example.

## Backup and restore

Run `deploy/scripts/backup.example.sh` daily with its required environment variables. It creates a
compressed logical database dump and public upload archive with restrictive file permissions. The
example prunes local backups after seven days; production policy should retain 7 daily, 4 weekly,
and 3 monthly encrypted offsite copies. Keep `.env`/`APP_KEY` recovery material separately in a
secret manager. Target RPO is 24 hours and RTO is 2–4 hours; alert on backup failure and disk use.

To test restore, provision an isolated empty database and set `CONFIRM_RESTORE=yes`, `DB_DUMP`,
`UPLOADS_ARCHIVE`, and the matching target connection variables for
`deploy/scripts/restore.example.sh`. Type the target database name at the prompt. Then run
`php artisan optimize:clear`, `php artisan migrate:status`, compare product/order/user counts,
check sample images and admin login, and request `/up`. Never test against the live database.

## Operations

- Schedule: the cron invokes `schedule:run` every minute; `orders:expire-unpaid` runs every 15
  minutes and `carts:prune` daily. Check `schedule:list` after deployment.
- Health: monitor `/up` each minute. Laravel logs are in `storage/logs`; configure rotation and
  alert on repeated errors. Phase 11 redacts sensitive context fields.
- Queue: monitor Supervisor and failed job count; inspect before retrying or flushing jobs.
- Storage/mail: monitor free disk, backup completion, SMTP bounces, and TLS certificate renewal.
- Environment: after any `.env` change run `php artisan optimize:clear && php artisan optimize`.

## SSR decision

SSR remains disabled for v1, so production needs no Node SSR process. If enabled later, build with
`npm run build:ssr`, set `INERTIA_SSR_ENABLED=true`, supervise `php artisan inertia:start-ssr`,
smoke-check pages, and roll back by disabling the setting and restarting services.

## Go-live checklist

- Configure store name/contact, DZD currency, tax, shipping and payment instructions.
- Create/promote staff accounts and enable admin two-factor authentication.
- Review legal/static page templates and real mail delivery.
- Verify reference data and test an order through admin fulfillment.
- Record incident contacts and escalation path with the hosting operator.
