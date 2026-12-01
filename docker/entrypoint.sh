#!/bin/sh
# Start-up for the Jubicare API container: bind Apache to $PORT, cache config, migrate, (optionally)
# seed an empty database with demo data, then hand over to Apache.
set -e
cd /var/www/html

PORT="${PORT:-8080}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

if [ -z "$APP_KEY" ]; then
  echo "APP_KEY is not set. Generate one locally with: php artisan key:generate --show" >&2
  exit 1
fi

# Env vars are read once here and frozen into bootstrap/cache (restart the service after changing one).
php artisan config:cache
php artisan route:cache
php artisan event:cache

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
  php artisan migrate --force --no-interaction
fi
if [ "${SEED_DEMO_IF_EMPTY:-false}" = "true" ]; then
  php artisan jubicare:seed-demo-if-empty --no-interaction
fi

chown -R www-data:www-data storage bootstrap/cache
exec "$@"
