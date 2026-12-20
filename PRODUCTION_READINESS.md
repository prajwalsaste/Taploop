# TapLoop SaaS — Production Readiness & Infrastructure Checklist (`PRODUCTION_READINESS.md`)

**Date:** December 20, 2026  
**Target Environment:** `https://taploop-production.up.railway.app` (Railway `lovely-respect` / `production`)

---

## 1. Live Infrastructure Configuration (Verified Deployed)

| Component | Configuration / Value | Verification Status |
|---|---|---|
| **Runtime** | PHP 8.4-FPM + Nginx + Supervisord + Docker (`Dockerfile`) | Deployed cleanly (`07bb1bc8`) |
| **Upload Buffers & Permissions** | `client_max_body_size 16M`, `client_body_temp_path /tmp/nginx_client_body 1 2` (`www-data:www-data`), `upload_max_filesize = 12M`, `post_max_size = 16M`, PHP `webp=yes` | Verified via SSH & runtime check |
| **Application Database** | Managed Railway `MySQL` (`mysql-volume`) running non-destructive `php artisan migrate --force` in `docker/entrypoint.sh` | Migration `2026_01_01_000080` Batch `[3] Ran`; health endpoint reports `"database":"connected"` |
| **Persistent Media Volume** | Railway Volume `taploop-volume` (`4a9abd17-0992-440e-96fc-9f4e1a9b8afc`, 500 MB) mounted at `/var/www/html/storage/app/public` + `public/storage` symlink | Verified persistence across controlled redeploy `6bdd4b61` -> `07bb1bc8` |
| **Image Optimization** | Client Canvas compression (`media-uploader.js`) + Server `MediaImageService` WebP re-encoding + thumbnails | Verified in Chrome E2E & PHPUnit |
| **Production Security Guards** | `APP_DEBUG=false`, HTTPS trusted proxies (`TrustProxies`), `DevOtpProvider` disabled in production, `/dev/*` preview routes disabled outside `local`/`testing`, `/storage/*.php` execution blocked in Nginx | Verified by `TapLoopRailwayDeploymentTest` & `TapLoopSecurityAndProdSafetyTest` |
| **Error Handling** | Custom branded DB-independent error pages (`404`, `419`, `500`, `503`), idempotency key deduplication on business creation, null-safe subscription updates | Verified in Laravel & PHPUnit |

---

## 2. External Credentials Required Before Enabling Live Paid Flows

1. **MSG91 Live SMS OTP (`OTP_PROVIDER=msg91`):**
   - Set `MSG91_AUTH_KEY` and `MSG91_TEMPLATE_ID` in Railway Variables when activating live customer OTP messaging.
2. **SMTP / Transactional Email (`MAIL_MAILER=smtp` or `resend`):**
   - Configure `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` for automated password reset links and owner activation invitations (until configured, Super Admin receives a secure copyable activation URL in UI).
3. **Razorpay Billing (`RAZORPAY_ENABLED=true`):**
   - Configure `RAZORPAY_KEY`, `RAZORPAY_SECRET`, and `RAZORPAY_WEBHOOK_SECRET` pointing to `https://taploop-production.up.railway.app/webhooks/razorpay`.
4. **Native Apple App Clip (Optional Future Extension):**
   - Set `TAPLOOP_APPLE_APP_ID` when publishing an iOS App Clip bundle to activate real `/.well-known/apple-app-site-association` entries.

---

## 3. Operational Safety & Maintenance Notes

- Never run `php artisan migrate:fresh`, `db:wipe`, or development seeders against production MySQL.
- Take a `mysqldump` snapshot prior to future schema releases.
- Monitor Railway Volume capacity (`/var/www/html/storage/app/public` — currently `<1%` of 500 MB) and periodically inspect `storage/logs/laravel.log` and `/var/log/nginx/error.log`.
- Rotate secrets cleanly in Railway Variables if compromised; secrets and `.env` are excluded from Git by `.gitignore`.
