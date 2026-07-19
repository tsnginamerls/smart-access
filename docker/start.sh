#!/bin/sh
set -e

cd /var/www/html

echo "[start] Creating storage symlink..."
php artisan storage:link --force 2>/dev/null || true

echo "[start] Running database migrations..."
php artisan migrate --force

echo "[start] Seeding database (skipped if data already exists)..."
php artisan db:seed --force 2>/dev/null || true

echo "[start] Caching config, routes, and views..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "[start] Starting PHP-FPM and Nginx..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
