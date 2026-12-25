#!/usr/bin/env bash
set -e

# Ensure SQLite file exists if DB_CONNECTION=sqlite
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    mkdir -p database
    touch database/database.sqlite
fi

# Link public storage if missing
php artisan storage:link --force || true

# Run database migrations
php artisan migrate --force

# Seed demo data once if users table is empty (and AUTO_SEED is not false)
if [ "${AUTO_SEED:-true}" = "true" ]; then
    USER_COUNT=$(php docker/sync-demo.php --count 2>/dev/null || echo "0")
    if [ "${USER_COUNT:-0}" = "0" ]; then
        echo "Database kosong — menjalankan DemoSeeder..."
        php artisan db:seed --force
    fi
fi

# Sync demo account passwords so demo credentials always match the login page
php docker/sync-demo.php

# Cache config, routes, and views for better performance
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Ensure Apache (www-data) owns runtime files
chown -R www-data:www-data storage bootstrap/cache database 2>/dev/null || true
chmod -R 775 storage bootstrap/cache 2>/dev/null || true

exec apache2-foreground
