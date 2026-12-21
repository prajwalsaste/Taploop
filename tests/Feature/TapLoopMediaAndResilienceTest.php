<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\HotelRequest;
use App\Models\HotelStay;
use App\Models\LoyaltyProgram;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\QrCode;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Notifications\TapLoopNotification;
use App\Services\MediaImageService;
use App\Services\PlanFeatureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TapLoopMediaAndResilienceTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        return User::create([
            'name' => 'Platform Admin',
            'email' => 'admin-qa@taploop.test',
            'role' => UserRole::SuperAdmin,
            'password' => Hash::make('AdminSecret99!'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_admin_onboarding_idempotency_key_prevents_duplicate_business_creation(): void
    {
        $admin = $this->createSuperAdmin();
        PlanFeatureService::ensureDefaultPlans();
        $starter = SubscriptionPlan::where('slug', 'starter')->firstOrFail();

        $idemKey = (string) Str::uuid();
        $payload = [
            'idempotency_key' => $idemKey,
            'name' => 'Kaveri Roastery',
            'category' => 'cafe',
            'owner_name' => 'Neha Rao',
            'owner_email' => 'neha@kaveriroastery.in',
            'branch_name' => 'Indiranagar',
            'subscription_plan_id' => $starter->id,
            'subscription_mode' => 'trial',
            'workspace_status' => 'trial',
        ];

        $first = $this->actingAs($admin)->post(route('admin.businesses.store'), $payload);
        $tenant = Tenant::where('slug', 'kaveri-roastery')->firstOrFail();
        $first->assertRedirect(route('admin.businesses.show', ['tenant' => $tenant->id, 'tab' => 'overview']));

        // Duplicate double-submit with identical idempotency key must not create another tenant or fail on unique slug
        $second = $this->actingAs($admin)->post(route('admin.businesses.store'), $payload);
        $second->assertRedirect(route('admin.businesses.show', ['tenant' => $tenant->id, 'tab' => 'overview']));

        $this->assertSame(1, Tenant::where('idempotency_key', $idemKey)->count());
        $this->assertSame(1, Branch::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->count());
        $this->assertSame(1, TenantSubscription::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->count());
    }

    public function test_media_image_service_compresses_webp_generates_thumbnails_and_isolates_tenants(): void
    {
        Storage::fake('public');
        $service = app(MediaImageService::class);

        $file = UploadedFile::fake()->image('dish.jpg', 1800, 1200);
        $url = $service->store($file, 'tenants/11/menu', 'menu');

        $this->assertStringStartsWith('/storage/tenants/11/menu/', $url);
        $rel = ltrim(substr($url, strlen('/storage/')), '/');
        Storage::disk('public')->assertExists($rel);

        if (function_exists('imagewebp')) {
            $this->assertStringEndsWith('.webp', $rel);
            $dot = strrpos($rel, '.');
            $thumbRel = substr($rel, 0, $dot) . '-thumb' . substr($rel, $dot);
            Storage::disk('public')->assertExists($thumbRel);
        }

        $info = @getimagesizefromstring(Storage::disk('public')->get($rel));
        $this->assertIsArray($info);
        $this->assertLessThanOrEqual(1000, $info[0]);
        $this->assertLessThanOrEqual(1000, $info[1]);

        // Cross-tenant deletion must be refused when tenant scope differs
        $otherFile = UploadedFile::fake()->image('hotel.jpg', 900, 600);
        $otherUrl = $service->store($otherFile, 'tenants/12/branding', 'cover');
        $otherRel = ltrim(substr($otherUrl, strlen('/storage/')), '/');

        $service->deleteIfOwnedLocal($otherUrl, scopedTenantId: 11);
        Storage::disk('public')->assertExists($otherRel);

        $service->deleteIfOwnedLocal($otherUrl, scopedTenantId: 12);
        Storage::disk('public')->assertMissing($otherRel);

        // Corrupted image bytes rejected with validation error
        $corrupt = UploadedFile::fake()->createWithContent('fake.jpg', 'not-an-image-binary-stream');
        $this->expectException(ValidationException::class);
        $service->store($corrupt, 'tenants/11/menu', 'menu');
    }

    public function test_password_reset_flow_updates_password_and_invalidates_token(): void
    {
        Notification::fake();

        $tenant = Tenant::create([
            'name' => 'Roast & Hearth',
            'slug' => 'roast-hearth',
            'category' => 'cafe',
            'status' => 'active',
            'is_approved' => true,
            'is_published' => true,
        ]);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Vikram Joshi',
            'email' => 'vikram@roasthearth.in',
            'role' => UserRole::BusinessOwner,
            'password' => Hash::make('OldPassword123!'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->post(route('password.email'), ['email' => 'VIKRAM@ROASTHEARTH.IN'])
            ->assertSessionHas('status');

        $resetUrl = null;
        Notification::assertSentTo($user, TapLoopNotification::class, function (TapLoopNotification $notification) use (&$resetUrl) {
            $resetUrl = $notification->actionUrl;

            return $notification->category === 'password_reset';
        });

        $this->assertNotEmpty($resetUrl);
        $parsedPath = parse_url((string) $resetUrl, PHP_URL_PATH);
        $token = basename((string) $parsedPath);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Choose a new password');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewSecurePass2026!',
            'password_confirmation' => 'NewSecurePass2026!',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewSecurePass2026!', $user->fresh()->password));

        // Token cannot be replayed
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'AnotherPass2026!',
            'password_confirmation' => 'AnotherPass2026!',
        ])->assertSessionHasErrors('email');
    }

    public function test_merchant_dashboard_checklist_menu_variations_and_hotel_accepted_status(): void
    {
        Storage::fake('public');
        PlanFeatureService::ensureDefaultPlans();
        $pro = SubscriptionPlan::where('slug', 'pro')->firstOrFail();

        $tenant = Tenant::create([
            'name' => 'Deccan Heritage Hotel',
            'slug' => 'deccan-heritage',
            'category' => 'hotel',
            'status' => 'active',
            'is_approved' => true,
            'is_published' => true,
            'plan' => 'pro',
        ]);

        TenantSubscription::create([
            'tenant_id' => $tenant->id,
            'subscription_plan_id' => $pro->id,
            'plan_code' => 'pro',
            'billing_cycle' => 'monthly',
            'amount_inr' => $pro->monthly_price_inr,
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ]);

        $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Palace Wing', 'code' => 'PAL']);
        $owner = User::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'name' => 'Meera Deshmukh',
            'email' => 'meera@deccanheritage.in',
            'role' => UserRole::BusinessOwner,
            'password' => Hash::make('HotelOwner99!'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        LoyaltyProgram::create([
            'tenant_id' => $tenant->id,
            'name' => 'Heritage Circle',
            'program_type' => 'stamps',
            'stamps_required' => 5,
            'reward_title' => 'Complimentary Suite Upgrade',
            'is_default' => true,
            'is_active' => true,
            'enrollment_qr_token' => 'ENROLLDECCAN01',
        ]);

        $this->actingAs($owner)
            ->get(route('merchant.dashboard'))
            ->assertOk()
            ->assertSee('Launch Checklist')
            ->assertSee('Quick Actions')
            ->assertSee('Preview Storefront');

        // Category photo & menu item with variations
        $this->actingAs($owner)->post(route('merchant.menu.categories.store'), [
            'name' => 'All-Day Dining',
            'sort_order' => 1,
            'image_file' => UploadedFile::fake()->image('cat.jpg', 900, 600),
        ])->assertRedirect();

        $category = MenuCategory::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertStringStartsWith('/storage/tenants/' . $tenant->id . '/categories/', (string) $category->image_url);

        $this->actingAs($owner)->post(route('merchant.menu.items.store'), [
            'menu_category_id' => $category->id,
            'name' => 'Filter Kaapi Service',
            'price_inr' => 220,
            'diet_type' => 'veg',
            'description' => 'Single-estate Chikmagalur brew',
            'variations_text' => "Single Carafe: 220\nPot for Two: 380",
            'image_file' => UploadedFile::fake()->image('kaapi.jpg', 800, 800),
        ])->assertRedirect();

        $item = MenuItem::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertCount(2, $item->variations);

        // Hotel gallery upload & accepted request transition
        $this->actingAs($owner)->put(route('merchant.experience.update'), [
            'theme_preset' => 'hotel_signature',
            'typography' => 'cormorant',
            'primary_color' => '#123C32',
            'accent_color' => '#C58A43',
            'show_hotel_services' => '1',
            'show_menu' => '1',
            'show_loyalty' => '1',
            'show_wifi' => '1',
            'show_feedback' => '1',
            'hotel_gallery_files' => [
                UploadedFile::fake()->image('suite1.jpg', 1400, 900),
                UploadedFile::fake()->image('suite2.jpg', 1400, 900),
            ],
        ])->assertRedirect();

        $this->actingAs($owner)->put(route('merchant.hotel.config'), [
            'breakfast_timings' => '7:00 AM – 10:30 AM',
            'checkin_time' => '2:00 PM',
            'checkout_time' => '11:30 AM',
            'reception_phone' => '+91 20 6600 9900',
            'emergency_contact' => 'Dial 9',
            'housekeeping_enabled' => '1',
            'room_service_enabled' => '1',
            'maintenance_enabled' => '1',
            'facilities_text' => "Heated Infinity Pool\nAirport Chauffeur Desk",
        ])->assertRedirect();

        $stay = HotelStay::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'room_number' => '404',
            'guest_name' => 'Aarav Rao',
            'stay_access_code' => 'STAY404A',
            'stay_token' => 'TOK404A',
            'check_in_at' => now()->subDay(),
            'check_out_at' => now()->addDays(2),
            'status' => 'active',
        ]);

        $hotelRequest = HotelRequest::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'hotel_stay_id' => $stay->id,
            'room_number' => '404',
            'guest_name' => 'Aarav Rao',
            'request_type' => 'housekeeping',
            'title' => 'Extra feather pillows',
            'status' => 'pending',
        ]);

        $this->actingAs($owner)->patch(route('merchant.hotel.requests.update', $hotelRequest), [
            'status' => 'accepted',
            'staff_notes' => 'Dispatched with floor supervisor',
        ])->assertRedirect();

        $this->assertSame('accepted', $hotelRequest->fresh()->status);

        $this->get(route('public.business', ['slug' => 'deccan-heritage']))
            ->assertOk()
            ->assertSee('Filter Kaapi Service')
            ->assertSee('Pot for Two')
            ->assertSee('Heated Infinity Pool');
    }

    public function test_customer_storefront_renders_all_four_theme_presets_cleanly(): void
    {
        $tenant = Tenant::create([
            'name' => 'Signature Bistro',
            'slug' => 'signature-bistro',
            'category' => 'cafe',
            'status' => 'active',
            'is_approved' => true,
            'is_published' => true,
        ]);

        foreach (array_keys(Tenant::themePresets()) as $preset) {
            $tenant->update(['experience_config' => ['theme_preset' => $preset]]);
            $this->get(route('public.business', ['slug' => 'signature-bistro', 'track' => '0']))
                ->assertOk()
                ->assertSee('data-theme="' . $preset . '"', false);
        }
    }

    public function test_customer_storefront_and_qr_tag_render_taploop_opening_card_with_venue_name(): void
    {
        $tenant = Tenant::create([
            'name' => 'Colaba Roast House',
            'slug' => 'colaba-roast-house',
            'category' => 'cafe',
            'status' => 'active',
            'is_approved' => true,
            'is_published' => true,
        ]);

        $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Apollo Counter', 'code' => 'APL']);
        $tag = QrCode::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'label' => 'Table 01 NFC',
            'location_label' => 'Table 01',
            'tag_type' => 'nfc',
            'token' => 'TLOPEN01ABC',
            'is_active' => true,
        ]);

        foreach ([route('public.business', ['slug' => 'colaba-roast-house', 'track' => '0']), route('public.tag', ['token' => $tag->token])] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('Your visit, made easier.')
                ->assertSee('#FF4808', false)
                ->assertSee('#FFD0B8', false)
                ->assertSee('#0866FF', false)
                ->assertSee('Colaba Roast House')
                ->assertSee('data-taploop-opening-open', false)
                ->assertSee('data-taploop-opening-close', false)
                ->assertSee('Earn Rewards')
                ->assertSee('View Menu');
        }
    }
}
