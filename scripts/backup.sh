#!/usr/bin/env bash
# Backup basis data dan foto. Pakai: scripts/backup.sh [folder-tujuan]
set -euo pipefail
cd "$(dirname "$0")/.."
dest="${1:-storage/backup}"
mkdir -p "$dest"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

get() { grep -E "^$1=" .env | head -1 | cut -d= -f2- | tr -d '"'; }
case "$(get DB_CONNECTION)" in
  pgsql) PGPASSWORD="$(get DB_PASSWORD)" pg_dump -Fc -h "$(get DB_HOST)" -U "$(get DB_USERNAME)" "$(get DB_DATABASE)" > "$tmp/basisdata.dump" ;;
  sqlite) php -r '$s=new SQLite3("database/database.sqlite",SQLITE3_OPEN_READONLY);$d=new SQLite3($argv[1]);$s->backup($d);' "$tmp/basisdata.sqlite" ;;
  *) echo "DB_CONNECTION tidak dikenal" >&2; exit 1 ;;
esac
cp -r storage/app "$tmp/foto"
out="$dest/lostfound-$(date +%Y%m%d-%H%M%S).tar.gz"
tar -czf "$out" -C "$tmp" .
chmod 600 "$out"
find "$dest" -name 'lostfound-*.tar.gz' -mtime +14 -delete
echo "$out"
