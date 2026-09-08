#!/bin/sh
set -e

cd /var/www/html

echo "[start] Copying seed product images to storage..."
mkdir -p storage/app/public/seed
cp -n public/images/seed/* storage/app/public/seed/ 2>/dev/null || true

echo "[start] Ensuring writable directories exist..."
mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data
chown -R www-data:www-data storage
chmod -R 775 storage

echo "[start] Creating storage symlink..."
php artisan storage:link --force 2>/dev/null || true

echo "[start] Running database migrations..."
php artisan migrate --force

# Seeding is a one-time setup step, not a boot step — it ran dozens of
# "does this record already exist?" queries against Postgres on EVERY
# cold start, which was adding real, avoidable latency to every wake-up
# for zero benefit once the data exists. Seed manually once via Render's
# shell (`php artisan db:seed --force`) instead of on every boot.

echo "[start] Clearing stale caches..."
php artisan view:clear 2>/dev/null || true
php artisan route:clear 2>/dev/null || true

# Cookie sessions: no filesystem or DB writes — works perfectly on ephemeral containers.
# File sessions fail when runtime-created dirs are owned by root, not www-data.
export SESSION_DRIVER=cookie
export SESSION_ENCRYPT=false
# All log output to stderr so it appears in Render's log viewer
export LOG_CHANNEL=stderr

echo "[start] Caching config and routes..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "[start] Starting PHP-FPM and Nginx..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
