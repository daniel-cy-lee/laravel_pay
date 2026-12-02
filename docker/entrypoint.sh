#!/bin/sh
# Production entrypoint: prepare the SQLite database and Laravel caches, then start Apache.
set -e

as_www() { runuser -u www-data -- "$@"; }

if [ -z "$APP_KEY" ]; then
    echo "APP_KEY is not set. Generate one with: docker run --rm <image> php artisan key:generate --show" >&2
    exit 1
fi

if [ "$DB_CONNECTION" = "sqlite" ] && [ ! -f "$DB_DATABASE" ]; then
    mkdir -p "$(dirname "$DB_DATABASE")"
    touch "$DB_DATABASE"
fi
chown -R www-data:www-data /data storage bootstrap/cache

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    as_www php artisan migrate --force
fi

as_www php artisan config:cache
as_www php artisan route:cache
as_www php artisan view:cache

exec "$@"
