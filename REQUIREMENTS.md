# TapLoop SaaS — Software Requirements Specification

## 1. Functional Requirements

### 1.1 User Roles & Capabilities
| Role | Scope | Core Capabilities |
| :--- | :--- | :--- |
| **Super Admin** | Platform-wide (`tenant_id = null`) | View all tenants, platform MRR/plan distribution, total stamps/redemptions, suspend/activate tenants, inspect platform audit log. |
| **Business Owner** | Single Tenant (`tenant_id`) | Register & onboard business, customize brand & card theme, create/manage branches, loyalty programs, QR codes, invite/manage Branch Managers & Staff, view tenant analytics. |
| **Branch Manager** | Tenant + Branch (`tenant_id`, `branch_id`) | Manage assigned branch profile & QR codes, monitor branch staff, view branch stamp/redemption activity, operate scanner. |
| **Staff** | Tenant + Branch (`tenant_id`, `branch_id`) | Scan customer card QR/code, issue stamps, verify & redeem customer reward vouchers, view today's shift scan log. |
| **Customer** | Enrolled Cards (`user_id`) | Register/enroll via business QR link, view mobile loyalty cards, present personal QR code to staff, view unlocked reward vouchers, inspect stamp/redemption history. |

### 1.2 End-to-End Customer Loyalty Workflow
1. **Business Registration:** New merchant signs up with business name, category, owner name, email, and password. System creates tenant, owner user, and initial primary branch.
2. **Business Setup:** Owner configures brand colors, tagline, branch details, and loyalty program (`name`, `stamps_required`, `reward_title`, `card_theme`, `stamp_icon`, `max_stamps_per_day`).
3. **QR Generation:** Owner/Branch Manager generates and downloads/prints QR posters tied to an enrollment token (`/join/{token}`).
4. **Customer Registration:** Customer scans QR or opens `/join/{token}`, enters name, email/phone, and password (or signs in if existing), and immediately receives an active `CustomerCard`.
5. **Loyalty Card:** Customer views a mobile-first digital punch card displaying stamped slots, remaining stamps, unique QR pass (`qr_token` / `card_code`), and unlocked reward vouchers.
6. **Staff Scan:** Staff opens `/staff/scanner`, scans customer card QR (camera or manual code lookup), and views verified customer card + eligible vouchers **strictly within the staff member's own tenant**.
7. **Stamp Collection:** Staff adds 1+ stamps (with optional spend amount/note). When `current_stamps` reaches `stamps_required`, stamps cycle cleanly and a unique `RewardVoucher` (`status = available`) is automatically generated.
8. **Reward Redemption:** Staff scans or selects the customer's `RewardVoucher` and confirms redemption. Voucher transitions atomically to `redeemed` with timestamp, staff user, and branch ID.

### 1.3 Security & Integrity Requirements
- **Tenant Isolation:** Users belonging to Tenant A must never read, scan, stamp, or redeem cards/vouchers/branches/programs belonging to Tenant B.
- **Duplicate Reward Redemption Prevention:** Redeeming an already-redeemed voucher (including double-click or concurrent API requests) must fail safely inside a database transaction (`SELECT ... FOR UPDATE`) and return a clear conflict error without altering balances.
- **Credential Hygiene:** Database passwords must never be committed to Git or logged in plaintext.
- **CSRF & Validation:** All mutating web/API routes enforce authentication, role checks, CSRF tokens, and strict request validation.

## 2. Non-Functional Requirements
- **Responsive Design:** Seamless usability at `390px` mobile width (especially Customer Wallet and Staff Scanner) and `1440px` desktop width (SaaS Dashboards and Landing Page).
- **Persistence:** All mutations persist in MySQL 8.0 and survive full page reloads.
- **Performance & UX:** Clear loading states, empty states with actionable CTAs, inline validation errors, toast feedback, zero console errors, and accessible contrast.
