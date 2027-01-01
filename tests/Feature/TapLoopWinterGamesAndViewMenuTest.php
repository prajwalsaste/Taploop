<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\CustomerCard;
use App\Models\LoyaltyProgram;
use App\Models\RewardVoucher;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class TapLoopWinterGamesAndViewMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_kot_ordering_pos_and_kitchen_routes_do_not_exist_and_menu_is_view_only(): void
    {
        $this->seed();

        $this->get('/waiter')->assertNotFound();
        $this->get('/kitchen')->assertNotFound();
        $this->get('/pos')->assertNotFound();
        $this->postJson('/b/verve-roasters/dining/order', [])->assertNotFound();

        $res = $this->get('/b/verve-roasters');
        $res->assertOk()
            ->assertSee('View Menu')
            ->assertSee('Play Games')
            ->assertDontSee('<span>Mini Games</span>', false)
            ->assertSee('loading="lazy"', false)
            ->assertDontSee('Place Order')
            ->assertDontSee('Add to Order');
    }

    public function test_winter_theme_respects_owner_toggle_and_optional_dates(): void
    {
        $this->seed();

        $owner = User::where('email', 'maya@ververoasters.com')->firstOrFail();
        $tenant = Tenant::where('slug', 'verve-roasters')->firstOrFail();

        $this->assertTrue($tenant->isWinterThemeActive());

        // Disable toggle cleanly first
        $this->actingAs($owner)->put(route('merchant.experience.update'), [
            'name' => $tenant->name,
            'tagline' => $tenant->tagline,
            'primary_color' => $tenant->primary_color,
            'accent_color' => $tenant->accent_color,
            'winter_theme_enabled' => '0',
            'action' => 'publish',
        ])->assertRedirect();
        $this->assertFalse($tenant->fresh()->isWinterThemeActive());

        // Enable Winter Wonderland within active dates
        $this->actingAs($owner)->put(route('merchant.experience.update'), [
            'name' => $tenant->name,
            'tagline' => $tenant->tagline,
            'primary_color' => $tenant->primary_color,
            'accent_color' => $tenant->accent_color,
            'winter_theme_enabled' => '1',
            'winter_starts_at' => now('Asia/Kolkata')->subDay()->format('Y-m-d'),
            'winter_ends_at' => now('Asia/Kolkata')->addDays(7)->format('Y-m-d'),
            'action' => 'publish',
        ])->assertRedirect();

        $tenant->refresh();
        $this->assertTrue($tenant->isWinterThemeActive());
        $this->get('/b/verve-roasters')->assertOk()->assertSee('snowCanvas')->assertSee('data-winter-active="1"', false);

        // Future start date prevents activation early
        $tenant->update(['winter_starts_at' => now('Asia/Kolkata')->addDays(3)]);
        $this->assertFalse($tenant->fresh()->isWinterThemeActive());

        // Disable toggle cleanly again
        $this->actingAs($owner)->put(route('merchant.experience.update'), [
            'name' => $tenant->name,
            'tagline' => $tenant->tagline,
            'primary_color' => $tenant->primary_color,
            'accent_color' => $tenant->accent_color,
            'winter_theme_enabled' => '0',
            'action' => 'publish',
        ])->assertRedirect();
        $this->assertFalse($tenant->fresh()->isWinterThemeActive());
    }

    public function test_legacy_phone_only_customer_migration_requires_exact_phone_and_card_code(): void
    {
        $this->seed();

        $verve = Tenant::where('slug', 'verve-roasters')->firstOrFail();
        $program = LoyaltyProgram::withoutGlobalScope('tenant')->where('tenant_id', $verve->id)->firstOrFail();

        // Create legacy phone-only account with 5 stamps & 1 reward voucher
        $legacyUser = User::create([
            'name' => 'Legacy Mobile Guest',
            'email' => 'member+legacy123@wallet.taploop.local',
            'phone' => '+919988776655',
            'mobile_verified_at' => now(),
            'role' => UserRole::Customer,
            'password' => Hash::make(Str::random(24)),
            'is_active' => true,
        ]);

        $legacyCard = CustomerCard::create([
            'tenant_id' => $verve->id,
            'loyalty_program_id' => $program->id,
            'user_id' => $legacyUser->id,
            'card_code' => 'TL-LG99-8877',
            'current_stamps' => 5,
            'lifetime_stamps' => 5,
            'rewards_earned' => 1,
        ]);

        $voucher = RewardVoucher::create([
            'tenant_id' => $verve->id,
            'customer_card_id' => $legacyCard->id,
            'loyalty_program_id' => $program->id,
            'user_id' => $legacyUser->id,
            'reward_title' => $program->reward_title,
            'status' => 'available',
        ]);

        // Verified email user attempts migration
        $emailUser = User::create([
            'name' => 'Verified Email Guest',
            'email' => 'verified.guest@example.com',
            'email_verified_at' => now(),
            'role' => UserRole::Customer,
            'password' => Hash::make(Str::random(24)),
            'is_active' => true,
        ]);

        // Wrong card code must fail (blocks unverified account merging!)
        $this->actingAs($emailUser)
            ->post(route('wallet.migrate_mobile'), [
                'phone' => '9988776655',
                'card_code' => 'TL-WRNG-0000',
            ])
            ->assertSessionHasErrors('card_code');

        $this->assertSame($legacyUser->id, $legacyCard->fresh()->user_id);

        // Wrong phone with real card code must also fail
        $this->actingAs($emailUser)
            ->post(route('wallet.migrate_mobile'), [
                'phone' => '9111111111',
                'card_code' => 'TL-LG99-8877',
            ])
            ->assertSessionHasErrors('card_code');

        // Exact phone + exact card code cleanly transfers cards, stamps, and vouchers
        $this->actingAs($emailUser)
            ->post(route('wallet.migrate_mobile'), [
                'phone' => '9988776655',
                'card_code' => 'TL-LG99-8877',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame($emailUser->id, $legacyCard->fresh()->user_id);
        $this->assertSame(5, $legacyCard->fresh()->current_stamps);
        $this->assertSame($emailUser->id, $voucher->fresh()->user_id);
        $this->assertFalse((bool) $legacyUser->fresh()->is_active);
    }
}
