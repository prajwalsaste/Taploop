<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\CustomerCard;
use App\Models\HotelStay;
use App\Models\LoyaltyProgram;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TapLoopEnterpriseTest extends TestCase
{
    use RefreshDatabase;

    public function test_industry_solution_pages_and_security_headers(): void
    {
        $this->seed();

        foreach (['cafes', 'restaurants', 'hotels', 'bakeries', 'salons'] as $industry) {
            $res = $this->get("/solutions/{$industry}");
            $res->assertOk()
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Content-Security-Policy');
        }

        $this->get('/privacy')->assertOk()->assertSee('TapLoop Privacy');
    }

    public function test_hotel_room_qr_never_authorizes_requests_without_verified_stay_code(): void
    {
        $this->seed();

        // Public room tag renders welcome & timings
        $this->get('/t/TLNFC-AZURE-R304')
            ->assertOk()
            ->assertSee('Azure Grand Hotel')
            ->assertSee('7:00 AM');

        // Unverified room request is blocked
        $this->post('/b/azure-grand-hotel/hotel/request', [
            'request_type' => 'housekeeping',
            'title' => 'Unauthorized towels',
        ])->assertRedirect();

        $this->assertDatabaseMissing('hotel_requests', ['title' => 'Unauthorized towels']);

        // Wrong stay code fails
        $this->post('/b/azure-grand-hotel/hotel/verify-stay', [
            'room_number' => '304',
            'stay_access_code' => 'WRONG123',
        ])->assertSessionHas('error');

        // Valid stay code unlocks session & allows room request
        $this->post('/b/azure-grand-hotel/hotel/verify-stay', [
            'room_number' => '304',
            'stay_access_code' => 'STAY-304K',
        ])->assertSessionHas('success');

        $this->post('/b/azure-grand-hotel/hotel/request', [
            'request_type' => 'room_service',
            'title' => 'Two masala chai & toast',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('hotel_requests', [
            'room_number' => '304',
            'title' => 'Two masala chai & toast',
            'status' => 'pending',
        ]);

        // Hotel owner checks out stay -> further request is blocked
        $hotelOwner = User::where('email', 'priya@azuregrand.com')->firstOrFail();
        $stay = HotelStay::withoutGlobalScope('tenant')->where('room_number', '304')->firstOrFail();

        $this->actingAs($hotelOwner)
            ->patch("/app/hotel/stays/{$stay->id}/checkout")
            ->assertRedirect();

        $this->post('/b/azure-grand-hotel/hotel/request', [
            'request_type' => 'maintenance',
            'title' => 'After checkout request',
        ])->assertSessionHas('error');

        $this->assertDatabaseMissing('hotel_requests', ['title' => 'After checkout request']);
    }

    public function test_experience_builder_draft_publish_and_restore(): void
    {
        $this->seed();
        $owner = User::where('email', 'maya@ververoasters.com')->firstOrFail();

        // Save draft without altering live published name
        $this->actingAs($owner)
            ->put('/app/experience', [
                'action' => 'save_draft',
                'name' => 'Verve Roasters',
                'welcome_message' => 'Draft Welcome Header',
                'primary_color' => '#0F1714',
                'accent_color' => '#059669',
                'section_order' => 'loyalty,menu,wifi',
                'show_cover' => '1',
                'show_menu' => '1',
            ])
            ->assertRedirect();

        $this->get('/b/verve-roasters')->assertOk()->assertDontSee('Draft Welcome Header');
        $this->actingAs($owner)->get('/b/verve-roasters?preview=draft')->assertOk()->assertSee('Draft Welcome Header');

        // Publish draft & then restore previous
        $this->actingAs($owner)
            ->put('/app/experience', [
                'action' => 'publish',
                'name' => 'Verve Roasters',
                'welcome_message' => 'Published New Welcome',
                'primary_color' => '#0F1714',
                'accent_color' => '#059669',
                'section_order' => 'loyalty,menu,wifi',
                'show_cover' => '1',
                'show_menu' => '1',
            ])
            ->assertRedirect();

        $this->get('/b/verve-roasters')->assertOk()->assertSee('Published New Welcome');

        $this->actingAs($owner)->post('/app/experience/restore')->assertRedirect();
        $this->get('/b/verve-roasters')->assertOk()->assertDontSee('Published New Welcome');
    }

    public function test_program_versioning_preserves_locked_card_threshold_and_branch_limits(): void
    {
        $this->seed();
        $owner = User::where('email', 'maya@ververoasters.com')->firstOrFail();
        $program = LoyaltyProgram::withoutGlobalScope('tenant')->where('name', 'Verve Roast Club')->firstOrFail();
        $card = CustomerCard::withoutGlobalScope('tenant')->where('card_code', 'TL-VRVE-4092')->firstOrFail();
        $card->update(['locked_stamps_required' => 8]);

        // Owner changes program to 10 stamps -> version bumps, existing card keeps locked 8
        $this->actingAs($owner)
            ->put("/app/programs/{$program->id}", [
                'name' => 'Verve Roast Club',
                'reward_title' => 'Free Signature Espresso or Cold Brew',
                'stamps_required' => 10,
                'card_theme' => 'obsidian',
                'stamp_icon' => 'coffee',
                'max_stamps_per_day' => 5,
            ])
            ->assertRedirect();

        $this->assertSame(2, $program->fresh()->version);
        $this->assertSame(8, $card->fresh()->effectiveStampsRequired());

        // Starter plan branch limit (max 1) blocks adding a 2nd branch
        $starterOwner = User::where('email', 'kenji@kikomatcha.com')->firstOrFail();
        $this->actingAs($starterOwner)
            ->post('/app/branches', ['name' => 'Second Location'])
            ->assertSessionHas('error');

        // Branch manager cannot create branches or toggle another branch
        $branchManager = User::where('email', 'liam@ververoasters.com')->firstOrFail();
        $midtown = Branch::withoutGlobalScope('tenant')->where('code', 'MIDT')->firstOrFail();
        $this->actingAs($branchManager)->post('/app/branches', ['name' => 'Rogue Branch'])->assertStatus(403);
        $this->actingAs($branchManager)->patch("/app/branches/{$midtown->id}/toggle")->assertStatus(403);
    }

    public function test_dashboard_filters_insights_campaigns_privacy_and_razorpay_webhook(): void
    {
        $this->seed();
        $owner = User::where('email', 'maya@ververoasters.com')->firstOrFail();

        $this->actingAs($owner)->get('/app?range=7d')->assertOk()->assertSee('Repeat Retention');
        $this->actingAs($owner)->get('/app/live-metrics?range=30d')->assertOk()->assertJsonPath('ok', true);
        $this->actingAs($owner)->get('/app/insights')->assertOk()->assertSee('Optional ROI Estimator');
        $this->actingAs($owner)->get('/app/campaigns')->assertOk()->assertSee('Win-Back');

        // Razorpay webhook returns 503 when disabled
        $this->postJson('/webhooks/razorpay', ['event' => 'subscription.activated'])->assertStatus(503);

        // Customer Privacy Center: consent withdrawal + JSON export + deletion request
        $customer = User::where('email', 'chloe@example.com')->firstOrFail();
        $this->actingAs($customer)->get('/wallet/privacy')->assertOk();
        $this->actingAs($customer)->post('/wallet/privacy/consent', [])->assertRedirect();
        $this->assertFalse($customer->fresh()->marketing_consent);
        $this->assertDatabaseHas('consent_logs', ['user_id' => $customer->id, 'action' => 'withdrawn']);
        $this->actingAs($customer)->get('/wallet/privacy/export')->assertOk()->assertHeader('content-type', 'application/json');
        $this->actingAs($customer)->post('/wallet/privacy/delete-request', ['reason' => 'Testing'])->assertRedirect();
        $this->assertDatabaseHas('privacy_requests', ['user_id' => $customer->id, 'request_type' => 'deletion']);
    }
}
