<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\CampaignTemplate;
use App\Models\ConsentLog;
use App\Models\CustomerCard;
use App\Models\HotelRequest;
use App\Models\HotelStay;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\QrCode;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PlanFeatureService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class EnterpriseShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('Refusing to seed showcase demo businesses and hotel stay codes in production.');
        }

        // Backfill opaque public_uuid on existing customer cards
        CustomerCard::withoutGlobalScope('tenant')
            ->whereNull('public_uuid')
            ->get()
            ->each(fn (CustomerCard $card) => $card->update(['public_uuid' => (string) Str::uuid()]));

        $planService = app(PlanFeatureService::class);
        $pro = SubscriptionPlan::where('slug', 'pro')->first();
        $growth = SubscriptionPlan::where('slug', 'growth')->first();

        // Ensure Verve Roasters is published and on Pro plan
        $verve = Tenant::where('slug', 'verve-roasters')->first();
        if ($verve) {
            $verve->update([
                'is_published' => true,
                'is_approved' => true,
                'published_at' => $verve->published_at ?? now()->subDays(15),
                'plan' => 'pro',
            ]);
            if ($pro && $verve->activeSubscription?->plan?->slug !== 'pro') {
                $planService->provisionPlan($verve, $pro, 'monthly', 'active', 'Enterprise upgrade Pro plan');
            }

            if (CampaignTemplate::withoutGlobalScope('tenant')->where('tenant_id', $verve->id)->count() === 0) {
                CampaignTemplate::create([
                    'tenant_id' => $verve->id,
                    'type' => 'birthday',
                    'title' => 'Birthday Espresso On Us',
                    'subject' => 'Happy Birthday from Verve Roasters!',
                    'body_template' => 'Hi {{name}}, enjoy a complimentary pour-over during your birthday week at SoHo or Midtown.',
                    'target_segment' => 'all',
                    'is_active' => true,
                ]);
                CampaignTemplate::create([
                    'tenant_id' => $verve->id,
                    'type' => 'win_back',
                    'title' => 'We Miss You — 30-Day Re-engagement',
                    'subject' => 'Your stamp card is waiting at Verve',
                    'body_template' => 'Hi {{name}}, you are only {{stamps_remaining}} stamps away from a free signature drink.',
                    'target_segment' => 'inactive',
                    'is_active' => true,
                ]);
                CampaignTemplate::create([
                    'tenant_id' => $verve->id,
                    'type' => 'reward_reminder',
                    'title' => 'Unclaimed Reward Reminder',
                    'subject' => 'You have an active reward voucher ready',
                    'body_template' => 'Hi {{name}}, flash your TapLoop QR pass at checkout to redeem your free coffee before expiry.',
                    'target_segment' => 'unused_rewards',
                    'is_active' => true,
                ]);
            }
        }

        // Ensure Lumen Salon is on Growth plan (for cross-tenant scanner test compatibility)
        $lumen = Tenant::where('slug', 'lumen-salon')->first();
        if ($lumen && $growth && $lumen->plan !== 'growth') {
            $planService->provisionPlan($lumen, $growth, 'monthly', 'active', 'Seeded Growth plan workspace');
        }

        // Seed Hotel Tenant: Azure Grand Hotel
        $hotel = Tenant::updateOrCreate(
            ['slug' => 'azure-grand-hotel'],
            [
                'name' => 'Azure Grand Hotel',
                'category' => 'hotel',
                'tagline' => 'Boutique coastal hospitality, in-room dining & verified guest concierge.',
                'description' => 'Tap your room NFC plaque for breakfast hours, high-speed guest Wi-Fi, in-room dining, and stay-verified housekeeping requests.',
                'cover_image_url' => 'https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1200&q=80',
                'primary_color' => '#0C1412',
                'accent_color' => '#059669',
                'support_email' => 'concierge@azuregrand.com',
                'support_phone' => '+91 22 4890 1200',
                'google_review_url' => 'https://g.page/r/azure-grand-demo/review',
                'wifi_ssid' => 'AzureGrand_Guest',
                'wifi_password' => 'CoastalStay2026',
                'wifi_security' => 'WPA2',
                'wifi_note' => 'Available across all suites, lobby lounge, and pool deck.',
                'social_links' => [
                    'instagram' => 'https://instagram.com/azuregrandhotel',
                    'website' => 'https://azuregrand.example.com',
                ],
                'industry_config' => [
                    'breakfast_timings' => '7:00 AM – 10:30 AM (Conservatory Dining Room)',
                    'checkout_time' => '11:00 AM (Dial 9 for late check-out availability)',
                    'reception_phone' => '+91 22 4890 1200',
                    'housekeeping_enabled' => true,
                    'room_service_enabled' => true,
                    'maintenance_enabled' => true,
                    'services_directory' => [
                        ['name' => 'Conservatory Breakfast Buffet', 'hours' => '7:00 AM – 10:30 AM', 'note' => 'Complimentary for suite guests'],
                        ['name' => 'In-Room Dining & Espresso Bar', 'hours' => '24 Hours', 'note' => 'Browse live INR menu below'],
                        ['name' => 'Rooftop Infinity Pool & Spa', 'hours' => '6:30 AM – 10:00 PM', 'note' => 'Level 14 · Towels provided'],
                    ],
                ],
                'experience_config' => [
                    'welcome_message' => 'Welcome to Azure Grand Hotel. Verify your stay code below for room requests.',
                    'button_style' => 'solid',
                    'show_cover' => true,
                    'show_hotel_services' => true,
                    'show_menu' => true,
                    'show_wifi' => true,
                    'show_offers' => false,
                    'show_google_review' => true,
                    'show_feedback' => true,
                    'show_loyalty' => false,
                    'show_socials' => true,
                    'section_order' => ['hotel_services', 'menu', 'wifi', 'reviews', 'feedback', 'socials'],
                ],
                'plan' => 'pro',
                'status' => 'active',
                'is_approved' => true,
                'is_published' => true,
                'published_at' => now()->subDays(6),
                'onboarding_completed_at' => now()->subDays(6),
            ]
        );

        $hotelBranch = Branch::withoutGlobalScope('tenant')->updateOrCreate(
            ['tenant_id' => $hotel->id, 'code' => 'MAIN'],
            [
                'name' => 'Marine Drive Tower',
                'address' => '24 Marine Drive',
                'city' => 'Mumbai',
                'phone' => '+91 22 4890 1200',
                'qr_token' => 'BR-AZURE-MAIN-01',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'priya@azuregrand.com'],
            [
                'tenant_id' => $hotel->id,
                'branch_id' => $hotelBranch->id,
                'name' => 'Priya Kapoor',
                'phone' => '+91 98201 44556',
                'role' => UserRole::BusinessOwner,
                'password' => Hash::make('Password!2026'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        if ($pro && Tenant::find($hotel->id)->activeSubscription === null) {
            $planService->provisionPlan($hotel, $pro, 'yearly', 'active', 'Seeded Hotel Pro workspace');
        }

        $roomTag = QrCode::withoutGlobalScope('tenant')->updateOrCreate(
            ['token' => 'TLNFC-AZURE-R304'],
            [
                'tenant_id' => $hotel->id,
                'branch_id' => $hotelBranch->id,
                'label' => 'Suite 304 Desk Plaque',
                'location_label' => 'Suite 304',
                'type' => 'branch_checkin',
                'tag_type' => 'nfc',
                'tag_uid' => '04:88:1F:5E:2C:90:80',
                'batch_code' => 'HOTEL-2026-01',
                'inventory_status' => 'assigned',
                'scan_count' => 19,
                'is_active' => true,
            ]
        );

        if (MenuCategory::withoutGlobalScope('tenant')->where('tenant_id', $hotel->id)->count() === 0) {
            $inRoom = MenuCategory::create([
                'tenant_id' => $hotel->id,
                'name' => 'In-Room Dining',
                'description' => 'Prepared fresh to order · Delivered in 25–30 minutes.',
                'sort_order' => 1,
                'is_active' => true,
            ]);
            MenuItem::create([
                'tenant_id' => $hotel->id,
                'menu_category_id' => $inRoom->id,
                'name' => 'Malabar Herb Paneer Bowl',
                'description' => 'Chargrilled cottage cheese, coconut-pepper jus, and steamed jeera rice.',
                'price_inr' => 680.00,
                'image_url' => 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=600&q=80',
                'diet_type' => 'veg',
                'is_available' => true,
                'sort_order' => 1,
            ]);
            MenuItem::create([
                'tenant_id' => $hotel->id,
                'menu_category_id' => $inRoom->id,
                'name' => 'Coastal Grilled Sea Bass',
                'description' => 'Pan-seared sea bass, lemon butter caper sauce & charred asparagus.',
                'price_inr' => 1150.00,
                'image_url' => 'https://images.unsplash.com/photo-1467003909585-2f8a72700288?auto=format&fit=crop&w=600&q=80',
                'diet_type' => 'non_veg',
                'is_available' => true,
                'sort_order' => 2,
            ]);
        }

        $stay = HotelStay::withoutGlobalScope('tenant')->updateOrCreate(
            ['tenant_id' => $hotel->id, 'room_number' => '304', 'status' => 'active'],
            [
                'branch_id' => $hotelBranch->id,
                'guest_name' => 'Kabir Malhotra',
                'guest_phone' => '+91 98111 22334',
                'stay_access_code' => 'STAY-304K',
                'check_in_at' => now()->subDay(),
                'check_out_at' => now()->addDays(3),
            ]
        );

        if (HotelRequest::withoutGlobalScope('tenant')->where('tenant_id', $hotel->id)->count() === 0) {
            HotelRequest::create([
                'tenant_id' => $hotel->id,
                'hotel_stay_id' => $stay->id,
                'qr_code_id' => $roomTag->id,
                'room_number' => '304',
                'request_type' => 'housekeeping',
                'title' => 'Extra feather pillows & evening turndown',
                'details' => 'Please deliver two additional pillows after 6 PM.',
                'status' => 'pending',
            ]);
        }

        $chloe = User::where('email', 'chloe@example.com')->first();
        if ($chloe && ConsentLog::where('user_id', $chloe->id)->count() === 0) {
            ConsentLog::create([
                'user_id' => $chloe->id,
                'channel' => 'marketing',
                'action' => 'granted',
                'source' => 'initial_enrollment',
                'created_at' => now()->subDays(5),
            ]);
        }
    }
}
