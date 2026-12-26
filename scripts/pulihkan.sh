#!/usr/bin/env bash
# Pulihkan basis data dan foto dari arsip backup. Data sekarang DITIMPA.
# Pakai: scripts/pulihkan.sh storage/backup/lostfound-....tar.gz --ya
set -euo pipefail
arsip="$(realpath "${1:?Sebutkan berkas arsipnya}")"
[ "${2:-}" = "--ya" ] || { echo "Data sekarang akan ditimpa. Ulangi dengan --ya di akhir untuk melanjutkan." >&2; exit 1; }
cd "$(dirname "$0")/.."
source scripts/_basisdata.sh
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
tar -xzf "$arsip" -C "$tmp"

case "$DB" in
  pgsql) PGPASSWORD="$DB_PASS" pg_restore --clean --if-exists --no-owner -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USER" -d "$DB_NAME" "$tmp/basisdata.dump" ;;
  mysql|mariadb) MYSQL_PWD="$DB_PASS" mysql -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" "$DB_NAME" < "$tmp/basisdata.sql" ;;
  sqlite) cp "$tmp/basisdata.sqlite" "$DB_NAME" ;;
  *) echo "DB_CONNECTION tidak dikenal: $DB" >&2; exit 1 ;;
esac
cp -r "$tmp/foto/." storage/app/
echo "Selesai dipulihkan dari $(basename "$arsip")"
