#!/bin/sh
set -e

cd /var/www/html

echo "[start] Ensuring writable directories exist..."
# storage/app/{public,private} too: on Railway a volume is mounted over
# storage/app and starts out empty.
mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/app/public storage/app/private
chown -R www-data:www-data storage
chmod -R 775 storage

echo "[start] Creating storage symlink..."
php artisan storage:link --force 2>/dev/null || true

echo "[start] Running database migrations..."
php artisan migrate --force

echo "[start] Syncing bundled seed product images to the active public disk..."
php artisan seed:sync-images || true

# Seeding is a one-time setup step, not a boot step — it ran dozens of
# "does this record already exist?" queries against Postgres on EVERY
# cold start, which was adding real, avoidable latency to every wake-up
# for zero benefit once the data exists. Seed manually once from the
# host's shell (`php artisan db:seed --force`) instead of on every boot.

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

# The host tells us which port to serve on (Railway sets $PORT); 10000 is
# the old default from docker/nginx.conf.
sed -i -E "s/listen [0-9]+;/listen ${PORT:-10000};/" /etc/nginx/nginx.conf

echo "[start] Starting PHP-FPM, Nginx and the scheduler..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
