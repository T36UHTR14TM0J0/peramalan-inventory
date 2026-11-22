#!/bin/sh
set -e

# Pastikan folder writable
chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache 2>/dev/null || true
chmod -R 775 /var/www/storage /var/www/bootstrap/cache 2>/dev/null || true

# Generate storage symlink if missing
if [ ! -L /var/www/public/storage ]; then
    php /var/www/artisan storage:link || true
fi

exec "$@"
