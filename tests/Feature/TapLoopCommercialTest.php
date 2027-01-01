<?php

namespace Tests\Feature;

use App\Models\ContactRequest;
use App\Models\CustomerCard;
use App\Models\Feedback;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\QrCode;
use App\Models\TagVisit;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TapLoopCommercialTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_landing_contact_and_demo_requests_persist(): void
    {
        $this->seed();

        $this->get('/')->assertOk()->assertSee('TapLoop');

        $this->post('/contact', [
            'type' => 'demo',
            'name' => 'Rohan Mehta',
            'email' => 'rohan@brewbar.in',
            'phone' => '+91 98200 12345',
            'business_name' => 'BrewBar India',
            'message' => 'Interested in 50 NFC table pucks across Mumbai.',
        ])->assertRedirect();

        $this->assertDatabaseHas('contact_requests', [
            'type' => 'demo',
            'email' => 'rohan@brewbar.in',
            'business_name' => 'BrewBar India',
        ]);
    }

    public function test_experience_builder_menu_nfc_tag_and_private_feedback_flow(): void
    {
        $this->seed();

        $owner = User::where('email', 'maya@ververoasters.com')->firstOrFail();
        $tenant = $owner->tenant;

        // Customize Experience Builder & unpublish/republish
        $this->actingAs($owner)
            ->put('/app/experience', [
                'name' => 'Verve Roasters Flagship',
                'tagline' => 'Single-origin espresso & bakes.',
                'description' => 'Freshly roasted daily.',
                'primary_color' => '#065F46',
                'accent_color' => '#10B981',
                'wifi_ssid' => 'Verve_5G_Test',
                'wifi_password' => 'Coffee2026',
                'wifi_security' => 'WPA2',
                'google_review_url' => 'https://g.page/r/verve-test/review',
                'section_order' => 'menu,loyalty,wifi,reviews,feedback,offers,socials',
                'show_cover' => '1',
                'show_loyalty' => '1',
                'show_menu' => '1',
                'show_wifi' => '1',
                'show_google_review' => '1',
                'show_feedback' => '1',
                'is_published' => '1',
            ])
            ->assertRedirect();

        $this->actingAs($owner)->patch('/app/experience/publish')->assertRedirect();
        $this->get("/b/{$tenant->slug}")->assertStatus(404);

        $this->actingAs($owner)->patch('/app/experience/publish')->assertRedirect();
        $this->get("/b/{$tenant->slug}")->assertOk()->assertSee('Verve Roasters Flagship')->assertSee('Verve_5G_Test');

        // Digital Menu CRUD
        $this->actingAs($owner)
            ->post('/app/menu/categories', ['name' => 'Seasonal Specials', 'sort_order' => 5])
            ->assertRedirect();

        $cat = MenuCategory::withoutGlobalScope('tenant')->where('name', 'Seasonal Specials')->firstOrFail();

        $this->actingAs($owner)
            ->post('/app/menu/items', [
                'menu_category_id' => $cat->id,
                'name' => 'Yuzu Espresso Tonic',
                'description' => 'Bright citrus tonic over double espresso.',
                'price_inr' => 310,
                'diet_type' => 'vegan',
                'is_available' => '1',
            ])
            ->assertRedirect();

        $item = MenuItem::withoutGlobalScope('tenant')->where('name', 'Yuzu Espresso Tonic')->firstOrFail();
        $this->get("/b/{$tenant->slug}")->assertOk()->assertSee('Yuzu Espresso Tonic')->assertSee('310');

        // Public NFC/QR tag tap tracks visit without awarding stamps
        $tag = QrCode::withoutGlobalScope('tenant')->where('token', 'TLNFC-VERVE-T04')->firstOrFail();
        $initialScans = $tag->scan_count;

        $this->get("/t/{$tag->token}")->assertOk()->assertSee('Verve Roasters Flagship');
        $this->assertSame($initialScans + 1, $tag->fresh()->scan_count);
        $this->assertSame(1, TagVisit::withoutGlobalScope('tenant')->where('qr_code_id', $tag->id)->count());

        // Anonymous private feedback submission without auth
        $this->post("/b/{$tenant->slug}/feedback", [
            'rating' => 5,
            'comment' => 'Loved the Yuzu Espresso Tonic!',
            'is_anonymous' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('feedbacks', [
            'tenant_id' => $tenant->id,
            'rating' => 5,
            'is_anonymous' => true,
        ]);

        // Feedback inbox accessible to owner
        $this->actingAs($owner)->get('/app/feedback')->assertOk()->assertSee('Loved the Yuzu Espresso Tonic!');
    }

    public function test_email_otp_customer_registration_and_card_recovery(): void
    {
        $this->seed();

        $otpRes = $this->postJson('/customer/otp/send', [
            'email' => 'aarav.nair@example.com',
            'purpose' => 'register',
        ])->assertOk();

        $code = $otpRes->json('dev_code');
        $this->assertNotEmpty($code);

        // Wrong OTP fails
        $this->post('/customer/otp/verify', [
            'email' => 'aarav.nair@example.com',
            'code' => '000000',
            'purpose' => 'register',
            'name' => 'Aarav Nair',
        ])->assertSessionHasErrors('code');

        // Valid OTP registers email-verified customer with marketing consent & joins Verve
        $this->post('/customer/otp/verify', [
            'email' => 'aarav.nair@example.com',
            'code' => $code,
            'purpose' => 'register',
            'name' => 'Aarav Nair',
            'birthday' => '1995-08-15',
            'marketing_consent' => '1',
            'join_token' => 'ENROLL-VERVE-CLUB',
        ])->assertRedirect();

        $user = User::where('email', 'aarav.nair@example.com')->firstOrFail();
        $this->assertTrue($user->marketing_consent);
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseHas('customer_cards', ['user_id' => $user->id]);
    }

    public function test_duplicate_purchase_reference_blocked_and_crm_csv_exports(): void
    {
        $this->seed();

        $staff = User::where('email', 'elena@ververoasters.com')->firstOrFail();
        $owner = User::where('email', 'maya@ververoasters.com')->firstOrFail();
        $card = CustomerCard::withoutGlobalScope('tenant')->where('card_code', 'TL-VRVE-4092')->firstOrFail();

        // First stamp with purchase_reference succeeds
        $this->actingAs($staff)
            ->postJson('/staff/scanner/stamp', [
                'card_id' => $card->id,
                'stamps' => 1,
                'purchase_reference' => 'BILL-9001',
                'purchase_amount' => 350,
            ])
            ->assertOk();

        // Second stamp with same purchase_reference is blocked (409)
        $this->actingAs($staff)
            ->postJson('/staff/scanner/stamp', [
                'card_id' => $card->id,
                'stamps' => 1,
                'purchase_reference' => 'BILL-9001',
                'purchase_amount' => 350,
            ])
            ->assertStatus(409);

        // CRM & CSV export
        $this->actingAs($owner)->get('/app/customers')->assertOk()->assertSee('Chloe Bennett');
        $this->actingAs($owner)->get('/app/customers/export')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->actingAs($owner)->get('/app/analytics')->assertOk()->assertSee('Repeat Customer Rate');
    }

    public function test_subscription_feature_gating_restricts_starter_plan_modules(): void
    {
        $this->seed();

        // Kiko Matcha Bar is on Starter plan
        $starterOwner = User::where('email', 'kenji@kikomatcha.com')->firstOrFail();

        // Allowed on Starter
        $this->actingAs($starterOwner)->get('/app')->assertOk();
        $this->actingAs($starterOwner)->get('/app/experience')->assertOk();
        $this->actingAs($starterOwner)->get('/app/menu')->assertOk();
        $this->actingAs($starterOwner)->get('/app/qr-codes')->assertOk();
        $this->actingAs($starterOwner)->get('/app/feedback')->assertOk();

        // Restricted on Starter -> redirected to subscription upgrade page
        $this->actingAs($starterOwner)->get('/app/programs')->assertRedirect('/app/subscription');
        $this->actingAs($starterOwner)->get('/app/customers')->assertRedirect('/app/subscription');
        $this->actingAs($starterOwner)->get('/app/analytics')->assertRedirect('/app/subscription');
        $this->actingAs($starterOwner)->get('/staff/scanner')->assertRedirect('/app/subscription');
    }

    public function test_super_admin_modules_all_render_cleanly(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@taploop.app')->firstOrFail();

        foreach (['/admin', '/admin/plans', '/admin/nfc-inventory', '/admin/branches', '/admin/users', '/admin/support', '/admin/audit-logs', '/admin/settings'] as $route) {
            $this->actingAs($admin)->get($route)->assertOk();
        }
    }
}
