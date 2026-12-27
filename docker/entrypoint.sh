#!/usr/bin/env bash
set -e

# Listen on 7860 and also on platform PORT if Railway/host provides a different PORT (e.g. 8080)
if [ -n "${PORT:-}" ] && [ "${PORT}" != "7860" ]; then
    grep -q "^Listen ${PORT}$" /etc/apache2/ports.conf || echo "Listen ${PORT}" >> /etc/apache2/ports.conf
    sed -i "s/<VirtualHost \*:7860>/<VirtualHost *:7860 *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf
fi

# Ensure SQLite file exists if DB_CONNECTION=sqlite
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    mkdir -p database
    touch database/database.sqlite
fi

# Link public storage
php artisan storage:link --force || true

# Run database migrations
php artisan migrate --force

# Seed demo data once if users table is empty (and AUTO_SEED is not false)
if [ "${AUTO_SEED:-true}" = "true" ]; then
    USER_COUNT=$(php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\User::count();" 2>/dev/null || echo "0")
    if [ "${USER_COUNT:-0}" = "0" ]; then
        echo "Database kosong — menjalankan DatabaseSeeder..."
        php artisan db:seed --force
    fi
fi

# Ensure bundled sample photos exist in public storage (helpful on ephemeral container restarts)
if [ -d "database/seeders/foto" ]; then
    mkdir -p storage/app/public/items
    for src in database/seeders/foto/*.jpg; do
        [ -f "$src" ] || continue
        name="$(basename "$src")"
        target="storage/app/public/items/contoh-${name}"
        [ -f "$target" ] || cp "$src" "$target"
    done
fi

# Cache config, routes, and views for better performance
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Ensure Apache (www-data) owns runtime files
chown -R www-data:www-data storage bootstrap/cache database 2>/dev/null || true
chmod -R 775 storage bootstrap/cache 2>/dev/null || true

exec apache2-foreground
