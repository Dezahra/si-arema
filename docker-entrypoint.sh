#!/bin/sh
set -e

cd /var/www/html

# Ensure .env exists so Artisan commands work seamlessly
if [ ! -f .env ]; then
    cp .env.example .env
fi

# Ensure storage directories exist and are writable by PHP-FPM (www-data)
mkdir -p \
    storage/app/backups \
    storage/app/private/archive-files \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs

# Persist APP_KEY across container recreations if not supplied via environment
if [ -z "${APP_KEY}" ]; then
    if [ -f storage/app/.app_key ]; then
        PERSISTED_KEY=$(cat storage/app/.app_key)
        sed -i "s|^APP_KEY=.*|APP_KEY=${PERSISTED_KEY}|" .env
    elif ! grep -qE '^APP_KEY=base64:' .env; then
        php artisan key:generate --force
        grep -E '^APP_KEY=' .env | cut -d '=' -f2- > storage/app/.app_key
    fi
    APP_KEY=$(grep -E '^APP_KEY=' .env | cut -d '=' -f2-)
    export APP_KEY
fi

chown -R nginx:nginx storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

# Wait for MySQL database to accept connections
echo "Menunggu database MySQL siap di ${DB_HOST:-db}:${DB_PORT:-3306}..."
until php -r "
try {
    new PDO(
        'mysql:host=' . getenv('DB_HOST') . ';port=' . (getenv('DB_PORT') ?: '3306') . ';dbname=' . getenv('DB_DATABASE'),
        getenv('DB_USERNAME'),
        getenv('DB_PASSWORD')
    );
    exit(0);
} catch (Throwable \$e) {
    exit(1);
}
" >/dev/null 2>&1; do
    sleep 2
done
echo "Database MySQL siap."

# Create storage symlink, run migrations & seed initial Administrator account
php artisan storage:link --force >/dev/null 2>&1 || true
php artisan migrate --force
php artisan db:seed --force
php artisan filament:assets >/dev/null 2>&1 || true
php artisan optimize:clear >/dev/null 2>&1 || true

exec /usr/bin/supervisord -c /etc/supervisord.conf
