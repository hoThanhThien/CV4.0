#!/bin/bash
set -euo pipefail

# Ensure writable runtime directories exist for non-root www-data
mkdir -p \
    /tmp/nginx/client_temp \
    /tmp/nginx/proxy_temp \
    /tmp/nginx/fastcgi_temp \
    /tmp/nginx/uwsgi_temp \
    /tmp/nginx/scgi_temp \
    /var/www/storage/app/public \
    /var/www/storage/app/private \
    /var/www/storage/framework/cache/data \
    /var/www/storage/framework/sessions \
    /var/www/storage/framework/views \
    /var/www/storage/logs \
    /var/www/bootstrap/cache

# Optimize Laravel caches for production performance
php artisan config:clear
php artisan route:cache
php artisan view:cache

# Run idempotent migrations and ensure public storage symlink exists
php artisan migrate --force
php artisan storage:link || true

# Start php-fpm in background (runs as current non-root www-data user)
php-fpm -D

# Start nginx in foreground using non-root configuration on port 8080
exec nginx -c /etc/nginx/nginx-nonroot.conf -g "daemon off;"
