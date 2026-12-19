# TapLoop SaaS — Hosting Requirements, Scale-Up Path & Production Checklist

## 1. Initial Shared-Hosting / Pilot Architecture
TapLoop is intentionally engineered so a pilot deployment runs cleanly without mandatory Redis or permanent supervisor queue daemons:
- **Runtime:** PHP 8.4+ (NTS/FPM), MySQL 8.0+ (InnoDB with composite tenant indexes), Nginx or Apache.
- **Sessions & Cache:** Database-backed (`sessions`, `cache`, `jobs` tables already migrated), with `TenantCacheService` versioning for tenant-scoped query caching.
- **Polling:** Merchant dashboards poll `/app/live-metrics` every 15s and pause automatically whenever `document.hidden` is true.
- **Cron-Compatible Jobs:** Standard Laravel scheduler (`* * * * * php artisan schedule:run`) handles future batch cleanups/retention without requiring a permanent queue worker.

## 2. Scale-Up Path (VPS / Cloud Cluster)
1. **PHP-FPM / Octane:** Move from single-process `php artisan serve` (which serializes local requests) to Nginx + PHP-FPM (`pm.max_children` tuned to RAM) or Laravel Octane (Swoole/FrankenPHP).
2. **Redis:** Switch `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, and `QUEUE_CONNECTION=redis` in `.env` with zero code changes.
3. **Database:** Enable MySQL read replicas for analytics/dashboard queries while keeping transactional stamp/redemption `lockForUpdate()` queries on the primary writer.
4. **Real-Time WebSockets:** Plug Laravel Reverb / Pusher into `StampAwarded` / `HotelRequestCreated` events when moving from shared hosting to VPS.

## 3. Tested Local Hardware & Load Baseline
- **Host:** Windows (`AMD Ryzen 5 5500U with Radeon Graphics`, 6 cores / 12 threads, ~5.86 GB RAM), MySQL `8.0.43`, PHP `8.4.28` + OPcache.
- **Warm In-Process Route Latency & SQL Counts:** `/` `11.7–15.1 ms` (`5 SQL`), `/b/verve-roasters` `14.2 ms` (`5 SQL`), `/login` `10.7 ms` (`2 SQL`), `/wallet/cards/{id}` `53.6 ms` (`11 SQL`), `/app/live-metrics` `9.3 ms` (`5 SQL`), `/app/customers` `28.1 ms` (`12 SQL`), `/app/insights` `25.9 ms` (`15 SQL`), `/admin` `79.0 ms` (`30 SQL`), `/app` (`12 SQL`); peak PHP memory `28 MB`.
- **Single-Worker `php artisan serve` (Local Dev Only):** Caps at ~`3.4–4.0 RPS` due to single-threaded PHP CLI execution without CLI OPcache.
- **10-Worker Apache `mpm_winnt` + `php-cgi.exe` OPcache Benchmark (`scripts/multiworker-load-test.php` against `taploop_test_db`, content-verified HTTP 200 + body checks, `7,200` requests in `82.5s`, `190,757` SQL queries = `2,313.1 QPS`, `500.2 MB` pool RAM):**
  - `/` (Public Landing): `0%` errors across `50`–`500` concurrency (`99.6` → `148.2 RPS`, `Avg 329.8–1789.6 ms`)
  - `/b/verve-roasters` (Live Engagement Tracking `MenuEngagementEvent` enabled): `113.9 RPS` (`0%` err) at `100` conc, `131.1 RPS` (`0%` err) at `250` conc, `108.4 RPS` (`0%` err) at `500` conc (`6%` / 3 transient TCP resets at `50` conc immediately after prior `500`-socket burst)
  - `/t/{token}` (QR Tag Resolution): `0%` errors across `50`–`500` concurrency (`61.5–104.8 RPS`)
  - `/login` (Merchant Login): `0%` errors across `50`–`500` concurrency (`126.4–176.4 RPS`)
  - `/customer/auth` (OTP Auth): `143.2–170.4 RPS` (`0%` err at `100–500` conc; `4%` / 2 transient socket resets at `50` conc right after `500`-burst)
  - `/wallet/cards/1` (Loyalty Card): `0%` errors across `50`–`500` concurrency (`90.1–131.9 RPS`)
  - `/app` (Owner Dashboard): `114.6 RPS` (`0%` err) at `100` conc, `130.8 RPS` (`0%` err) at `250` conc, `111.1 RPS` (`0%` err) at `500` conc
  - `/app/live-metrics` (Polling JSON): `0%` errors across `50`–`500` concurrency (`121.1–161.8 RPS`)
- **Realistic Shared-Hosting vs VPS Capacity Guidance:**
  - **Affordable Shared Hosting (2–4 PHP-FPM workers, 1–2 GB RAM):** Comfortably handles **`~15–40 RPS`** (`50–150` simultaneous active table scans/checkouts across ~`10–35` pilot venues).
  - **Entry Cloud VPS (2–4 vCPU, 4 GB RAM, 8–12 PHP-FPM OPcache workers + MySQL 8.0):** Comfortably sustains **`100–160 RPS`** (`250+` concurrent bursts with sub-second P95 latency for `~100–250` active hospitality venues).

## 4. Database Backup & Restore Procedure
- **Automated Daily Backups:** `php artisan taploop:backup-db` (scheduled daily at `02:30 AM IST` in `routes/console.php`, using `mysqldump --defaults-extra-file --single-transaction` + 14-day retention pruning) or manual run via `scripts/backup-mysql.ps1`.
- **Restore Procedure:** Run `scripts/restore-mysql.ps1 -SqlFile <path.sql> -TargetDatabase taploop_db` (verify against `taploop_test_db` first before production restores).

## 5. Production Deployment Checklist
- [ ] Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_TIMEZONE=Asia/Kolkata`, and `SESSION_SECURE_COOKIE=true` over HTTPS.
- [ ] Configure `MAIL_MAILER=smtp`, `LOG_CHANNEL=daily`, and health monitoring on `/up`.
- [ ] Configure live OTP provider (`TAPLOOP_OTP_PROVIDER=sms` or `whatsapp` + DLT/Cloud credentials).
- [ ] Configure Razorpay `RAZORPAY_ENABLED=true`, `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, `RAZORPAY_WEBHOOK_SECRET`, and supplier GSTIN (`TAPLOOP_GSTIN`).
- [ ] Run `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`, `npm run build`, and `php artisan storage:link`.
- [ ] Enable OS cron `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1` for daily MySQL backups and expired OTP pruning.
