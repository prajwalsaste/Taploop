<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\CustomerCard;
use App\Models\LoyaltyProgram;
use App\Models\QrCode;
use App\Models\RewardVoucher;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TapLoopWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_and_login_pages_render_cleanly(): void
    {
        $this->seed();

        $this->get('/')->assertOk()->assertSee('TapLoop');
        $this->get('/login')->assertOk()->assertSee('Sign in to your workspace');
        $this->get('/register/business')->assertOk()->assertSee('Launch Your Business Loyalty Program');
    }

    public function test_complete_end_to_end_loyalty_workflow_and_duplicate_redemption_protection(): void
    {
        // 1. Business Registration
        $response = $this->post('/register/business', [
            'business_name' => 'Harbor Espresso',
            'category' => 'cafe',
            'branch_name' => 'Pier 4',
            'city' => 'Seattle',
            'owner_name' => 'Jordan Blake',
            'email' => 'jordan@harborespresso.test',
            'phone' => '+1 206 555 0110',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
        ]);

        $response->assertRedirect('/app/setup');

        $tenant = Tenant::where('name', 'Harbor Espresso')->firstOrFail();
        $owner = User::where('email', 'jordan@harborespresso.test')->firstOrFail();
        $this->assertSame(UserRole::BusinessOwner, $owner->role);

        // 2. Business Setup
        $this->actingAs($owner)
            ->put('/app/setup', [
                'name' => 'Harbor Espresso Co.',
                'category' => 'cafe',
                'tagline' => 'Waterfront pour-overs & sourdough.',
                'primary_color' => '#0F172A',
                'accent_color' => '#10B981',
            ])
            ->assertRedirect('/app/programs');

        $this->assertNotNull($tenant->fresh()->onboarding_completed_at);

        // 3. Program & QR Generation
        $program = LoyaltyProgram::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->firstOrFail();
        $this->actingAs($owner)
            ->put("/app/programs/{$program->id}", [
                'name' => 'Harbor Punch Card',
                'reward_title' => 'Free Oat Latte',
                'stamps_required' => 4,
                'card_theme' => 'emerald',
                'stamp_icon' => 'coffee',
                'max_stamps_per_day' => 5,
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->post('/app/qr-codes', [
                'label' => 'Barista Counter',
                'loyalty_program_id' => $program->id,
                'type' => 'enrollment',
            ])
            ->assertRedirect();

        $qr = QrCode::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('label', 'Barista Counter')->firstOrFail();

        // Logout owner before customer joins
        $this->post('/logout');

        // 4. Customer Registration via QR
        $this->get("/join/{$qr->token}")->assertOk()->assertSee('Harbor Espresso Co.');

        $joinRes = $this->post("/join/{$qr->token}", [
            'mode' => 'register',
            'name' => 'Samira Patel',
            'email' => 'samira@example.test',
            'phone' => '+1 206 555 0199',
            'password' => 'CustomerPass123!',
        ]);

        $customer = User::where('email', 'samira@example.test')->firstOrFail();
        $card = CustomerCard::withoutGlobalScope('tenant')->where('user_id', $customer->id)->firstOrFail();
        $joinRes->assertRedirect("/wallet/cards/{$card->id}");

        // 5. Customer Loyalty Card view
        $this->actingAs($customer)
            ->get("/wallet/cards/{$card->id}")
            ->assertOk()
            ->assertSee($card->card_code);

        // Create Staff user in Harbor Espresso
        $branch = Branch::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->firstOrFail();
        $staff = User::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'name' => 'Alex Counter',
            'email' => 'alex@harborespresso.test',
            'role' => UserRole::Staff,
            'password' => Hash::make('StaffPass123!'),
            'is_active' => true,
        ]);

        // 6. Staff Lookup & 7. Stamp Collection (4 stamps -> unlocks 1 reward voucher)
        $this->actingAs($staff)
            ->postJson('/staff/scanner/lookup', ['code' => $card->qr_token])
            ->assertOk()
            ->assertJsonPath('card.card_code', $card->card_code);

        $this->actingAs($staff)
            ->postJson('/staff/scanner/stamp', [
                'card_id' => $card->id,
                'stamps' => 4,
                'purchase_amount' => 18.50,
                'note' => 'Group coffee order',
            ])
            ->assertOk()
            ->assertJsonPath('unlocked_count', 1)
            ->assertJsonPath('card.current_stamps', 0)
            ->assertJsonPath('card.rewards_earned', 1);

        $voucher = RewardVoucher::withoutGlobalScope('tenant')
            ->where('customer_card_id', $card->id)
            ->firstOrFail();
        $this->assertSame('available', $voucher->status);

        // 8. Reward Redemption + Duplicate Redemption Protection
        $this->actingAs($staff)
            ->postJson('/staff/scanner/redeem', ['voucher_id' => $voucher->id])
            ->assertOk()
            ->assertJsonPath('voucher.status', 'redeemed');

        // Attempt duplicate redemption of the same voucher -> must fail with 409
        $this->actingAs($staff)
            ->postJson('/staff/scanner/redeem', ['voucher_id' => $voucher->id])
            ->assertStatus(409);

        $this->assertSame(1, $card->fresh()->rewards_redeemed);
        $this->assertSame('redeemed', $voucher->fresh()->status);
    }

    public function test_strict_tenant_isolation_blocks_cross_tenant_scan_stamp_and_management(): void
    {
        $this->seed();

        $verveCard = CustomerCard::withoutGlobalScope('tenant')->where('card_code', 'TL-VRVE-4092')->firstOrFail();
        $verveVoucher = RewardVoucher::withoutGlobalScope('tenant')->where('voucher_code', 'RWD-VERV-8801')->firstOrFail();
        $verveBranch = Branch::withoutGlobalScope('tenant')->where('code', 'SOHO')->firstOrFail();

        $lumenStaff = User::where('email', 'devon@lumensalon.com')->firstOrFail();
        $lumenOwner = User::where('email', 'nadia@lumensalon.com')->firstOrFail();

        // Lumen staff cannot lookup Verve customer card
        $this->actingAs($lumenStaff)
            ->postJson('/staff/scanner/lookup', ['code' => $verveCard->card_code])
            ->assertStatus(404);

        // Lumen staff cannot stamp Verve customer card
        $this->actingAs($lumenStaff)
            ->postJson('/staff/scanner/stamp', ['card_id' => $verveCard->id, 'stamps' => 1])
            ->assertStatus(404);

        // Lumen staff cannot redeem Verve reward voucher
        $this->actingAs($lumenStaff)
            ->postJson('/staff/scanner/redeem', ['voucher_id' => $verveVoucher->id])
            ->assertStatus(404);

        // Lumen owner cannot toggle Verve branch
        $this->actingAs($lumenOwner)
            ->patch("/app/branches/{$verveBranch->id}/toggle")
            ->assertStatus(404);

        $this->assertSame(6, $verveCard->fresh()->current_stamps);
        $this->assertSame('available', $verveVoucher->fresh()->status);
    }

    public function test_role_based_authorization_enforced(): void
    {
        $this->seed();

        $customer = User::where('email', 'chloe@example.com')->firstOrFail();
        $staff = User::where('email', 'elena@ververoasters.com')->firstOrFail();
        $owner = User::where('email', 'maya@ververoasters.com')->firstOrFail();
        $superAdmin = User::where('email', 'admin@taploop.app')->firstOrFail();

        $this->actingAs($customer)->get('/app')->assertRedirect('/wallet');
        $this->actingAs($customer)->get('/staff/scanner')->assertRedirect('/wallet');
        $this->actingAs($customer)->get('/admin')->assertRedirect('/wallet');

        $this->actingAs($staff)->get('/app')->assertRedirect('/staff/scanner');
        $this->actingAs($staff)->get('/admin')->assertRedirect('/staff/scanner');

        $this->actingAs($owner)->get('/admin')->assertRedirect('/app');
        $this->actingAs($superAdmin)->get('/admin')->assertOk()->assertSee('Verve Roasters');
    }
}
