#!/usr/bin/env bash
set -e

# Render injects a dynamic PORT; configure Apache to listen on it.
if [ -n "$PORT" ]; then
    sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
    sed -i "s/:80/:${PORT}/" /etc/apache2/sites-available/*.conf
fi

php artisan migrate --force
php artisan db:seed --force

php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

apache2-foreground
