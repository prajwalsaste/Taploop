# TapLoop SaaS

**TapLoop** is a multi-tenant digital customer loyalty, QR punch-card, and reward redemption SaaS built with **Laravel 13**, **PHP 8.4**, **MySQL 8.0**, **Blade**, **Tailwind CSS v4**, **Alpine.js**, **Chart.js**, and **Lucide Icons**.

## Key Capabilities
- **Multi-Tenant Architecture:** Strict `tenant_id` scoping across businesses, branches, loyalty programs, QR codes, customer cards, reward vouchers, and transactions.
- **Role-Based Access Control:** Dedicated interfaces and permissions for `Super Admin`, `Business Owner`, `Branch Manager`, `Staff`, and `Customer`.
- **Full Customer Loyalty Workflow:**
  1. Business registration & brand setup
  2. Loyalty program & branch configuration
  3. Branded QR code poster generation (`/join/{token}`)
  4. Frictionless mobile customer registration & wallet
  5. Digital punch card with live stamp progress & reward vouchers
  6. Staff camera/manual QR scanner
  7. Stamp collection with automatic reward voucher unlocking
  8. Atomic reward redemption with duplicate-redemption protection (`lockForUpdate()`)

## Tech Stack
- PHP `8.4.28` NTS x64 (`P:\Development\php84`)
- Laravel `13.x`
- MySQL `8.0` (`MYSQL80`)
- Vite + Tailwind CSS v4 + Alpine.js + Chart.js + Lucide Icons
- `chillerlan/php-qrcode` + `html5-qrcode`

## Local Setup

1. **Provision MySQL 8.0 (`taploop_db` & `taploop_user`):**
   Run the secure local setup script (prompts for your MySQL `root` password securely without echoing or storing it):
   ```powershell
   powershell -ExecutionPolicy Bypass -File .\scripts\setup-mysql.ps1
   ```
2. **Run Migrations & Seed Demo Data:**
   ```powershell
   php artisan migrate --seed
   ```
3. **Compile Frontend Assets:**
   ```powershell
   npm run build
   ```
4. **Start Development Server:**
   ```powershell
   php artisan serve
   ```
   Open the URL printed by Artisan (typically `http://127.0.0.1:8000`).

## Documentation
- [Implementation Plan](IMPLEMENTATION_PLAN.md)
- [Requirements](REQUIREMENTS.md)
- [Database Design](DATABASE_DESIGN.md)
- [Tasks Tracker](TASKS.md)
