#!/usr/bin/env bash
set -e

php artisan config:clear
php artisan migrate --force

if [ "${SEED_DEMO_DATA}" = "true" ]; then
    php artisan db:seed --force
fi

php artisan storage:link || true
php artisan optimize

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
