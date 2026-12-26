# Dipakai backup.sh dan pulihkan.sh. Variabel server didahulukan, lalu .env.
get() {
  local v="${!1:-}"
  if [ -z "$v" ] && [ -f .env ]; then v="$(grep -E "^$1=" .env | head -1 | cut -d= -f2- | tr -d '"' || true)"; fi
  printf '%s' "$v"
}
DB="$(get DB_CONNECTION)"; DB="${DB:-sqlite}"
DB_HOST="$(get DB_HOST)"; DB_HOST="${DB_HOST:-127.0.0.1}"
DB_USER="$(get DB_USERNAME)"
DB_PASS="$(get DB_PASSWORD)"
DB_NAME="$(get DB_DATABASE)"
DB_PORT="$(get DB_PORT)"
case "$DB" in
  sqlite) DB_NAME="${DB_NAME:-database/database.sqlite}" ;;
  pgsql) DB_PORT="${DB_PORT:-5432}" ;;
  *) DB_PORT="${DB_PORT:-3306}" ;;
esac
