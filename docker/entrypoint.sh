#!/bin/sh
set -e

# Pastikan folder writable
chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache 2>/dev/null || true
chmod -R 775 /var/www/storage /var/www/bootstrap/cache 2>/dev/null || true

# Jika folder vendor tertimpa oleh bind-mount host yang kosong, jalankan composer install
if [ ! -f /var/www/vendor/autoload.php ]; then
    echo "Vendor autoload tidak ditemukan, menjalankan composer install..."
    composer install --no-dev --optimize-autoloader --no-interaction || true
fi

# Generate storage symlink if missing
if [ ! -L /var/www/public/storage ]; then
    php /var/www/artisan storage:link 2>/dev/null || true
fi

exec "$@"
