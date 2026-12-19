# TapLoop SaaS — Physical NFC Tag Hardware Setup & Testing Guide

> **Status Notice:** TapLoop's server-side URL routing (`/t/{token}`), QR code generation, Super Admin NFC inventory registry, and browser customer hubs have been implemented and verified in automated and browser tests. **Physical NFC tag programming and real smartphone tap validation have NOT yet been tested against physical hardware** and must be validated with real tags on Android and iPhone prior to customer deployment.

---

## 1. Compatible NFC Tag Specifications

Use **NFC Forum Type 2** passive tags formatted with **NDEF (URI Record)**:

- **Recommended Chipset:** **NXP NTAG213** (144 bytes user memory — plenty for a ~45-character `https://` TapLoop tag URL) or **NXP NTAG215** (504 bytes user memory, also standard for smart standees/plaques).
- **Avoid:** MIFARE Classic 1K (not compatible with background iPhone NFC or many modern Android devices) and ultra-tiny <15mm stickers mounted directly on metal tables without an **anti-metal ferrite backing** (metal surfaces detune the 13.56 MHz RF coil and prevent reading).
- **Recommended Physical Formats:**
  - **Cafes & Bakeries:** Acrylic counter standees / table blocks (`NTAG215` + printed QR fallback side-by-side).
  - **Restaurants & Bars:** Waterproof epoxy table discs or wooden tent pucks (use **anti-metal shielded NTAG213/215** for steel/aluminum tables).
  - **Hotels:** Engraved bedside acrylic or brass-shielded room plaques linking `/t/{roomToken}` (Note: room plaques only open the room welcome hub; housekeeping & room service still require an active Stay Access Code).

---

## 2. Public Domain & HTTPS Requirements (Critical)

- **Why `127.0.0.1` Fails on Phones:** Physical phones tapping an NFC tag resolve the URI inside the phone's own network stack. A programmed `http://127.0.0.1:8000/t/...` URL will fail on mobile browsers.
- **Staging / Pilot Domain:** Deploy TapLoop to a real public DNS hostname with a valid TLS certificate (`https://app.yourdomain.com` or `https://taploop.yourdomain.com`) before programming tags for pilot locations.
- **HTTPS Requirement:** Both **iOS Background Tag Reading** and Android Chrome/Autofill features require a valid **`https://`** URL (SSL certificate signed by a trusted CA). Self-signed certificates trigger browser security interstitials when guests tap.
- **Tag-Level Security Rule:** Only program public **`/t/{token}`** tag URLs onto physical NFC hardware—never program `/staff/*`, `/app/*`, or admin URLs onto tags.

---

## 3. Programming NFC Tags Step-by-Step

1. Open **NFC & QR Tags** (`/app/qr-codes`) in the Business Owner dashboard.
2. Create a tag for the target branch and table/room (e.g., `Table 04 — Courtyard`, Format `NFC + QR`, Placement `Table / Counter`).
3. Click **Copy NFC URL** to copy the exact `https://yourdomain.com/t/{token}` URL (around 42–55 characters).
4. Install **NFC Tools** (by wakdev, free on Android Play Store and Apple App Store).
5. In **NFC Tools**:
   - Go to **Write → Add a record → URL / URI**.
   - Select protocol `https://` and paste the remaining host + path (do not duplicate `https://https://`).
   - Click **Write** and hold the phone's NFC antenna steadily over the tag until confirmed.
6. **Before Lock (Important):** Test reading on both Android and iPhone first! Once verified, use **Other → Lock Tag** ONLY if tags are placed in unattended public spaces and you do not plan to repurpose them (locking is permanent on NTAG chips). Password-locking (`Set Password`) via NFC Tools is reversible while retaining write protection.

---

## 4. Android & iPhone Device Testing Checklist

### Android Validation
- Ensure **Settings → Connected devices → Connection preferences → NFC** is ON.
- Unlock the phone screen (Android disables NFC polling while asleep).
- Hold the upper/middle back of the phone within `1–2 cm` of the standee/plaque.
- Verify the OS notification / browser prompt opens `https://yourdomain.com/t/{token}` cleanly without needing any third-party app installed.

### iPhone Validation (iOS 14+ / XS & Newer)
- On iPhone XS / XR / 11 / 12 / 13 / 14 / 15 / 16+, **Background Tag Reading** is always active whenever the display is awake (no Control Center toggle needed).
- Note on iPhone 7 / 8 / X: requires tapping the **NFC Tag Reader** icon in Control Center.
- Hold the **very top edge** of the iPhone near the tag (iPhone's NFC antenna sits at the top edge near the earpiece/camera bump, unlike Android's center back).
- Tap the Safari notification banner and confirm:
  - Cover image, menu items, and Wi-Fi copy button render properly at mobile width.
  - Clicking **Join Rewards** opens `/join/{token}` or `/customer/auth`.
  - Refreshing `/app` shows `Public Tag Scans +1` while `Verified Visits (Stamps)` stays unchanged.

---

## 5. QR Code Fallback Placement

Every TapLoop NFC standee should always include the corresponding **printable QR code** downloaded from `/app/qr-codes/{id}/poster` (`Print Poster` or `Download SVG`):
- Supports older phones with NFC turned off, thick metal-ring MagSafe cases, or low-battery modes.
- Encodes the identical `/t/{token}` URL so both QR scans and NFC taps map cleanly to the same table/room telemetry counter (`tag_visits`).

---

## 6. Table & Room Tag Assignment + Lost / Replaced Tag Management

- **Assignment:** Super Admins can pre-register bulk hardware UIDs in `/admin/nfc-inventory`, or Business Owners can bind tags per branch and table/room label in `/app/qr-codes`. Keep a physical label or subtle etched token suffix under the base so staff know which table owns which row in `/app/qr-codes`.
- **Lost, Damaged, or Tampered Tag:**
  1. Open `/app/qr-codes` and click **Disable** immediately on the compromised or lost tag (`is_active = false`). Any scan against `/t/{oldToken}` will immediately return HTTP `404` without exposing business data.
  2. Click **Generate Smart Tag** to issue a fresh random `{newToken}` assigned to the same table/room and branch.
  3. Write `https://yourdomain.com/t/{newToken}` to the replacement NTAG213/NTAG215 sticker/standee and print the matching replacement QR poster.
