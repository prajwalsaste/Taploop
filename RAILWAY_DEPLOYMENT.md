# Railway Deployment Guide — TapLoop SaaS

TapLoop builds on Railway using the optimized multi-stage [Dockerfile](Dockerfile) configured in [railway.toml](railway.toml) (`PHP 8.4 FPM + Nginx + Node 22 Vite build + OPcache`), resolving the `npm install` memory OOM (`Exit code: 137`) failure cleanly.

## 1. Required Services on Railway
1. **App Service** connected to `https://github.com/prajwalsaste/Taploop.git` (`main` branch).
2. **MySQL 8 Service** inside the same Railway project (`+ New -> Database -> MySQL`).
3. **Persistent Volume** attached to the App Service (prevents merchant logos, cover images, and menu photos from resetting on redeploy):
   - **Mount Path:** `/var/www/html/storage/app/public`
   *(Alternatively, configure S3/Cloudflare R2 credentials and set `TAPLOOP_MEDIA_DISK=s3`.)*

## 2. Environment Variables (App Service -> Variables)
```ini
APP_NAME=TapLoop
APP_ENV=production
APP_DEBUG=false
APP_KEY=<run php artisan key:generate --show locally>
APP_URL=https://<your-railway-domain>
APP_TIMEZONE=Asia/Kolkata

LOG_CHANNEL=stderr
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
TAPLOOP_MEDIA_DISK=public

OTP_PROVIDER=msg91
TAPLOOP_OTP_DEV_EXPOSE=false
MSG91_AUTH_KEY=<your-msg91-auth-key>
MSG91_TEMPLATE_ID=<your-dlt-template-id>
MSG91_SENDER_ID=TAPLOP
```

> **Note:** [config/database.php](config/database.php) also automatically maps Railway's native `MYSQL_URL`, `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, and `MYSQLPASSWORD` environment variables if `DB_*` keys are omitted.

## 3. Automated Container Boot Flow
At container startup, [docker/entrypoint.sh](docker/entrypoint.sh) automatically:
1. Verifies `APP_KEY` is present.
2. Initializes writable `storage/` directories (including persistent volume folders) and runs `php artisan storage:link`.
3. Waits for Railway MySQL readiness and runs `php artisan migrate --force`.
4. Caches production configuration, routes (automatically excluding `/dev/*` preview/mobile-testing routes), and Blade views.
5. Binds Nginx to Railway's injected `$PORT` and passes PHP requests to `php-fpm` (`PHP 8.4`).
6. Serves health checks cleanly at `GET /health` without creating database session rows.
