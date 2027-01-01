#!/bin/bash
set -e
cd /var/www/html
mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R ug+rwx storage bootstrap/cache 2>/dev/null || true

if [ "${APP_ENV}" = "staging" ] || [ "${APP_ENV}" = "production" ]; then
    if [ -z "${APP_KEY}" ]; then
        echo "APP_KEY is empty. Generate one and put it in .env before starting." >&2
        exit 1
    fi

    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

exec apache2-foreground
