#!/usr/bin/env bash
# Backup basis data dan foto. Pakai: scripts/backup.sh [folder-tujuan]
set -euo pipefail
cd "$(dirname "$0")/.."
source scripts/_basisdata.sh
dest="${1:-storage/backup}"
mkdir -p "$dest"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

case "$DB" in
  pgsql) PGPASSWORD="$DB_PASS" pg_dump -Fc -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USER" "$DB_NAME" > "$tmp/basisdata.dump" ;;
  mysql|mariadb) MYSQL_PWD="$DB_PASS" mysqldump --single-transaction --no-tablespaces -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" "$DB_NAME" > "$tmp/basisdata.sql" ;;
  sqlite) php -r '$s=new SQLite3($argv[1],SQLITE3_OPEN_READONLY);$d=new SQLite3($argv[2]);$s->backup($d);' "$DB_NAME" "$tmp/basisdata.sqlite" ;;
  *) echo "DB_CONNECTION tidak dikenal: $DB" >&2; exit 1 ;;
esac
cp -r storage/app "$tmp/foto"
out="$dest/lostfound-$(date +%Y%m%d-%H%M%S).tar.gz"
tar -czf "$out" -C "$tmp" .
chmod 600 "$out"
find "$dest" -name 'lostfound-*.tar.gz' -mtime +14 -delete
echo "$out"
