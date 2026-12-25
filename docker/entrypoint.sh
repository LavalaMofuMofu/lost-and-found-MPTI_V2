#!/usr/bin/env bash
set -e

# Configure Apache to listen on Render's PORT (defaults to 8080)
PORT="${PORT:-8080}"
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

# Ensure SQLite file exists if DB_CONNECTION=sqlite
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    mkdir -p database
    touch database/database.sqlite
    chown -R www-data:www-data database
fi

# Link public storage
php artisan storage:link --force || true

# Run database migrations
php artisan migrate --force

# Seed demo data once if users table is empty (and AUTO_SEED is not false)
if [ "${AUTO_SEED:-true}" = "true" ]; then
    USER_COUNT=$(php artisan tinker --execute="echo \App\Models\User::count();" 2>/dev/null | tr -dc '0-9' || echo "0")
    if [ "${USER_COUNT:-0}" = "0" ]; then
        echo "Database kosong — menjalankan DemoSeeder..."
        php artisan db:seed --force
    fi
fi

# Cache config, routes, and views for better performance
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Ensure permissions remain writable by Apache
chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
