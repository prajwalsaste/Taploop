<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\CustomerCard;
use App\Models\HotelStay;
use App\Models\LoyaltyProgram;
use App\Models\QrCode;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Services\BillingTaxService;
use App\Services\OtpService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class TapLoopSecurityAndProdSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_branch_manager_cannot_modify_loyalty_rules_subscriptions_setup_or_unauthorized_branches(): void
    {
        $this->seed();

        $verve = Tenant::where('slug', 'verve-roasters')->firstOrFail();
        $soho = Branch::withoutGlobalScope('tenant')->where('tenant_id', $verve->id)->where('code', 'SOHO')->firstOrFail();
        $midtown = Branch::withoutGlobalScope('tenant')->where('tenant_id', $verve->id)->where('code', 'MIDT')->firstOrFail();
        $program = LoyaltyProgram::withoutGlobalScope('tenant')->where('tenant_id', $verve->id)->firstOrFail();
        $midtownCard = CustomerCard::withoutGlobalScope('tenant')->where('tenant_id', $verve->id)->where('branch_id', $midtown->id)->firstOrFail();
        $sohoCard = CustomerCard::withoutGlobalScope('tenant')->where('tenant_id', $verve->id)->where('branch_id', $soho->id)->firstOrFail();

        // Liam is Branch Manager assigned to SoHo
        $manager = User::where('email', 'liam@ververoasters.com')->firstOrFail();
        $this->assertSame($soho->id, $manager->branch_id);

        // 1. Blocked from owner-only setup, experience builder, subscription, branch creation, and loyalty rule writes
        $this->actingAs($manager)->get('/app/setup')->assertRedirect('/app');
        $this->actingAs($manager)->get('/app/experience')->assertRedirect('/app');
        $this->actingAs($manager)->get('/app/subscription')->assertRedirect('/app');
        $this->actingAs($manager)->post('/app/subscription/activate', ['plan_slug' => 'starter', 'billing_cycle' => 'monthly'])->assertStatus(403);
        $this->actingAs($manager)->post('/app/branches', ['name' => 'Unauthorized Branch'])->assertStatus(403);
        $this->actingAs($manager)->put("/app/programs/{$program->id}", [
            'name' => 'Hacked Program',
            'reward_title' => 'Free Anything',
            'stamps_required' => 3,
            'card_theme' => 'obsidian',
            'stamp_icon' => 'coffee',
            'max_stamps_per_day' => 5,
        ])->assertStatus(403);

        // 2. Blocked from toggling or managing Midtown branch, Midtown CRM customer details, and Midtown QR tags
        $this->actingAs($manager)->patch("/app/branches/{$midtown->id}/toggle")->assertStatus(403);
        $this->actingAs($manager)->get("/app/customers/{$midtownCard->id}")->assertStatus(403);
        $this->actingAs($manager)->get("/app/customers/{$sohoCard->id}")->assertOk();

        // 3. Blocked from submitting staff stamps tagged with Midtown branch_id
        $this->actingAs($manager)->postJson('/staff/scanner/stamp', [
            'card_id' => $sohoCard->id,
            'stamps' => 1,
            'branch_id' => $midtown->id,
        ])->assertStatus(403);

        // 4. Tenant-scoped CRM CSV export only contains SoHo card for SoHo Branch Manager
        $csvRes = $this->actingAs($manager)->get('/app/customers/export');
        $csvRes->assertOk();
        $csv = $csvRes->streamedContent();
        $this->assertStringContainsString($sohoCard->card_code, $csv);
        $this->assertStringNotContainsString($midtownCard->card_code, $csv);
        $this->assertStringNotContainsString('Lumen', $csv);
    }

    public function test_staff_and_customer_cannot_mutate_rules_balances_or_public_endpoints(): void
    {
        $this->seed();

        $verve = Tenant::where('slug', 'verve-roasters')->firstOrFail();
        $program = LoyaltyProgram::withoutGlobalScope('tenant')->where('tenant_id', $verve->id)->firstOrFail();
        $staff = User::where('email', 'elena@ververoasters.com')->firstOrFail();
        $customer = User::where('email', 'chloe@example.com')->firstOrFail();
        $card = CustomerCard::withoutGlobalScope('tenant')->where('user_id', $customer->id)->firstOrFail();
        $beforeStamps = $card->current_stamps;

        // Staff cannot modify loyalty rules or subscriptions
        $this->actingAs($staff)->post('/app/programs', ['name' => 'Hack'])->assertStatus(403);
        $this->actingAs($staff)->post('/app/subscription/activate', ['plan_slug' => 'starter', 'billing_cycle' => 'monthly'])->assertStatus(403);

        // Customer cannot modify their own loyalty balance or call staff scanner
        $this->actingAs($customer)->postJson('/staff/scanner/stamp', ['card_id' => $card->id, 'stamps' => 5])->assertStatus(403);
        $this->actingAs($customer)->put("/app/programs/{$program->id}", ['name' => 'Hack'])->assertStatus(403);
        $this->assertSame($beforeStamps, $card->fresh()->current_stamps);

        // Unauthenticated visitor scanning public tag never awards stamps
        $tag = QrCode::withoutGlobalScope('tenant')->where('tenant_id', $verve->id)->firstOrFail();
        $this->get("/t/{$tag->token}")->assertOk();
        $this->assertSame($beforeStamps, $card->fresh()->current_stamps);
    }

    public function test_hotel_guest_cannot_submit_requests_for_another_room(): void
    {
        $this->seed();

        $hotel = Tenant::where('slug', 'azure-grand-hotel')->firstOrFail();
        HotelStay::withoutGlobalScope('tenant')->create([
            'tenant_id' => $hotel->id,
            'room_number' => '410',
            'guest_name' => 'Guest B',
            'stay_access_code' => 'STAY-410B',
            'check_in_at' => now()->subHour(),
            'check_out_at' => now()->addDay(),
            'status' => 'active',
        ]);

        // Verify stay for Room 304
        $this->post('/b/azure-grand-hotel/hotel/verify-stay', [
            'room_number' => '304',
            'stay_access_code' => 'STAY-304K',
        ])->assertRedirect();

        // Tampered request attempting to file a ticket for Room 410 must be rejected with 403
        $this->post('/b/azure-grand-hotel/hotel/request', [
            'room_number' => '410',
            'request_type' => 'housekeeping',
            'title' => 'Send towels to wrong room',
        ])->assertStatus(403);
    }

    public function test_production_safety_blocks_dev_otp(): void
    {
        $originalEnv = app()['env'];
        app()['env'] = 'production';
        config(['taploop.otp.transport' => 'dev', 'taploop.otp.dev_expose_code' => true]);

        try {
            $this->expectException(RuntimeException::class);
            app(OtpService::class)->issue('guest@example.com', 'login', '127.0.0.1');
        } finally {
            app()['env'] = $originalEnv;
        }
    }

    public function test_production_safety_blocks_demo_accounts_demo_stay_codes_seeders_and_fake_billing(): void
    {
        $this->seed();
        $verveOwner = User::where('email', 'maya@ververoasters.com')->firstOrFail();

        $originalEnv = app()['env'];
        app()['env'] = 'production';
        try {
            $this->withSession(['_token' => 'prod-tok'])
                ->post('/login', [
                    '_token' => 'prod-tok',
                    'email' => 'maya@ververoasters.com',
                    'password' => 'Password!2026',
                ])->assertSessionHasErrors('email');
            $this->assertGuest();

            $this->withSession(['_token' => 'prod-tok'])
                ->post('/b/azure-grand-hotel/hotel/verify-stay', [
                    '_token' => 'prod-tok',
                    'room_number' => '304',
                    'stay_access_code' => 'STAY-304K',
                ])->assertSessionHas('error');

            $this->actingAs($verveOwner)
                ->withSession(['_token' => 'prod-tok'])
                ->post('/app/subscription/activate', [
                    '_token' => 'prod-tok',
                    'plan_slug' => 'pro',
                    'billing_cycle' => 'yearly',
                    'mode' => 'activate',
                ])
                ->assertSessionHas('error');

            $this->expectException(RuntimeException::class);
            app(DatabaseSeeder::class)->run();
        } finally {
            app()['env'] = $originalEnv;
        }
    }

    public function test_indian_localization_gst_invoice_isolation_sms_guard_and_mobile_dev_kit(): void
    {
        $this->seed();

        // 1. Storefront Hindi & Marathi localization switching
        $this->get('/b/verve-roasters?lang=hi')->assertOk()->assertSee('रिवॉर्ड्स से जुड़ें');
        $this->get('/b/verve-roasters?lang=mr')->assertOk()->assertSee('रिवॉर्ड्समध्ये सामील व्हा');

        // 2. GST Tax calculation (Intra-State vs Inter-State SAC 998314) & invoice route isolation
        $verve = Tenant::where('slug', 'verve-roasters')->firstOrFail();
        $taxSvc = app(BillingTaxService::class);
        $intra = $taxSvc->calculateForSubscription($verve, 2499);
        $this->assertGreaterThan(0, $intra['cgst_inr']);
        $this->assertEquals($intra['cgst_inr'], $intra['sgst_inr']);
        $this->assertSame(0.0, $intra['igst_inr']);

        $verve->update(['billing_state' => 'Karnataka']);
        $inter = $taxSvc->calculateForSubscription($verve, 2499);
        $this->assertSame(0.0, $inter['cgst_inr']);
        $this->assertGreaterThan(0, $inter['igst_inr']);

        $verveOwner = User::where('email', 'maya@ververoasters.com')->firstOrFail();
        $lumenOwner = User::where('email', 'nadia@lumensalon.com')->firstOrFail();
        $verveSub = TenantSubscription::withoutGlobalScope('tenant')->where('tenant_id', $verve->id)->firstOrFail();

        $this->actingAs($verveOwner)->get("/app/subscription/invoices/{$verveSub->id}")->assertOk()->assertSee('GST Tax Invoice');
        $this->actingAs($lumenOwner)->get("/app/subscription/invoices/{$verveSub->id}")->assertForbidden();

        // 3. Mobile testing route available in local, returns 404 in production
        $originalEnv = app()['env'];
        app()['env'] = 'local';
        try {
            $this->get('/dev/mobile-testing')->assertOk()->assertSee('Physical Android Phone Wi-Fi Test Kit');
        } finally {
            app()['env'] = $originalEnv;
        }
        app()['env'] = 'production';
        try {
            $this->get('/dev/mobile-testing')->assertStatus(404);
        } finally {
            app()['env'] = $originalEnv;
        }

        // 4. Transactional Email OTP throws cleanly in production without fake success when unconfigured
        app()['env'] = 'production';
        config([
            'taploop.otp.transport' => 'auto',
            'taploop.otp.resend.api_key' => null,
            'taploop.otp.https_api.url' => null,
            'mail.default' => 'log',
        ]);
        try {
            $this->expectException(RuntimeException::class);
            app(OtpService::class)->resolveTransport();
        } finally {
            app()['env'] = $originalEnv;
        }
    }
}
