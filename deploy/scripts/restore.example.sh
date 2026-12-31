#!/usr/bin/env bash
set -euo pipefail

: "${DB_HOST:?Set DB_HOST}"
: "${DB_PORT:=3306}"
: "${DB_DATABASE:?Set target DB_DATABASE}"
: "${DB_USERNAME:?Set DB_USERNAME}"
: "${DB_PASSWORD:?Set DB_PASSWORD}"
: "${DB_DUMP:?Set DB_DUMP to a trusted .sql.gz backup}"
: "${UPLOADS_ARCHIVE:?Set UPLOADS_ARCHIVE to the matching uploads archive}"
: "${APP_DIR:?Set APP_DIR to the application shared directory}"

if [[ "${CONFIRM_RESTORE:-}" != "yes" ]]; then
  echo 'Refusing restore. Set CONFIRM_RESTORE=yes after verifying the isolated target database.' >&2
  exit 2
fi
if [[ ! -f "$DB_DUMP" || ! -f "$UPLOADS_ARCHIVE" ]]; then
  echo 'Backup files were not found.' >&2
  exit 2
fi

printf 'Restore into database %s on %s? Type the database name: ' "$DB_DATABASE" "$DB_HOST"
read -r confirmation
if [[ "$confirmation" != "$DB_DATABASE" ]]; then
  echo 'Database confirmation did not match.' >&2
  exit 2
fi

gzip -dc "$DB_DUMP" | MYSQL_PWD="$DB_PASSWORD" mysql --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USERNAME" "$DB_DATABASE"
tar -xzf "$UPLOADS_ARCHIVE" -C "$APP_DIR/storage/app"
echo 'Restore completed. Run php artisan optimize:clear, migrate:status, and the runbook smoke checks.'
