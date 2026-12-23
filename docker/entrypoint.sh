#!/bin/sh
# Production entrypoint: prepare the SQLite database and Laravel caches, then start Apache.
set -e

as_www() { runuser -u www-data -- "$@"; }

if [ -z "$APP_KEY" ]; then
    echo "APP_KEY is not set. Generate one with: docker run --rm <image> php artisan key:generate --show" >&2
    exit 1
fi

# ENV_FILE=.env.stage (set on Render) copies that file to .env. Keep secrets out of it:
# real environment variables (Render's) always win over values in .env.
if [ -n "$ENV_FILE" ]; then
    if [ ! -f "$ENV_FILE" ]; then
        echo "ENV_FILE=$ENV_FILE not found in the image" >&2
        exit 1
    fi
    cp "$ENV_FILE" .env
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
