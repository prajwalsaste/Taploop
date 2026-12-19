<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\CustomerCard;
use App\Models\LoyaltyProgram;
use App\Models\QrCode;
use App\Models\RewardVoucher;
use App\Models\StampTransaction;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('Refusing to seed demo accounts and sample data in production.');
        }

        // 1. Platform Super Admin
        $superAdmin = User::updateOrCreate(
            ['email' => 'admin@taploop.app'],
            [
                'name' => 'Avery Chen',
                'phone' => '+1 415 555 0100',
                'role' => UserRole::SuperAdmin,
                'password' => Hash::make('TapLoopAdmin!2026'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // 2. Tenant 1: Verve Roasters
        $verve = Tenant::updateOrCreate(
            ['slug' => 'verve-roasters'],
            [
                'name' => 'Verve Roasters',
                'category' => 'cafe',
                'tagline' => 'Small-batch single-origin espresso & pastries.',
                'cover_image_url' => 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=1200&q=80',
                'primary_color' => '#0F172A',
                'accent_color' => '#10B981',
                'support_email' => 'hello@ververoasters.com',
                'support_phone' => '+1 212 555 0144',
                'plan' => 'growth',
                'status' => 'active',
                'onboarding_completed_at' => now()->subDays(18),
            ]
        );

        $soho = Branch::updateOrCreate(
            ['tenant_id' => $verve->id, 'code' => 'SOHO'],
            [
                'name' => 'SoHo Flagship',
                'address' => '142 Mercer Street',
                'city' => 'New York, NY',
                'phone' => '+1 212 555 0145',
                'qr_token' => 'BR-VERVE-SOHO-01',
                'is_active' => true,
            ]
        );

        $midtown = Branch::updateOrCreate(
            ['tenant_id' => $verve->id, 'code' => 'MIDT'],
            [
                'name' => 'Midtown Express',
                'address' => '485 Lexington Ave',
                'city' => 'New York, NY',
                'phone' => '+1 212 555 0148',
                'qr_token' => 'BR-VERVE-MIDT-02',
                'is_active' => true,
            ]
        );

        $maya = User::updateOrCreate(
            ['email' => 'maya@ververoasters.com'],
            [
                'tenant_id' => $verve->id,
                'branch_id' => $soho->id,
                'name' => 'Maya Lin',
                'phone' => '+1 212 555 0150',
                'role' => UserRole::BusinessOwner,
                'password' => Hash::make('Password!2026'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $liam = User::updateOrCreate(
            ['email' => 'liam@ververoasters.com'],
            [
                'tenant_id' => $verve->id,
                'branch_id' => $soho->id,
                'name' => 'Liam Patel',
                'phone' => '+1 212 555 0152',
                'role' => UserRole::BranchManager,
                'password' => Hash::make('Password!2026'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $elena = User::updateOrCreate(
            ['email' => 'elena@ververoasters.com'],
            [
                'tenant_id' => $verve->id,
                'branch_id' => $soho->id,
                'name' => 'Elena Gomez',
                'phone' => '+1 212 555 0155',
                'role' => UserRole::Staff,
                'password' => Hash::make('Password!2026'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $verveProgram = LoyaltyProgram::updateOrCreate(
            ['tenant_id' => $verve->id, 'name' => 'Verve Roast Club'],
            [
                'description' => 'Collect 8 stamps on any handcrafted espresso, pour-over, or matcha beverage.',
                'reward_title' => 'Free Signature Espresso or Cold Brew',
                'reward_description' => 'Redeemable at any Verve Roasters counter.',
                'stamps_required' => 8,
                'card_theme' => 'obsidian',
                'stamp_icon' => 'coffee',
                'min_spend_cents' => 0,
                'max_stamps_per_day' => 5,
                'enrollment_qr_token' => 'ENROLL-VERVE-CLUB',
                'is_default' => true,
                'is_active' => true,
            ]
        );

        QrCode::updateOrCreate(
            ['token' => 'TLQR-VERVESOHO01'],
            [
                'tenant_id' => $verve->id,
                'branch_id' => $soho->id,
                'loyalty_program_id' => $verveProgram->id,
                'label' => 'SoHo Counter Standee',
                'type' => 'enrollment',
                'scan_count' => 142,
                'is_active' => true,
                'last_scanned_at' => now()->subHours(2),
            ]
        );

        QrCode::updateOrCreate(
            ['token' => 'TLQR-VERVEMIDT02'],
            [
                'tenant_id' => $verve->id,
                'branch_id' => $midtown->id,
                'loyalty_program_id' => $verveProgram->id,
                'label' => 'Midtown Pickup Window',
                'type' => 'enrollment',
                'scan_count' => 89,
                'is_active' => true,
                'last_scanned_at' => now()->subHours(5),
            ]
        );

        $chloe = User::updateOrCreate(
            ['email' => 'chloe@example.com'],
            [
                'tenant_id' => null,
                'name' => 'Chloe Bennett',
                'phone' => '+1 917 555 0181',
                'role' => UserRole::Customer,
                'password' => Hash::make('Password!2026'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $marcus = User::updateOrCreate(
            ['email' => 'marcus@example.com'],
            [
                'tenant_id' => null,
                'name' => 'Marcus Reed',
                'phone' => '+1 917 555 0184',
                'role' => UserRole::Customer,
                'password' => Hash::make('Password!2026'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $chloeCard = CustomerCard::updateOrCreate(
            ['tenant_id' => $verve->id, 'loyalty_program_id' => $verveProgram->id, 'user_id' => $chloe->id],
            [
                'branch_id' => $soho->id,
                'card_code' => 'TL-VRVE-4092',
                'qr_token' => 'CARD-VERVE-CHLOE-4092',
                'current_stamps' => 6,
                'lifetime_stamps' => 14,
                'rewards_earned' => 1,
                'rewards_redeemed' => 0,
                'status' => 'active',
                'last_stamped_at' => now()->subDays(1),
            ]
        );

        $chloeVoucher = RewardVoucher::updateOrCreate(
            ['voucher_code' => 'RWD-VERV-8801'],
            [
                'tenant_id' => $verve->id,
                'customer_card_id' => $chloeCard->id,
                'loyalty_program_id' => $verveProgram->id,
                'user_id' => $chloe->id,
                'qr_token' => 'VCHR-VERVE-8801-DEMO',
                'reward_title' => $verveProgram->reward_title,
                'status' => 'available',
                'issued_at' => now()->subDays(3),
                'expires_at' => now()->addMonths(6),
            ]
        );

        $marcusCard = CustomerCard::updateOrCreate(
            ['tenant_id' => $verve->id, 'loyalty_program_id' => $verveProgram->id, 'user_id' => $marcus->id],
            [
                'branch_id' => $midtown->id,
                'card_code' => 'TL-VRVE-7120',
                'qr_token' => 'CARD-VERVE-MARCUS-7120',
                'current_stamps' => 3,
                'lifetime_stamps' => 11,
                'rewards_earned' => 1,
                'rewards_redeemed' => 1,
                'status' => 'active',
                'last_stamped_at' => now()->subHours(6),
            ]
        );

        if (StampTransaction::withoutGlobalScope('tenant')->where('tenant_id', $verve->id)->count() === 0) {
            foreach (range(6, 1) as $daysAgo) {
                StampTransaction::create([
                    'tenant_id' => $verve->id,
                    'customer_card_id' => $chloeCard->id,
                    'branch_id' => $daysAgo % 2 === 0 ? $soho->id : $midtown->id,
                    'staff_user_id' => $elena->id,
                    'type' => 'stamp_earned',
                    'stamps_delta' => 1,
                    'balance_after' => 7 - $daysAgo,
                    'purchase_amount_cents' => 650,
                    'note' => 'Iced Oat Cortado',
                    'created_at' => now()->subDays($daysAgo),
                    'updated_at' => now()->subDays($daysAgo),
                ]);
            }

            StampTransaction::create([
                'tenant_id' => $verve->id,
                'customer_card_id' => $chloeCard->id,
                'branch_id' => $soho->id,
                'staff_user_id' => $elena->id,
                'reward_voucher_id' => $chloeVoucher->id,
                'type' => 'reward_unlocked',
                'stamps_delta' => 0,
                'balance_after' => 6,
                'note' => 'Unlocked Free Signature Espresso or Cold Brew',
                'created_at' => now()->subDays(3),
                'updated_at' => now()->subDays(3),
            ]);

            foreach (range(4, 0) as $daysAgo) {
                StampTransaction::create([
                    'tenant_id' => $verve->id,
                    'customer_card_id' => $marcusCard->id,
                    'branch_id' => $midtown->id,
                    'staff_user_id' => $liam->id,
                    'type' => 'stamp_earned',
                    'stamps_delta' => 1,
                    'balance_after' => max(1, 3 - $daysAgo),
                    'purchase_amount_cents' => 580,
                    'note' => 'Single Origin Pour Over',
                    'created_at' => now()->subDays($daysAgo),
                    'updated_at' => now()->subDays($daysAgo),
                ]);
            }
        }

        // 3. Tenant 2: Lumen Botanical Salon (for strict tenant isolation verification)
        $lumen = Tenant::updateOrCreate(
            ['slug' => 'lumen-salon'],
            [
                'name' => 'Lumen Botanical Salon',
                'category' => 'salon',
                'tagline' => 'Organic hair care, scalp therapy & botanical styling.',
                'cover_image_url' => 'https://images.unsplash.com/photo-1560066984-138dadb4c035?auto=format&fit=crop&w=1200&q=80',
                'primary_color' => '#3B0764',
                'accent_color' => '#F43F5E',
                'support_email' => 'concierge@lumensalon.com',
                'support_phone' => '+1 310 555 0190',
                'plan' => 'starter',
                'status' => 'active',
                'onboarding_completed_at' => now()->subDays(10),
            ]
        );

        $lumenBranch = Branch::updateOrCreate(
            ['tenant_id' => $lumen->id, 'code' => 'WEST'],
            [
                'name' => 'Atelier West',
                'address' => '812 Abbot Kinney Blvd',
                'city' => 'Venice, CA',
                'phone' => '+1 310 555 0191',
                'qr_token' => 'BR-LUMEN-WEST-01',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'nadia@lumensalon.com'],
            [
                'tenant_id' => $lumen->id,
                'branch_id' => $lumenBranch->id,
                'name' => 'Nadia Brooks',
                'phone' => '+1 310 555 0192',
                'role' => UserRole::BusinessOwner,
                'password' => Hash::make('Password!2026'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $devon = User::updateOrCreate(
            ['email' => 'devon@lumensalon.com'],
            [
                'tenant_id' => $lumen->id,
                'branch_id' => $lumenBranch->id,
                'name' => 'Devon Brooks',
                'phone' => '+1 310 555 0194',
                'role' => UserRole::Staff,
                'password' => Hash::make('Password!2026'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $lumenProgram = LoyaltyProgram::updateOrCreate(
            ['tenant_id' => $lumen->id, 'name' => 'Lumen Glow Pass'],
            [
                'description' => 'Earn 1 stamp per salon visit or botanical treatment.',
                'reward_title' => 'Complimentary Botanical Scalp Ritual',
                'reward_description' => '30-minute aromatic treatment with any booking.',
                'stamps_required' => 6,
                'card_theme' => 'rose',
                'stamp_icon' => 'sparkles',
                'min_spend_cents' => 0,
                'max_stamps_per_day' => 2,
                'enrollment_qr_token' => 'ENROLL-LUMEN-GLOW',
                'is_default' => true,
                'is_active' => true,
            ]
        );

        QrCode::updateOrCreate(
            ['token' => 'TLQR-LUMENWEST01'],
            [
                'tenant_id' => $lumen->id,
                'branch_id' => $lumenBranch->id,
                'loyalty_program_id' => $lumenProgram->id,
                'label' => 'Reception Desk Acrylic',
                'type' => 'enrollment',
                'scan_count' => 64,
                'is_active' => true,
                'last_scanned_at' => now()->subDays(1),
            ]
        );

        $sienna = User::updateOrCreate(
            ['email' => 'sienna@example.com'],
            [
                'tenant_id' => null,
                'name' => 'Sienna Cruz',
                'phone' => '+1 310 555 0198',
                'role' => UserRole::Customer,
                'password' => Hash::make('Password!2026'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $siennaCard = CustomerCard::updateOrCreate(
            ['tenant_id' => $lumen->id, 'loyalty_program_id' => $lumenProgram->id, 'user_id' => $sienna->id],
            [
                'branch_id' => $lumenBranch->id,
                'card_code' => 'TL-LUMN-3055',
                'qr_token' => 'CARD-LUMEN-SIENNA-3055',
                'current_stamps' => 4,
                'lifetime_stamps' => 4,
                'rewards_earned' => 0,
                'rewards_redeemed' => 0,
                'status' => 'active',
                'last_stamped_at' => now()->subDays(2),
            ]
        );

        if (StampTransaction::withoutGlobalScope('tenant')->where('tenant_id', $lumen->id)->count() === 0) {
            StampTransaction::create([
                'tenant_id' => $lumen->id,
                'customer_card_id' => $siennaCard->id,
                'branch_id' => $lumenBranch->id,
                'staff_user_id' => $devon->id,
                'type' => 'stamp_earned',
                'stamps_delta' => 1,
                'balance_after' => 4,
                'purchase_amount_cents' => 9500,
                'note' => 'Botanical Gloss & Trim',
                'created_at' => now()->subDays(2),
                'updated_at' => now()->subDays(2),
            ]);
        }

        if (AuditLog::count() === 0) {
            AuditLog::record('platform.seeded', 'Initial multi-tenant demo dataset provisioned', null, $superAdmin->id);
            AuditLog::record('tenant.created', 'Verve Roasters activated on Pro plan', $verve->id, $maya->id);
            AuditLog::record('tenant.created', 'Lumen Botanical Salon activated on Starter plan', $lumen->id, $superAdmin->id);
        }

        $this->call([
            CommercialPlatformSeeder::class,
            EnterpriseShowcaseSeeder::class,
        ]);
    }
}
