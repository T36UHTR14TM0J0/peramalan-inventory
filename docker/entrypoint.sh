#!/bin/sh
set -e

# Pastikan permission folder storage dan cache
chown -R www-data:www-data /app/storage /app/bootstrap/cache 2>/dev/null || true
chmod -R 775 /app/storage /app/bootstrap/cache 2>/dev/null || true

# Generate APP_KEY otomatis jika belum ada di .env
if [ -f /app/.env ]; then
    if ! grep -q "^APP_KEY=" /app/.env 2>/dev/null; then
        echo "Menambahkan baris APP_KEY ke .env..."
        echo "APP_KEY=" >> /app/.env
    fi
    if grep -q "^APP_KEY=$" /app/.env 2>/dev/null || grep -q "^APP_KEY=\s*$" /app/.env 2>/dev/null; then
        echo "Generating APP_KEY..."
        php artisan key:generate --force || true
    fi
fi

# Generate storage symlink
if [ ! -L /app/public/storage ] || [ ! -e /app/public/storage ]; then
    rm -rf /app/public/storage 2>/dev/null || true
    php artisan storage:link || true
fi

# Auto-run migrasi dan seeder otomatis jika diset true
if [ "$AUTORUN_MIGRATIONS" = "true" ]; then
    echo "Menunggu koneksi database MySQL siap..."
    until php -r '
        $h = getenv("DB_HOST") ?: "db";
        $p = getenv("DB_PORT") ?: 3306;
        $u = getenv("DB_USERNAME") ?: "wijaya_user";
        $pw = getenv("DB_PASSWORD") ?: "wijaya_secret";
        $db = getenv("DB_DATABASE") ?: "wijaya_inventory";
        try {
            new PDO("mysql:host=$h;port=$p;dbname=$db", $u, $pw, [PDO::ATTR_TIMEOUT => 2]);
            exit(0);
        } catch (Exception $e) {
            exit(1);
        }
    '; do
        echo "Database belum siap - menunggu 2 detik..."
        sleep 2
    done
    echo "Database terhubung! Menjalankan migrasi dan seeder otomatis..."
    php artisan migrate --seed --force || true
fi

# Optimasi cache untuk environment produksi
if [ "$APP_ENV" = "production" ]; then
    php artisan config:cache || true
    php artisan route:cache || true
    php artisan view:cache || true
fi

exec "$@"
