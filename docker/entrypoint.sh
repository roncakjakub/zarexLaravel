#!/bin/sh
set -e

# Export the container .env values so the MySQL readiness probe can use them.
set -a
. ./.env
set +a

# Wait for MySQL to accept connections (bounded, so a broken DB fails fast).
attempt=0
until mysqladmin ping -h"$DB_HOST" -P"$DB_PORT" -u"$DB_USERNAME" -p"$DB_PASSWORD" \
        --protocol=TCP --skip-ssl --silent >/dev/null 2>&1; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 30 ]; then
        echo "MySQL is not reachable at $DB_HOST:$DB_PORT" >&2
        exit 1
    fi
    echo "Waiting for MySQL ($attempt/30)..."
    sleep 2
done

php artisan migrate --force

exec php artisan serve --host=0.0.0.0 --port=8000 --no-reload
