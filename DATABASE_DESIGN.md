# TapLoop SaaS — Database Design

## 1. Entity Relationship Overview

```
tenants (1) ──< (N) branches
tenants (1) ──< (N) users (owner / branch_manager / staff)
tenants (1) ──< (N) loyalty_programs
tenants (1) ──< (N) qr_codes
tenants (1) ──< (N) customer_cards >── (1) loyalty_programs
                                    └── (1) users (customer)
customer_cards (1) ──< (N) reward_vouchers
customer_cards (1) ──< (N) stamp_transactions
tenants (1) ──< (N) audit_logs
```

## 2. Tables & Columns

### `tenants`
- `id` (PK, bigint unsigned)
- `name` (varchar 160)
- `slug` (varchar 160, unique)
- `category` (varchar 60 — `cafe`, `bakery`, `salon`, `fitness`, `retail`, `restaurant`)
- `tagline` (varchar 255, nullable)
- `logo_url` (varchar 500, nullable)
- `cover_image_url` (varchar 500, nullable)
- `primary_color` (varchar 20, default `#0F172A`)
- `accent_color` (varchar 20, default `#10B981`)
- `support_email` (varchar 160, nullable)
- `support_phone` (varchar 40, nullable)
- `plan` (varchar 30 — `starter`, `growth`, `enterprise`)
- `status` (varchar 30 — `active`, `trial`, `suspended`)
- `trial_ends_at` (timestamp, nullable)
- `onboarding_completed_at` (timestamp, nullable)
- `settings` (json, nullable)
- `timestamps`

### `branches`
- `id` (PK)
- `tenant_id` (FK -> `tenants.id`, cascade delete, indexed)
- `name` (varchar 160)
- `code` (varchar 32)
- `address` (varchar 255, nullable)
- `city` (varchar 100, nullable)
- `phone` (varchar 40, nullable)
- `qr_token` (varchar 64, unique)
- `is_active` (boolean, default true)
- `timestamps`
- Unique: `(tenant_id, code)`

### `users`
- `id` (PK)
- `tenant_id` (FK -> `tenants.id`, nullable, cascade delete, indexed)
- `branch_id` (FK -> `branches.id`, nullable, null on delete, indexed)
- `name` (varchar 160)
- `email` (varchar 191, unique)
- `phone` (varchar 40, nullable)
- `role` (varchar 30 — `super_admin`, `business_owner`, `branch_manager`, `staff`, `customer`, indexed)
- `avatar_url` (varchar 500, nullable)
- `is_active` (boolean, default true)
- `email_verified_at` (timestamp, nullable)
- `password` (varchar 255)
- `last_login_at` (timestamp, nullable)
- `remember_token`
- `timestamps`

### `loyalty_programs`
- `id` (PK)
- `tenant_id` (FK -> `tenants.id`, cascade delete, indexed)
- `name` (varchar 160)
- `description` (text, nullable)
- `reward_title` (varchar 160)
- `reward_description` (varchar 255, nullable)
- `stamps_required` (unsignedTinyInteger, default 8)
- `card_theme` (varchar 30 — `obsidian`, `emerald`, `amber`, `rose`, `ocean`)
- `stamp_icon` (varchar 30 — `coffee`, `sparkles`, `star`, `heart`, `flame`, `gift`)
- `min_spend_cents` (unsignedInteger, default 0)
- `max_stamps_per_day` (unsignedTinyInteger, default 5)
- `enrollment_qr_token` (varchar 64, unique)
- `is_default` (boolean, default false)
- `is_active` (boolean, default true)
- `timestamps`

### `qr_codes`
- `id` (PK)
- `tenant_id` (FK -> `tenants.id`, cascade delete, indexed)
- `branch_id` (FK -> `branches.id`, nullable, null on delete)
- `loyalty_program_id` (FK -> `loyalty_programs.id`, nullable, null on delete)
- `label` (varchar 160)
- `type` (varchar 30 — `enrollment`, `branch_checkin`, `campaign`)
- `token` (varchar 64, unique)
- `scan_count` (unsignedInteger, default 0)
- `is_active` (boolean, default true)
- `last_scanned_at` (timestamp, nullable)
- `timestamps`

### `customer_cards`
- `id` (PK)
- `tenant_id` (FK -> `tenants.id`, cascade delete, indexed)
- `loyalty_program_id` (FK -> `loyalty_programs.id`, cascade delete)
- `user_id` (FK -> `users.id`, cascade delete, indexed)
- `branch_id` (FK -> `branches.id`, nullable, null on delete)
- `card_code` (varchar 32, unique)
- `qr_token` (varchar 64, unique)
- `current_stamps` (unsignedInteger, default 0)
- `lifetime_stamps` (unsignedInteger, default 0)
- `rewards_earned` (unsignedInteger, default 0)
- `rewards_redeemed` (unsignedInteger, default 0)
- `status` (varchar 30 — `active`, `suspended`)
- `last_stamped_at` (timestamp, nullable)
- `timestamps`
- Unique: `(tenant_id, loyalty_program_id, user_id)`

### `reward_vouchers`
- `id` (PK)
- `tenant_id` (FK -> `tenants.id`, cascade delete, indexed)
- `customer_card_id` (FK -> `customer_cards.id`, cascade delete, indexed)
- `loyalty_program_id` (FK -> `loyalty_programs.id`, cascade delete)
- `user_id` (FK -> `users.id`, cascade delete, indexed)
- `voucher_code` (varchar 32, unique)
- `qr_token` (varchar 64, unique)
- `reward_title` (varchar 160)
- `status` (varchar 30 — `available`, `redeemed`, `expired`, indexed)
- `issued_at` (timestamp)
- `expires_at` (timestamp, nullable)
- `redeemed_at` (timestamp, nullable)
- `redeemed_by_user_id` (FK -> `users.id`, nullable, null on delete)
- `redeemed_branch_id` (FK -> `branches.id`, nullable, null on delete)
- `idempotency_key` (varchar 64, nullable, unique)
- `timestamps`

### `stamp_transactions`
- `id` (PK)
- `tenant_id` (FK -> `tenants.id`, cascade delete, indexed)
- `customer_card_id` (FK -> `customer_cards.id`, cascade delete, indexed)
- `branch_id` (FK -> `branches.id`, nullable, null on delete)
- `staff_user_id` (FK -> `users.id`, nullable, null on delete)
- `reward_voucher_id` (FK -> `reward_vouchers.id`, nullable, null on delete)
- `type` (varchar 30 — `stamp_earned`, `reward_unlocked`, `reward_redeemed`, `adjustment`)
- `stamps_delta` (integer)
- `balance_after` (unsignedInteger)
- `purchase_amount_cents` (unsignedInteger, nullable)
- `note` (varchar 255, nullable)
- `idempotency_key` (varchar 64, nullable, unique)
- `metadata` (json, nullable)
- `timestamps`

### `audit_logs`
- `id` (PK)
- `tenant_id` (FK -> `tenants.id`, nullable, cascade delete, indexed)
- `user_id` (FK -> `users.id`, nullable, null on delete)
- `action` (varchar 80, indexed)
- `entity_type` (varchar 80, nullable)
- `entity_id` (unsignedBigInteger, nullable)
- `description` (varchar 255)
- `ip_address` (varchar 45, nullable)
- `metadata` (json, nullable)
- `timestamps`
