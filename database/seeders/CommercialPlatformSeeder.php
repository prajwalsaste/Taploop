<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BusinessOffer;
use App\Models\Feedback;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\PlatformSetting;
use App\Models\QrCode;
use App\Models\SubscriptionPlan;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Services\PlanFeatureService;
use Illuminate\Database\Seeder;

class CommercialPlatformSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Configurable Subscription Plans (INR)
        $starter = SubscriptionPlan::updateOrCreate(
            ['slug' => 'starter'],
            [
                'name' => 'Starter',
                'tagline' => 'Digital storefront, QR/NFC tags, digital menu & guest feedback.',
                'monthly_price_inr' => 999,
                'yearly_price_inr' => 9990,
                'trial_days' => 14,
                'max_branches' => 1,
                'max_staff' => 2,
                'sort_order' => 1,
                'is_active' => true,
                'features' => [
                    'digital_page' => true,
                    'qr_tags' => true,
                    'digital_menu' => true,
                    'reviews_feedback' => true,
                    'digital_loyalty' => false,
                    'customer_crm' => false,
                    'staff_access' => false,
                    'advanced_analytics' => false,
                    'future_automation' => false,
                ],
            ]
        );

        $growth = SubscriptionPlan::updateOrCreate(
            ['slug' => 'growth'],
            [
                'name' => 'Growth',
                'tagline' => 'Full digital loyalty cards, customer CRM & staff counter scanner.',
                'monthly_price_inr' => 2499,
                'yearly_price_inr' => 24990,
                'trial_days' => 14,
                'max_branches' => 5,
                'max_staff' => 15,
                'sort_order' => 2,
                'is_active' => true,
                'features' => [
                    'digital_page' => true,
                    'qr_tags' => true,
                    'digital_menu' => true,
                    'reviews_feedback' => true,
                    'digital_loyalty' => true,
                    'customer_crm' => true,
                    'staff_access' => true,
                    'advanced_analytics' => false,
                    'future_automation' => false,
                ],
            ]
        );

        $pro = SubscriptionPlan::updateOrCreate(
            ['slug' => 'pro'],
            [
                'name' => 'Pro',
                'tagline' => 'Multi-branch scale, cohort retention analytics & future automations.',
                'monthly_price_inr' => 4999,
                'yearly_price_inr' => 49990,
                'trial_days' => 14,
                'max_branches' => 25,
                'max_staff' => 100,
                'sort_order' => 3,
                'is_active' => true,
                'features' => [
                    'digital_page' => true,
                    'qr_tags' => true,
                    'digital_menu' => true,
                    'reviews_feedback' => true,
                    'digital_loyalty' => true,
                    'customer_crm' => true,
                    'staff_access' => true,
                    'advanced_analytics' => true,
                    'future_automation' => true,
                ],
            ]
        );

        // 2. Platform Settings
        PlatformSetting::updateOrCreate(['key' => 'platform_name'], ['value' => 'TapLoop SaaS', 'group' => 'general']);
        PlatformSetting::updateOrCreate(['key' => 'support_email'], ['value' => 'support@taploop.app', 'group' => 'general']);
        PlatformSetting::updateOrCreate(['key' => 'default_currency'], ['value' => 'INR', 'group' => 'billing']);
        PlatformSetting::updateOrCreate(['key' => 'auto_approve_businesses'], ['value' => '1', 'group' => 'governance']);
        PlatformSetting::updateOrCreate(['key' => 'razorpay_mode'], ['value' => 'disabled', 'group' => 'billing']);

        $planService = app(PlanFeatureService::class);

        // 3. Enrich Verve Roasters (Pro plan)
        $verve = Tenant::where('slug', 'verve-roasters')->first();
        if ($verve) {
            $verve->update([
                'is_approved' => true,
                'is_published' => true,
                'winter_theme_enabled' => true,
                'published_at' => $verve->published_at ?? now()->subDays(15),
                'description' => 'Specialty single-origin coffee bar, cold-fermented brews, and warm sourdough viennoiserie roasted fresh every morning.',
                'google_review_url' => 'https://g.page/r/verve-roasters-demo/review',
                'wifi_ssid' => 'Verve_Guest_5G',
                'wifi_password' => 'RoastFresh2026',
                'wifi_security' => 'WPA2',
                'wifi_note' => 'Complimentary 2-hour high-speed Wi-Fi for dine-in guests.',
                'social_links' => [
                    'instagram' => 'https://instagram.com/ververoasters',
                    'facebook' => 'https://facebook.com/ververoasters',
                    'website' => 'https://ververoasters.example.com',
                ],
                'experience_config' => [
                    'show_cover' => true,
                    'show_loyalty' => true,
                    'show_offers' => true,
                    'show_menu' => true,
                    'show_wifi' => true,
                    'show_google_review' => true,
                    'show_feedback' => true,
                    'show_socials' => true,
                    'section_order' => ['loyalty', 'offers', 'menu', 'wifi', 'reviews', 'feedback', 'socials'],
                ],
            ]);

            if (TenantSubscription::withoutGlobalScope('tenant')->where('tenant_id', $verve->id)->count() === 0) {
                $planService->provisionPlan($verve, $pro, 'monthly', 'active', 'Seeded Pro commercial workspace');
            }

            // Enrich existing QR codes with NFC/location metadata + add Table NFC tag
            QrCode::withoutGlobalScope('tenant')->where('token', 'TLQR-VERVESOHO01')->update([
                'tag_type' => 'hybrid',
                'location_label' => 'Espresso Counter 1',
                'batch_code' => 'BATCH-2026-01',
                'inventory_status' => 'assigned',
            ]);

            $soho = Branch::withoutGlobalScope('tenant')->where('tenant_id', $verve->id)->where('code', 'SOHO')->first();
            $midtown = Branch::withoutGlobalScope('tenant')->where('tenant_id', $verve->id)->where('code', 'MIDT')->first();

            QrCode::withoutGlobalScope('tenant')->updateOrCreate(
                ['token' => 'TLNFC-VERVE-T04'],
                [
                    'tenant_id' => $verve->id,
                    'branch_id' => $soho?->id,
                    'loyalty_program_id' => $verve->loyaltyPrograms()->withoutGlobalScope('tenant')->value('id'),
                    'label' => 'Table 04 NFC Puck',
                    'location_label' => 'Table 04 — Window Booth',
                    'type' => 'branch_checkin',
                    'tag_type' => 'nfc',
                    'tag_uid' => '04:A1:7C:22:9F:10:80',
                    'batch_code' => 'NFC-2026-A',
                    'inventory_status' => 'assigned',
                    'scan_count' => 54,
                    'is_active' => true,
                    'last_scanned_at' => now()->subHours(3),
                ]
            );

            // Seed Verve Menu Categories & INR Items
            if (MenuCategory::withoutGlobalScope('tenant')->where('tenant_id', $verve->id)->count() === 0) {
                $espressoCat = MenuCategory::create([
                    'tenant_id' => $verve->id,
                    'name' => 'Signature Espresso & Pour-Overs',
                    'description' => 'Dialed-in daily using washed & anaerobic single-origin lots.',
                    'sort_order' => 1,
                    'is_active' => true,
                ]);
                $bakeryCat = MenuCategory::create([
                    'tenant_id' => $verve->id,
                    'name' => 'Artisan Bakes & Savory',
                    'description' => 'Stone-milled sourdough pastries baked in small batches.',
                    'sort_order' => 2,
                    'is_active' => true,
                ]);

                MenuItem::create([
                    'tenant_id' => $verve->id,
                    'menu_category_id' => $espressoCat->id,
                    'name' => 'Iced Oat Cortado',
                    'description' => 'Double ristretto pulled over barista oat milk & sea-salt caramel.',
                    'price_inr' => 290.00,
                    'image_url' => 'https://images.unsplash.com/photo-1517701550927-30cf4ba1dba5?auto=format&fit=crop&w=600&q=80',
                    'diet_type' => 'vegan',
                    'is_available' => true,
                    'is_featured' => true,
                    'sort_order' => 1,
                ]);
                MenuItem::create([
                    'tenant_id' => $verve->id,
                    'menu_category_id' => $espressoCat->id,
                    'name' => 'Chikmagalur V60 Pour Over',
                    'description' => 'Notes of dark cacao, blood orange, and toasted hazelnut.',
                    'price_inr' => 240.00,
                    'image_url' => 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=600&q=80',
                    'diet_type' => 'veg',
                    'is_available' => true,
                    'is_featured' => true,
                    'sort_order' => 2,
                ]);
                MenuItem::create([
                    'tenant_id' => $verve->id,
                    'menu_category_id' => $espressoCat->id,
                    'name' => 'Ceremonial Uji Matcha Latte',
                    'description' => 'First-harvest Uji matcha whisked to order with chilled milk.',
                    'price_inr' => 340.00,
                    'image_url' => 'https://images.unsplash.com/photo-1515823064-d6e0c04616a7?auto=format&fit=crop&w=600&q=80',
                    'diet_type' => 'veg',
                    'is_available' => true,
                    'sort_order' => 3,
                ]);
                MenuItem::create([
                    'tenant_id' => $verve->id,
                    'menu_category_id' => $bakeryCat->id,
                    'name' => 'Pistachio Almond Croissant',
                    'description' => 'Twice-baked butter laminated croissant filled with roasted pistachio frangipane.',
                    'price_inr' => 260.00,
                    'image_url' => 'https://images.unsplash.com/photo-1555507036-ab1f4038808a?auto=format&fit=crop&w=600&q=80',
                    'diet_type' => 'veg',
                    'is_available' => true,
                    'is_featured' => true,
                    'sort_order' => 1,
                ]);
                MenuItem::create([
                    'tenant_id' => $verve->id,
                    'menu_category_id' => $bakeryCat->id,
                    'name' => 'Smoked Chicken & Pesto Focaccia',
                    'description' => 'House rosemary focaccia, roasted chicken breast, basil pesto & aged cheddar.',
                    'price_inr' => 380.00,
                    'image_url' => 'https://images.unsplash.com/photo-1528735602780-2552fd46c7af?auto=format&fit=crop&w=600&q=80',
                    'diet_type' => 'non_veg',
                    'is_available' => true,
                    'sort_order' => 2,
                ]);
            }

            // Seed Offers
            if (BusinessOffer::withoutGlobalScope('tenant')->where('tenant_id', $verve->id)->count() === 0) {
                BusinessOffer::create([
                    'tenant_id' => $verve->id,
                    'title' => 'Morning Pair: Croissant + Flat White at ₹449',
                    'description' => 'Available weekdays from 8:00 AM to 11:30 AM at SoHo & Midtown.',
                    'badge_text' => 'WEEKDAY COMBO',
                    'valid_until' => now()->addMonths(2),
                    'is_active' => true,
                ]);
                BusinessOffer::create([
                    'tenant_id' => $verve->id,
                    'title' => 'Bring Your KeepCup — ₹30 Off Every Brew',
                    'description' => 'Valid on all hot and iced espresso drinks.',
                    'badge_text' => 'ECO PERK',
                    'is_active' => true,
                ]);
            }

            // Seed Private Feedbacks
            if (Feedback::withoutGlobalScope('tenant')->where('tenant_id', $verve->id)->count() === 0) {
                $chloe = User::where('email', 'chloe@example.com')->first();
                Feedback::create([
                    'tenant_id' => $verve->id,
                    'branch_id' => $soho?->id,
                    'user_id' => $chloe?->id,
                    'customer_name' => 'Chloe Bennett',
                    'rating' => 5,
                    'comment' => 'The Iced Oat Cortado was super balanced and the counter QR scan took two seconds!',
                    'is_anonymous' => false,
                    'status' => 'reviewed',
                    'staff_reply' => 'Thank you Chloe! See you soon for your free drink.',
                ]);
                Feedback::create([
                    'tenant_id' => $verve->id,
                    'branch_id' => $midtown?->id,
                    'customer_name' => null,
                    'rating' => 4,
                    'comment' => 'Great pour-over selection. Would love a few more power outlets near the window bench.',
                    'is_anonymous' => true,
                    'status' => 'new',
                ]);
            }

            // Seed Support Ticket
            if (SupportTicket::withoutGlobalScope('tenant')->where('tenant_id', $verve->id)->count() === 0) {
                $maya = User::where('email', 'maya@ververoasters.com')->first();
                if ($maya) {
                    SupportTicket::create([
                        'tenant_id' => $verve->id,
                        'user_id' => $maya->id,
                        'subject' => 'Request 10 additional table NFC pucks for Midtown patio',
                        'message' => 'We are expanding outdoor seating next week and need 10 more pre-encoded NFC pucks.',
                        'priority' => 'normal',
                        'status' => 'open',
                    ]);
                }
            }
        }

        // 4. Enrich Lumen Botanical Salon (Starter plan)
        $lumen = Tenant::where('slug', 'lumen-salon')->first();
        if ($lumen) {
            $lumen->update([
                'is_approved' => true,
                'is_published' => true,
                'published_at' => $lumen->published_at ?? now()->subDays(10),
                'description' => 'Botanical hair sanctuary specializing in holistic scalp rituals, glossing, and precision styling.',
                'google_review_url' => 'https://g.page/r/lumen-salon-demo/review',
                'wifi_ssid' => 'Lumen_Sanctuary',
                'wifi_password' => 'BotanicalGlow',
                'wifi_security' => 'WPA2',
                'social_links' => [
                    'instagram' => 'https://instagram.com/lumenbotanical',
                ],
                'experience_config' => [
                    'show_cover' => true,
                    'show_loyalty' => true,
                    'show_offers' => true,
                    'show_menu' => true,
                    'show_wifi' => true,
                    'show_google_review' => true,
                    'show_feedback' => true,
                    'show_socials' => true,
                    'section_order' => ['menu', 'offers', 'wifi', 'reviews', 'feedback', 'loyalty', 'socials'],
                ],
            ]);

            if (TenantSubscription::withoutGlobalScope('tenant')->where('tenant_id', $lumen->id)->count() === 0) {
                $planService->provisionPlan($lumen, $growth, 'monthly', 'active', 'Seeded Growth plan tenant');
            }

            if (MenuCategory::withoutGlobalScope('tenant')->where('tenant_id', $lumen->id)->count() === 0) {
                $rituals = MenuCategory::create([
                    'tenant_id' => $lumen->id,
                    'name' => 'Scalp & Hair Rituals',
                    'sort_order' => 1,
                    'is_active' => true,
                ]);
                MenuItem::create([
                    'tenant_id' => $lumen->id,
                    'menu_category_id' => $rituals->id,
                    'name' => 'Rosemary Steam Scalp Therapy',
                    'description' => '45-minute micro-mist detoxification and acupressure massage.',
                    'price_inr' => 1850.00,
                    'image_url' => 'https://images.unsplash.com/photo-1522337360788-8b13dee7a37e?auto=format&fit=crop&w=600&q=80',
                    'diet_type' => 'vegan',
                    'is_available' => true,
                    'is_featured' => true,
                    'sort_order' => 1,
                ]);
            }
        }

        // 5. Tenant 3: Kiko Matcha Bar (Starter Plan — demonstrates Starter feature gating)
        $kiko = Tenant::updateOrCreate(
            ['slug' => 'kiko-matcha'],
            [
                'name' => 'Kiko Matcha Bar',
                'category' => 'cafe',
                'tagline' => 'Stone-ground Uji matcha & wagashi sweets.',
                'description' => 'Ceremonial-grade matcha whisked fresh with house-made oat milk and artisanal Japanese sweets.',
                'cover_image_url' => 'https://images.unsplash.com/photo-1515823064-d6e0c04616a7?auto=format&fit=crop&w=1200&q=80',
                'primary_color' => '#065F46',
                'accent_color' => '#10B981',
                'support_email' => 'hello@kikomatcha.com',
                'wifi_ssid' => 'Kiko_Matcha_Guest',
                'wifi_password' => 'UjiGreen2026',
                'wifi_security' => 'WPA2',
                'google_review_url' => 'https://g.page/r/kiko-matcha-demo/review',
                'plan' => 'starter',
                'status' => 'active',
                'is_approved' => true,
                'is_published' => true,
                'published_at' => now()->subDays(4),
                'onboarding_completed_at' => now()->subDays(4),
            ]
        );

        $kikoBranch = Branch::withoutGlobalScope('tenant')->updateOrCreate(
            ['tenant_id' => $kiko->id, 'code' => 'INDN'],
            [
                'name' => 'Indiranagar Studio',
                'address' => '100 Feet Road, HAL 2nd Stage',
                'city' => 'Bengaluru',
                'qr_token' => 'BR-KIKO-INDN-01',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'kenji@kikomatcha.com'],
            [
                'tenant_id' => $kiko->id,
                'branch_id' => $kikoBranch->id,
                'name' => 'Kenji Sato',
                'phone' => '+91 98450 11223',
                'role' => \App\Enums\UserRole::BusinessOwner,
                'password' => \Illuminate\Support\Facades\Hash::make('Password!2026'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        if (TenantSubscription::withoutGlobalScope('tenant')->where('tenant_id', $kiko->id)->count() === 0) {
            $planService->provisionPlan($kiko, $starter, 'monthly', 'active', 'Seeded Starter plan storefront');
        }

        QrCode::withoutGlobalScope('tenant')->updateOrCreate(
            ['token' => 'TLQR-KIKO-01'],
            [
                'tenant_id' => $kiko->id,
                'branch_id' => $kikoBranch->id,
                'label' => 'Main Counter Standee',
                'location_label' => 'Matcha Bar',
                'type' => 'branch_checkin',
                'tag_type' => 'qr',
                'scan_count' => 28,
                'is_active' => true,
            ]
        );

        if (MenuCategory::withoutGlobalScope('tenant')->where('tenant_id', $kiko->id)->count() === 0) {
            $kikoCat = MenuCategory::create([
                'tenant_id' => $kiko->id,
                'name' => 'Matcha & Teas',
                'sort_order' => 1,
                'is_active' => true,
            ]);
            MenuItem::create([
                'tenant_id' => $kiko->id,
                'menu_category_id' => $kikoCat->id,
                'name' => 'Cloud Iced Matcha',
                'description' => 'Ceremonial grade matcha topped with vanilla cold foam.',
                'price_inr' => 320.00,
                'image_url' => 'https://images.unsplash.com/photo-1515823064-d6e0c04616a7?auto=format&fit=crop&w=600&q=80',
                'diet_type' => 'veg',
                'is_available' => true,
                'sort_order' => 1,
            ]);
        }
    }
}
