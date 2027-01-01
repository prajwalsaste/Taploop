#!/bin/sh
set -eu

export PORT="${PORT:-8080}"

if [ -z "${APP_KEY:-}" ]; then
    echo "FATAL: APP_KEY is not set. Generate one locally with 'php artisan key:generate --show' and set it in Railway Variables." >&2
    exit 1
fi

# Ensure writable storage directories exist (especially when a Railway Volume is mounted on /var/www/html/storage/app/public)
mkdir -p \
    /var/www/html/storage/app/public/tenants \
    /var/www/html/storage/app/private \
    /var/www/html/storage/app/backups \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache \
    /tmp/nginx_client_body \
    /var/lib/nginx/tmp/client_body \
    /var/log/nginx \
    /run/nginx

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /tmp/nginx_client_body /var/lib/nginx /var/log/nginx /run/nginx
chmod -R ug+rwX,o+rX /var/www/html/storage/app/public
chmod -R 0755 /tmp/nginx_client_body
chmod -R ug+rwX /var/www/html/storage/framework /var/www/html/storage/logs /var/www/html/bootstrap/cache

# Idempotently link public/storage to storage/app/public for persistent uploads
rm -rf /var/www/html/public/storage
php artisan storage:link --no-interaction || true

# Discover packages and wait cleanly for Railway MySQL before running migrations
php artisan package:discover --ansi --no-interaction

ATTEMPT=0
MAX_ATTEMPTS=15
until php -r '
    require "/var/www/html/vendor/autoload.php";
    $app = require "/var/www/html/bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    Illuminate\Support\Facades\DB::connection()->getPdo();
' >/dev/null 2>&1; do
    ATTEMPT=$((ATTEMPT + 1))
    if [ "$ATTEMPT" -ge "$MAX_ATTEMPTS" ]; then
        echo "WARNING: Database connection not ready after ${MAX_ATTEMPTS} attempts; continuing startup so /health reports status cleanly." >&2
        break
    fi
    echo "Waiting for MySQL (${ATTEMPT}/${MAX_ATTEMPTS})..."
    sleep 2
done

php artisan optimize:clear --no-interaction || true
php artisan migrate --force --no-interaction
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

envsubst '${PORT}' < /etc/nginx/templates/default.conf.template > /etc/nginx/http.d/default.conf
nginx -t

php-fpm -D
exec nginx -g "daemon off;"
