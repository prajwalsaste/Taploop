# TapLoop SaaS — Implementation Plan

## 1. Product Vision
**TapLoop** is a commercial-grade, multi-tenant digital customer loyalty and QR stamp-card SaaS built for modern brick-and-mortar businesses (coffee shops, bakeries, salons, fitness studios, and retail boutiques). Businesses launch branded digital loyalty cards in minutes, generate printable branch & enrollment QR codes, and empower counter staff to issue stamps and redeem rewards from any phone or POS browser—while customers carry a fast, app-less mobile loyalty wallet.

## 2. Technology Stack
- **Backend Framework:** Laravel 13 (PHP 8.4 NTS x64)
- **Database:** MySQL 8.0 (`taploop_db`, dedicated user `taploop_user`)
- **Templating & Frontend Interactivity:** Laravel Blade + Alpine.js
- **Styling System:** Tailwind CSS v4 (via `@tailwindcss/vite` + Vite 7)
- **Charts & Analytics:** Chart.js
- **Iconography:** Lucide Icons (`lucide`)
- **QR Generation & Scanning:** `chillerlan/php-qrcode` (server-side crisp SVG QR rendering), `qrcode` (client export), `html5-qrcode` (camera QR scanner + manual token fallback)

## 3. Architecture & Multi-Tenancy Strategy
- **Single-Database, Strict `tenant_id` Isolation:** Every tenant-owned record (`branches`, `loyalty_programs`, `customer_cards`, `reward_vouchers`, `stamp_transactions`, `qr_codes`, `audit_logs`) carries a non-null `tenant_id` foreign key (except platform-level `super_admin` and global `audit_logs`).
- **Tenant Context & Global Scopes:**
  - Authenticated tenant users (`business_owner`, `branch_manager`, `staff`) are strictly bound to their `user.tenant_id`.
  - A `TenantContext` service + `BelongsToTenant` trait + `EnsureTenantAccess` middleware enforce automatic query scoping and prevent cross-tenant IDOR access (returning `403`/`404` on cross-tenant lookups).
  - `super_admin` operates above tenant scope in a dedicated Platform Admin console.
  - `customer` users enroll into one or more businesses via public QR enrollment URLs (`/join/{token}`) and manage their cards across participating businesses in their Customer Wallet, with each card strictly isolated per `(tenant_id, loyalty_program_id, user_id)`.

## 4. Phased Delivery Roadmap
### Phase 1 — Environment & Core Infrastructure
- PHP 8.4.28 NTS, Composer 2.11.4, MySQL 8.0 (`taploop_db`), Laravel 13, Vite + Tailwind v4 + Alpine.js + Chart.js + Lucide.
- `.env` and secure MySQL provisioning script (`scripts/setup-mysql.ps1`).

### Phase 2 — Multi-Tenant Schema, Models & Seeders
- Complete migrations with composite indexes, foreign keys, and unique idempotency/token constraints.
- Eloquent models, relationships, `UserRole` enum, `BelongsToTenant` scoping, and realistic demo seeders across multiple tenants (e.g., *Verve Roasters*, *Lumen Botanical Salon*) to test tenant isolation out of the box.

### Phase 3 — Authentication, RBAC & Tenant Security
- Role-aware authentication (Login, Business Owner Registration + Onboarding Wizard, Customer Registration via QR/Portal, Logout).
- Role middleware (`role:super_admin`, `role:business_owner`, `role:branch_manager`, `role:staff`, `role:customer`) and Laravel Policies.

### Phase 4 — Complete Customer Loyalty Workflow
1. **Business Registration** (`/register/business`) -> creates Tenant + Business Owner + default Branch.
2. **Business Setup** (`/app/setup`, `/app/programs`, `/app/branches`, `/app/team`) -> configures branding, stamp threshold, reward title, card theme, and branches.
3. **QR Generation** (`/app/qr-codes`) -> generates high-resolution downloadable SVG/printable QR posters for customer enrollment and branch check-in.
4. **Customer Registration & Enrollment** (`/join/{token}`) -> frictionless mobile-first customer onboarding straight into a loyalty card.
5. **Digital Loyalty Card Wallet** (`/wallet` & `/wallet/cards/{card}`) -> realistic interactive stamp card, QR code pass, unlocked reward vouchers, and activity history.
6. **Staff QR Scanner** (`/staff/scanner`) -> camera + manual code scanner with instant lookup of customer cards and reward vouchers.
7. **Stamp Collection** -> atomic stamp issuance with daily/minimum spend checks, auto-unlocking a `RewardVoucher` when `current_stamps >= stamps_required`.
8. **Reward Redemption** -> atomic `lockForUpdate()` voucher redemption preventing duplicate or concurrent double-redemption (`409` conflict guard).

### Phase 5 — Premium UI/UX Design System & Dashboards
- Custom SaaS visual system (deep slate/obsidian surfaces, warm emerald & amber loyalty accents, Plus Jakarta Sans / Inter typography, clean tabular figures, realistic photography).
- Responsive SaaS landing page (`/`), Super Admin console, Business Owner & Branch Manager analytics dashboards (Chart.js), Staff POS Scanner, and 390px-optimized Customer Mobile Wallet.

### Phase 6 — Automated & Browser QA Verification
- PHPUnit feature tests covering tenant isolation, full end-to-end loyalty workflow, persistence, and duplicate reward redemption rejection.
- Asset compilation (`npm run build`), live server verification (`php artisan serve`), and 390px + 1440px visual inspection.
