# TapLoop SaaS — Business & Super Admin Onboarding Guide (`BUSINESS_ONBOARDING_GUIDE.md`)

---

## 1. Super Admin: Onboard a New Business in 4 Steps

1. Sign in to the **Super Admin Console** at `/login` and click **+ Add Business** (`/admin/businesses/create`).
2. **Step 1 — Business Details:** Enter Business Name, Category (`Cafe`, `Restaurant`, `Hotel`, `Resort`, `Bakery`, `Salon`, etc.), editable URL Slug (`/b/<slug>`), contact phone/email, and city/state. Click **Next Step**.
3. **Step 2 — Owner & Branch:** Enter the Business Owner's Full Name, Email, and Mobile Number, plus the primary branch name and opening/closing hours (you can add multiple branches inside your plan limit). Click **Next Step**.
4. **Step 3 — Branding & Services:**
   - Upload a **Business Logo** and **Cover Photo** directly from your device (the uploader automatically crops, rotates, resizes, and compresses images into WebP and shows the live size savings).
   - Select one of the four storefront presets (`Espresso Artisan`, `Boutique Luxury`, `Contemporary Cafe`, `Hotel Signature`), tune primary/accent colors if needed, and toggle enabled modules (`Loyalty Rewards`, `Digital Menu`, `Guest Wi-Fi`, `Share Feedback`, `Google Review Link`, `Hotel & Resort Services`).
   - Verify the live mobile preview on the right, then click **Next Step**.
5. **Step 4 — Review & Activate:** Pick the Subscription Plan (`Starter`, `Growth`, `Pro`), trial or paid status, review the summary, and click **Create Business**.
6. On the Business Profile page, copy the **one-time Owner Activation Link** shown in the yellow banner (if automated email SMTP is not yet enabled) and send it securely to the owner (`expires in 72 hours`).

---

## 2. Business Owner: Activate & Configure Storefront (`/app`)

1. Open the activation link (`/owner-invite/...`), choose a strong password (`10+ chars`, mixed case + number), and click **Activate**.
2. Follow the **9-Step Launch Checklist** at the top of `/app`:
   - **Business Settings (`/app/setup`):** Review profile details, address, GSTIN, logo, and cover photo.
   - **Storefront & Theme (`/app/experience`):** Add Guest Wi-Fi SSID/password, official Google Review link, Instagram/Facebook/YouTube/WhatsApp/Website links, upload Hotel Property Gallery images (for Hotels/Resorts), arrange section order, preview mobile tabs, and click **Publish Changes Live**.
   - **Digital Menu (`/app/menu`):** Create categories (with optional compressed category photos), then add dishes/drinks with INR pricing, Veg/Non-Veg badges, compressed product photos, and portion variations using pipe syntax (e.g., `Regular: 160 | Large: 280`).
   - **Loyalty & Offers (`/app/programs`):** Configure stamps required, max stamps per day, reward title, and optional custom card artwork.
   - **QR & NFC Tags (`/app/qr-codes`):** Copy table/room NFC programming URLs or download print-ready SVG QR standee posters.

---

## 3. Daily Counter, Hotel & Customer Operations

- **Customers (`/b/<slug>` or `/t/<token>`):** Open the compact 4-action hospitality page (`Earn Rewards` / `Hotel Services`, `View Menu`, `Guest Wi-Fi`, `Share Feedback`) plus unincentivized `Review us on Google` and configured social links. Tapping any menu item opens the Item Detail Drawer with portion variations.
- **Staff Counter Scanner (`/staff/scanner`):** Scan a customer's pass QR (`TL-...`) or look up by phone/email, award eligible stamps (`+1`, `+2`, `+3`) with optional POS bill reference to prevent duplicates, and click **Redeem Reward** once unlocked.
- **Hotels & Resorts (`/app/hotel`):** Check guests in to generate a room **Stay Access Code**. Guests verify that room + access code before submitting housekeeping, room service, or maintenance requests (`Pending -> Accepted -> In Progress -> Completed`).
