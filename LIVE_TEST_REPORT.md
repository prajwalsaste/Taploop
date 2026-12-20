# TapLoop SaaS — Verification & Test Report (`LIVE_TEST_REPORT.md`)

**Report Date:** December 20, 2026  
**Tested Commits:** `e247141` (`Fix Nginx upload temp permissions and add compressed WebP media pipeline`) & `63842c4` (`Redesign commercial UI, 4-step onboarding, password reset, storefront themes and tests`)  
**Live Deployment Tested:** Railway Deployment `07bb1bc8-5897-42d7-846c-34e4cadee0e1` (`https://taploop-production.up.railway.app`)

---

## 1. Automated Verification Summary

| Suite / Tool | Command Executed | Result | Scope & Notes |
|---|---|---|---|
| **PHPUnit Full Suite** | `P:\Development\php84\php.exe artisan test` | **51 passed, 0 failed (570 assertions)** | Duration `6.60s`. Runs against SQLite `:memory:` per `phpunit.xml`, covering all 12 test suites including `TapLoopAdminBusinessOnboardingTest` and `TapLoopMediaAndResilienceTest`. |
| **Vite Production Build** | `npm run build` | **Passed (exit 0, 4.81s)** | 2,304 modules transformed; generated `public/build/manifest.json` (`app.css` 122.76 kB, `app.js` 148.12 kB). |
| **Local Chrome CDP E2E Suite** | `node scratch/cdp_e2e.mjs` (Google Chrome headless + Laravel server on `127.0.0.1:8099` with isolated SQLite DB) | **All 7 E2E workflows passed; 0 console errors; 0 JS exceptions; 0 HTTP >= 400 errors** | Executed end-to-end across Admin, Business Owner, Customer Mobile, Hotel Concierge, and Staff Scanner (isolated from local MySQL `taploop_db`). |
| **Live Railway Production Smoke + Chrome CDP** | `node scratch/cdp_live_smoke.mjs` + `railway ssh` + `Invoke-WebRequest` | **Passed; 0 console errors; 0 HTTP >= 400 errors** | Verified live `/health`, migration `000080` Ran, `taploop-volume` persistence across actual redeploy (`6bdd4b61` -> `07bb1bc8`), and unauthenticated public + storefront pages. |

---

## 2. Measured Client-Side Image Compression (Real Chrome Canvas + `media-uploader.js`)

| Upload Slot | Original Fixture | Browser Output | Size Reduction | Profile Cap |
|---|---|---|---|---|
| Business Logo | `19,999 bytes` (800×800 transparent PNG) | `7,054 bytes` (`sample_logo.webp`) | **-65%** (`20 KB → 7 KB`) | Max `512×512`, `<150 KB` |
| Cover Photo | `1,569,844 bytes` (2000×1300 textured PNG) | `270,738 bytes` (`sample_cover.webp`) | **-83%** (`1.50 MB → 264 KB`) | Max `1600px`, `<400 KB` |
| Menu Item Photo | `588,964 bytes` (1600×1100 JPEG) | `97,818 bytes` (`sample_menu.webp`) | **-83%** (`575 KB → 96 KB`) | Max `1000px`, `<200 KB` |

Server-side `App\Services\MediaImageService` additionally enforces MIME validation (`JPEG/PNG/WebP`), pixel-bomb caps (`max 6500px`, `36M pixels`), EXIF orientation normalization, `-thumb.webp` thumbnail generation, and tenant-prefixed deletion safety.

---

## 3. Responsive Layout Checks (`scrollWidth - innerWidth` Overflow)

| Viewport | Environment | Page Tested | Measured Overflow |
|---|---|---|---|
| `320×568` (Small Mobile) | Local Chrome CDP | `/b/malabar-filter-house` | **0 px** |
| `360×800` (Android Compact) | Local Chrome CDP | `/b/malabar-filter-house` | **0 px** |
| `390×844` (iPhone 14 / Pixel) | Local Chrome CDP & Live Railway | `/b/malabar-filter-house`, `/b/paddys-barber-shop`, `/b/cafe` | **0 px** |
| `412×915` (Pixel Large) | Local Chrome CDP | `/b/malabar-filter-house` | **0 px** |
| `430×932` (Pro Max) | Local Chrome CDP | `/b/malabar-filter-house` | **0 px** |
| `768×1024` (Tablet) | Local Chrome CDP | `/b/malabar-filter-house` | **0 px** (`-15px` scrollbar) |
| `1440×900` (Desktop) | Local Chrome CDP & Live Railway | `/`, `/login`, `/forgot-password`, `/register/business`, `/solutions/*` | **0 px** |

---

## 4. End-to-End & Live Persistence Verification Matrix

| Workflow / Check | Verification Classification | Evidence / Outcome |
|---|---|---|
| Live `/health` JSON endpoint | **Verified Live** | HTTP `200`, `{"status":"ok","app":"TapLoop","database":"connected"}` after redeploy `07bb1bc8`. |
| Live DB migration `2026_01_01_000080` | **Verified Live** | `php artisan migrate:status` shows Batch `[3] Ran`; no destructive commands used. |
| Nginx `client_body_temp_path` & PHP WebP runtime | **Verified Live** | Live container shows `/tmp/nginx_client_body` owned by `www-data:www-data` (`0755`), PHP `upload_max_filesize = 12M`, `post_max_size = 16M`, `webp = yes`, `/var/log/nginx/error.log` empty. |
| Persistent Volume Survival Across Redeploy | **Verified Live** | Created `probe-vol-persist.webp` (`138 B`) in `/var/www/html/storage/app/public`, triggered controlled Railway redeploy (`6bdd4b61` -> `07bb1bc8`), confirmed `https://taploop-production.up.railway.app/storage/probe-vol-persist.webp` returned HTTP `200` (`image/webp`, `138 B`), then cleaned probe file. |
| Public Website, Auth Pages & Live Storefronts | **Verified Live** | Live Chrome smoke on `/`, `/login`, `/forgot-password`, `/register/business`, `/solutions/cafes`, `/solutions/hotels`, `/b/paddys-barber-shop`, `/b/cafe`: `0` console errors, `0` HTTP `>=400`, `0px` overflow. |
| Super Admin 4-Step Cafe Onboarding + Image Upload + Activation Link | **Verified Locally (Chrome E2E + PHPUnit)** | `Malabar Filter House` onboarded in 4 steps with WebP logo + cover upload; images rendered on Overview & Branding tabs (`naturalWidth > 0`); one-time invite activated owner cleanly. *(Not run interactively on live `/admin/businesses/create` to avoid resetting Super Admin credentials or mutating production business data without owner session.)* |
| Merchant Launch Checklist, Quick Actions, Menu Variations Drawer & Publish | **Verified Locally (Chrome E2E + PHPUnit)** | 9-step checklist, Quick Actions bar, `Degree Filter Club` (4 stamps), category + item WebP upload, `Regular Davara: 160 | Large Jug: 280` Item Detail Modal, Experience Builder publish all succeeded. |
| Customer Mobile Storefront, OTP Wallet, Staff Scanner Stamp/Redeem & Refresh Persistence | **Verified Locally (Chrome E2E + PHPUnit)** | OTP wallet issued `TL-RJNC-CQOC`; Staff Scanner awarded `+2`, `+2`, unlocked reward `RWD-ZRWM-5PXQ`, redeemed voucher, and persisted `Lifetime: 4 stamps` & `1 redeemed` after page reload. |
| Hotel Stay Verification, Facilities/Emergency Info, Gallery & `accepted` Request Status | **Verified Locally (Chrome E2E + PHPUnit)** | Room `305` (`PALM305`) stay verification & request creation verified in Chrome; `accepted` status transition & gallery showcase verified in PHPUnit (`TapLoopMediaAndResilienceTest`). |
| Live SMS OTP via MSG91 | **Blocked by External Dependency** | Requires valid `MSG91_AUTH_KEY` & `MSG91_TEMPLATE_ID`; `DEV` OTP bypass remains disabled in production. |
| Live Email Invites / Password Reset Emails | **Blocked by External Dependency** | Requires configured SMTP/Resend credentials; Admin copies one-time invite links safely in UI meantime. |
| Live Razorpay Checkout & Automated Renewals | **Blocked by External Dependency** | Requires valid live `RAZORPAY_KEY` & `RAZORPAY_SECRET`. |
| Physical NFC Tag Write & Real-Device Android/iOS Tap | **Not Yet Tested** | Hardware NFC tag writing and Safari/Chrome physical tap verification to be executed separately on phone hardware. |
