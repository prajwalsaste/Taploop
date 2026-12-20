# TapLoop SaaS — UI/UX Redesign Specification (`UI_UX_REDESIGN.md`)

**Date:** December 20, 2026

---

## 1. Visual System & Design Tokens

The entire TapLoop marketing website, merchant dashboard, Super Admin console, authentication screens, and branded error pages now share one cohesive commercial token system defined in `resources/css/app.css`:

- **Primary Brand Green:** `#123C32`
- **Interactive Hover Green:** `#176B54`
- **Surface Canvas:** `#F7F8F6`
- **Elevated Card Surface:** `#FFFFFF`
- **Ink / Primary Heading:** `#17221D`
- **Muted / Secondary Ink:** `#66736D`
- **Hairline Border:** `#E4E9E5`
- **Hospitality Warm Accent:** `#C58A43`

Shared utility classes (`.tl-card`, `.tl-input`, `.tl-label`, `.tl-btn-primary`, `.tl-btn-secondary`, `.tl-btn-dark`, `.tl-sidebar`) replace inconsistent per-page rounded-3xl, generic stone/slate mixes, and oversized box shadows.

---

## 2. Key Architectural & Screen Upgrades

### A. Super Admin Console
- **Sidebar & Navigation:** `#123C32` Deep Hospitality Green fixed sidebar across desktop and responsive slide-over drawer on mobile (`layouts/dashboard.blade.php`).
- **Businesses Directory (`admin/businesses/index.blade.php`):** Added plan expiry display, relative last-activity timestamp (`withMax('auditLogs')`), summary KPI strip, and an Alpine row context menu (`View`, `Edit`, `Live Page`, `Suspend / Activate`, `Archive / Restore`).
- **4-Step Business Onboarding Wizard (`admin/businesses/create.blade.php`):** Streamlined from 7 steps down to 4 focused steps (`Business Details`, `Owner & Branch`, `Branding & Services`, `Review & Activate`) with live slug preview, email duplicate pre-check, reusable `<x-ui.media-uploader>` fields with live mobile preview (`z-10` layered crest), per-step validation, idempotency token, and localStorage draft recovery.

### B. Business Owner Workspace
- **Launch Checklist & Quick Actions (`merchant/dashboard.blade.php`):** Replaced the broken 4-key check with a complete **9-step Launch Checklist** (`profile`, `logo`, `cover`, `program`, `menu`, `wifi`, `socials`, `qr`, `published`) plus a single-click **Quick Actions** strip (`Add Menu Item`, `Customers`, `Scan Customer QR`, `Loyalty & Rewards`, `QR & NFC Tags`, `Preview Storefront`).
- **Reusable Client + Server Image Uploader (`x-ui.media-uploader`, `media-uploader.js`):** Replaced all raw image URL inputs across Merchant Setup, Experience Builder, Branches, Menu Categories, Menu Items, Loyalty Programs, Offers, and Super Admin onboarding/editing. Features drag-and-drop, mobile gallery/camera picker, interactive canvas crop/rotate/zoom modal, live before/after compressed file size telemetry, and removal toggle.

### C. Customer Storefront & Hospitality Themes (`storefront-shell.blade.php`)
- **Four Distinct Presets:** Resolved via `Tenant::resolveThemeKey()` and emitted directly on initial SSR render (`data-theme="..."` + dynamic CSS surface/canvas tokens):
  1. `espresso_artisan` — Warm coffee `#3A2318`, cream `#FAF6F0`, circular gold-ringed crest, bottom gradient cover feathering, Playfair serif headings.
  2. `boutique_luxury` — Deep forest green `#123C32`, warm ivory, Cormorant Garamond editorial headings, framed monogram crest.
  3. `contemporary_cafe` — Rounded lower cover contour (`rounded-b-[24px]`), geometric square crest, DM Sans bold functional hierarchy.
  4. `hotel_signature` — Accent bottom trim bar on cover, accent-bordered hospitality title block, integrated Concierge & Property Gallery access.
- **Digital Menu & Item Detail Drawer:** Displays category thumbnails, dietary markers, variation count pills, and opens a blurred bottom-sheet/modal drawer on item click showing large food photography, full description, selectable portion variations (`Name — ₹Price`), and clean return without losing filter scroll position.
- **Hotel Concierge Experience:** Horizontal scrollable property & rooms gallery (`hotel_gallery`) with full-screen lightbox, expanded timings/reception/emergency grid, property facilities chips, local recommendations list, stay code gating, and `accepted` request badge styling.

### D. Public Pages & Branded Error Views
- Aligned `landing.blade.php`, `public/solution.blade.php`, `auth/login.blade.php`, `auth/forgot-password.blade.php`, `auth/reset-password.blade.php`, `auth/register-business.blade.php`, and `auth/register-customer.blade.php` to TapLoop tokens without invented testimonials or metrics.
- Added standalone, DB-independent branded error views in `resources/views/errors/` (`404.blade.php`, `419.blade.php`, `500.blade.php`, `503.blade.php`).

---

## 3. Visual Verification Screenshot Inventory

- **Local Chrome CDP E2E Screenshots:** `screenshots/overhaul/01_landing_desktop.png` through `17_staff_scanner_persisted.png` (desktop `1440x900` + mobile `390x844`).
- **Live Railway Production Screenshots:** `screenshots/live/live_01_landing_1440.png`, `live_02_login_1440.png`, `live_03_forgot_1440.png`, `live_mobile_paddys-barber-shop_390.png`, `live_mobile_cafe_390.png`.
