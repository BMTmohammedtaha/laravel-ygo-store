#!/usr/bin/env bash
set -euo pipefail

: "${DB_HOST:?Set DB_HOST}"
: "${DB_PORT:=3306}"
: "${DB_DATABASE:?Set DB_DATABASE}"
: "${DB_USERNAME:?Set DB_USERNAME}"
: "${DB_PASSWORD:?Set DB_PASSWORD}"
: "${APP_DIR:?Set APP_DIR to the application shared directory}"
: "${BACKUP_DIR:?Set BACKUP_DIR to protected backup storage}"
: "${RETENTION_DAYS:=7}"

umask 077
mkdir -p "$BACKUP_DIR"
stamp=$(date -u +%Y%m%dT%H%M%SZ)
dump="$BACKUP_DIR/${DB_DATABASE}-${stamp}.sql.gz"
uploads="$BACKUP_DIR/${DB_DATABASE}-uploads-${stamp}.tar.gz"

MYSQL_PWD="$DB_PASSWORD" mysqldump --host="$DB_HOST" --port="$DB_PORT" \
  --user="$DB_USERNAME" --single-transaction --quick --routines --triggers \
  --default-character-set=utf8mb4 "$DB_DATABASE" | gzip -c > "$dump"
tar -czf "$uploads" -C "$APP_DIR/storage/app" public
find "$BACKUP_DIR" -type f \
  \( -name "${DB_DATABASE}-*.sql.gz" -o -name "${DB_DATABASE}-uploads-*.tar.gz" \) \
  -mtime "+$RETENTION_DAYS" -delete
printf 'Created database and uploads backups: %s %s\n' "$dump" "$uploads"
printf 'Encrypt and copy these files offsite before treating the backup as complete.\n'
