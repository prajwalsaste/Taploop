<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\LoyaltyProgram;
use App\Models\OwnerInvitation;
use App\Models\QrCode;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Services\OwnerInvitationService;
use App\Services\PlanFeatureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TapLoopAdminBusinessOnboardingTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        return User::create([
            'name' => 'TapLoop Super Admin',
            'email' => 'admin@taploop.test',
            'role' => UserRole::SuperAdmin,
            'password' => Hash::make('AdminSecret99!'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_super_admin_directory_and_wizard_bootstrap_dynamic_plans_cleanly(): void
    {
        $admin = $this->createSuperAdmin();

        $this->actingAs($admin)
            ->get(route('admin.businesses.index'))
            ->assertOk()
            ->assertSee('Businesses Directory')
            ->assertSee('Add Business');

        $this->actingAs($admin)
            ->get(route('admin.businesses.create'))
            ->assertOk()
            ->assertSee('Starter')
            ->assertSee('Growth')
            ->assertSee('Pro')
            ->assertSee('Resort');

        $this->assertGreaterThanOrEqual(3, SubscriptionPlan::count());
    }

    public function test_super_admin_can_onboard_multi_branch_cafe_with_branding_services_qr_nfc_and_one_time_invite(): void
    {
        Storage::fake('public');
        $admin = $this->createSuperAdmin();
        PlanFeatureService::ensureDefaultPlans();
        $growth = SubscriptionPlan::where('slug', 'growth')->firstOrFail();

        $response = $this->actingAs($admin)->post(route('admin.businesses.store'), [
            'name' => 'Artisan Bean Collective',
            'category' => 'cafe',
            'slug' => 'artisan-bean',
            'tagline' => 'Single-origin espresso & fresh pastries.',
            'description' => 'Specialty coffee bar in Koregaon Park.',
            'support_phone' => '+91 98200 11223',
            'support_email' => 'hello@artisanbean.in',
            'address' => 'Lane 7, Koregaon Park',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pin_code' => '411001',
            'owner_name' => 'Riya Kulkarni',
            'owner_phone' => '+91 98200 99887',
            'owner_email' => 'riya@artisanbean.in',
            'branches' => [
                [
                    'name' => 'Koregaon Park Flagship',
                    'code' => 'KPK',
                    'opening_hours' => '08:00 AM',
                    'closing_hours' => '10:30 PM',
                    'address' => 'Lane 7',
                    'city' => 'Pune',
                    'state' => 'Maharashtra',
                    'pin_code' => '411001',
                    'phone' => '+91 98200 11223',
                ],
                [
                    'name' => 'Baner High Street',
                    'code' => 'BNR',
                    'opening_hours' => '09:00 AM',
                    'closing_hours' => '11:00 PM',
                    'address' => 'Baner Road',
                    'city' => 'Pune',
                    'state' => 'Maharashtra',
                    'pin_code' => '411045',
                    'phone' => '+91 98200 11224',
                ],
            ],
            'subscription_plan_id' => $growth->id,
            'subscription_mode' => 'paid',
            'billing_cycle' => 'monthly',
            'paid_amount_inr' => 2499,
            'payment_gateway' => 'upi',
            'gateway_reference' => 'UTR99887766',
            'workspace_status' => 'active',
            'theme_preset' => 'artisan_coffee',
            'typography' => 'playfair',
            'primary_color' => '#183A32',
            'accent_color' => '#C1A580',
            'logo_file' => UploadedFile::fake()->image('logo.png', 200, 200),
            'cover_file' => UploadedFile::fake()->image('cover.jpg', 900, 500),
            'google_review_url' => 'https://g.page/r/artisan-bean-review',
            'instagram' => 'https://instagram.com/artisanbean',
            'whatsapp' => '919820011223',
            'show_loyalty' => '1',
            'show_menu' => '1',
            'show_wifi' => '1',
            'show_feedback' => '1',
            'show_google_review' => '1',
            'show_offers' => '1',
            'show_socials' => '1',
            'loyalty_program_name' => 'Espresso Club',
            'loyalty_reward_title' => 'Complimentary Pour-Over',
            'loyalty_stamps_required' => 6,
            'wifi_ssid' => 'ArtisanBean_Guest',
            'wifi_password' => 'brew2026',
            'wifi_security' => 'WPA2',
            'generate_branch_qrs' => '1',
            'default_tag_type' => 'hybrid',
            'nfc_batch_code' => 'PILOT-2026-01',
            'nfc_tag_uids' => 'NTAG215-ABC-01, NTAG215-ABC-02',
        ]);

        $tenant = Tenant::where('slug', 'artisan-bean')->firstOrFail();
        $response->assertRedirect(route('admin.businesses.show', ['tenant' => $tenant->id, 'tab' => 'overview']));
        $response->assertSessionHas('flash_invitation_url');

        $this->assertEquals('Pune', $tenant->city);
        $this->assertEquals('411001', $tenant->pin_code);
        $this->assertStringStartsWith('/storage/tenants/' . $tenant->id . '/branding/', (string) $tenant->logo_url);
        $this->assertStringStartsWith('/storage/tenants/' . $tenant->id . '/branding/', (string) $tenant->cover_image_url);

        $branches = Branch::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->get();
        $this->assertCount(2, $branches);
        $this->assertEquals('08:00 AM', $branches->firstWhere('code', 'KPK')->opening_hours);

        $sub = TenantSubscription::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertEquals(2499, $sub->amount_inr);
        $this->assertEquals('UTR99887766', $sub->gateway_reference);

        $program = LoyaltyProgram::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertEquals('Espresso Club', $program->name);
        $this->assertEquals(6, $program->stamps_required);

        $tags = QrCode::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->get();
        $this->assertCount(4, $tags); // 2 branch standees + 2 NFC UID tags
        $this->assertTrue($tags->contains('tag_uid', 'NTAG215-ABC-01'));

        $owner = $tenant->owner()->firstOrFail();
        $this->assertFalse($owner->is_active);
        $this->assertSame(1, OwnerInvitation::where('tenant_id', $tenant->id)->count());

        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->id,
            'user_id' => $admin->id,
            'action' => 'tenant.created_by_admin',
        ]);

        // Public storefront & QR tag route work immediately
        $this->get(route('public.business', ['slug' => 'artisan-bean']))->assertOk()->assertSee('Artisan Bean Collective');
        $firstTag = $tags->first();
        $this->get(route('public.tag', ['token' => $firstTag->token]))->assertOk();

        // SVG Download & Printable QR Stand work
        $this->actingAs($admin)
            ->get(route('admin.businesses.qr.download', [$tenant, $firstTag]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');

        $this->actingAs($admin)
            ->get(route('admin.businesses.qr.poster', [$tenant, $firstTag]))
            ->assertOk()
            ->assertSee('Artisan Bean Collective');
    }

    public function test_super_admin_can_onboard_resort_with_complimentary_plan_and_concierge_services(): void
    {
        $admin = $this->createSuperAdmin();
        PlanFeatureService::ensureDefaultPlans();
        $pro = SubscriptionPlan::where('slug', 'pro')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.businesses.store'), [
            'name' => 'Sahyadri Mist Resort',
            'category' => 'resort',
            'owner_name' => 'Vikram Deshmukh',
            'owner_phone' => '+91 98220 55443',
            'owner_email' => 'vikram@sahyadrimist.in',
            'branches' => [
                ['name' => 'Main Hilltop Wing', 'city' => 'Lonavala'],
            ],
            'subscription_plan_id' => $pro->id,
            'subscription_mode' => 'complimentary',
            'billing_cycle' => 'yearly',
            'workspace_status' => 'active',
            'primary_color' => '#1F262A',
            'accent_color' => '#C1A580',
            'show_menu' => '1',
            'show_wifi' => '1',
            'show_feedback' => '1',
            'show_hotel_services' => '1',
            'hotel_breakfast_timings' => '7:30 AM – 10:30 AM',
            'hotel_checkout_time' => '11:30 AM',
            'hotel_reception_phone' => '+91 2114 270000',
            'generate_branch_qrs' => '1',
        ])->assertRedirect();

        $resort = Tenant::where('slug', 'sahyadri-mist-resort')->firstOrFail();
        $this->assertTrue($resort->isHotel());
        $this->assertEquals('7:30 AM – 10:30 AM', $resort->industryConfig()['breakfast_timings']);

        $sub = TenantSubscription::withoutGlobalScope('tenant')->where('tenant_id', $resort->id)->firstOrFail();
        $this->assertTrue($sub->is_complimentary);
        $this->assertEquals(0, $sub->amount_inr);
    }

    public function test_duplicate_slug_plan_branch_limit_and_existing_owner_email_are_rejected_safely(): void
    {
        $admin = $this->createSuperAdmin();
        PlanFeatureService::ensureDefaultPlans();
        $starter = SubscriptionPlan::where('slug', 'starter')->firstOrFail(); // max_branches = 1

        $existingTenant = Tenant::create([
            'name' => 'Existing Roastery',
            'slug' => 'existing-roastery',
            'category' => 'cafe',
            'status' => 'active',
            'is_approved' => true,
            'is_published' => true,
        ]);

        $existingOwner = User::create([
            'tenant_id' => $existingTenant->id,
            'name' => 'Existing Owner',
            'email' => 'owner@existing.in',
            'role' => UserRole::BusinessOwner,
            'password' => Hash::make('OwnerPass99!'),
            'is_active' => true,
        ]);

        // Pre-check JSON endpoint reports conflict
        $this->actingAs($admin)
            ->getJson(route('admin.businesses.check_owner_email', ['email' => 'owner@existing.in']))
            ->assertOk()
            ->assertJson(['available' => false, 'status' => 'conflict']);

        // Reject duplicate slug, existing owner email, and exceeding Starter max_branches
        $this->actingAs($admin)->post(route('admin.businesses.store'), [
            'name' => 'Duplicate Attempt',
            'category' => 'cafe',
            'slug' => 'existing-roastery',
            'owner_name' => 'Hijack Attempt',
            'owner_phone' => '+91 98200 00001',
            'owner_email' => 'owner@existing.in',
            'branches' => [
                ['name' => 'Branch One'],
                ['name' => 'Branch Two'],
            ],
            'subscription_plan_id' => $starter->id,
            'subscription_mode' => 'trial',
            'billing_cycle' => 'monthly',
            'primary_color' => '#183A32',
            'accent_color' => '#C1A580',
        ])->assertSessionHasErrors(['owner_email', 'branches', 'slug']);

        // Verify original owner and tenant remain untouched
        $this->assertEquals($existingTenant->id, $existingOwner->fresh()->tenant_id);
        $this->assertDatabaseMissing('tenants', ['name' => 'Duplicate Attempt']);
    }

    public function test_owner_invitation_activation_and_one_time_replay_protection(): void
    {
        $admin = $this->createSuperAdmin();
        PlanFeatureService::ensureDefaultPlans();
        $growth = SubscriptionPlan::where('slug', 'growth')->firstOrFail();

        $response = $this->actingAs($admin)->post(route('admin.businesses.store'), [
            'name' => 'Velvet Crust Bakery',
            'category' => 'bakery',
            'owner_name' => 'Meera Joshi',
            'owner_phone' => '+91 98200 77665',
            'owner_email' => 'meera@velvetcrust.in',
            'branches' => [['name' => 'Main Bakery']],
            'subscription_plan_id' => $growth->id,
            'subscription_mode' => 'trial',
            'billing_cycle' => 'monthly',
            'primary_color' => '#5C2C26',
            'accent_color' => '#C1A580',
        ]);

        $inviteUrl = session('flash_invitation_url');
        $this->assertNotEmpty($inviteUrl);
        $token = basename((string) parse_url($inviteUrl, PHP_URL_PATH));

        // Log out admin so public owner accepts link cleanly
        auth()->logout();

        $this->get(route('owner_invite.show', ['token' => $token]))
            ->assertOk()
            ->assertSee('Activate your business workspace')
            ->assertSee('meera@velvetcrust.in');

        // Reject weak password
        $this->post(route('owner_invite.accept', ['token' => $token]), [
            'name' => 'Meera Joshi',
            'phone' => '+91 98200 77665',
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ])->assertSessionHasErrors('password');

        // Accept with strong password
        $this->post(route('owner_invite.accept', ['token' => $token]), [
            'name' => 'Meera Joshi',
            'phone' => '+91 98200 77665',
            'password' => 'VelvetOwner99!',
            'password_confirmation' => 'VelvetOwner99!',
        ])->assertRedirect(route('merchant.setup'));

        $owner = User::where('email', 'meera@velvetcrust.in')->firstOrFail();
        $this->assertTrue($owner->is_active);
        $this->assertNotNull($owner->email_verified_at);

        // Reusing the same token must be rejected
        auth()->logout();
        $this->get(route('owner_invite.show', ['token' => $token]))
            ->assertOk()
            ->assertSee('This invitation has already been used');

        $this->post(route('owner_invite.accept', ['token' => $token]), [
            'name' => 'Replay',
            'password' => 'ReplayPass99!',
            'password_confirmation' => 'ReplayPass99!',
        ])->assertSessionHasErrors('token');

        // Expired token rejected
        $tenant = $owner->tenant;
        $issued = app(OwnerInvitationService::class)->issue($tenant, $owner, $admin, -1);
        $this->get(route('owner_invite.show', ['token' => $issued['plain_token']]))
            ->assertOk()
            ->assertSee('This activation link has expired');
    }

    public function test_audited_support_session_enforces_tenant_isolation_and_restores_super_admin(): void
    {
        $admin = $this->createSuperAdmin();

        $tenantA = Tenant::create([
            'name' => 'Cafe Alpha',
            'slug' => 'cafe-alpha',
            'category' => 'cafe',
            'status' => 'active',
            'is_approved' => true,
            'is_published' => true,
        ]);
        $branchA = Branch::create(['tenant_id' => $tenantA->id, 'name' => 'Alpha Main', 'code' => 'ALP1']);
        $ownerA = User::create([
            'tenant_id' => $tenantA->id,
            'branch_id' => $branchA->id,
            'name' => 'Alpha Owner',
            'email' => 'owner@alpha.in',
            'role' => UserRole::BusinessOwner,
            'password' => Hash::make('AlphaPass99!'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $tenantB = Tenant::create([
            'name' => 'Cafe Beta',
            'slug' => 'cafe-beta',
            'category' => 'cafe',
            'status' => 'active',
            'is_approved' => true,
            'is_published' => true,
        ]);
        $branchB = Branch::create(['tenant_id' => $tenantB->id, 'name' => 'Beta Main', 'code' => 'BET1']);

        // Enter audited support session for Tenant A
        $this->actingAs($admin)->post(route('admin.businesses.support_access', $tenantA), [
            'reason' => 'Assisting Alpha Owner with initial setup verification',
        ])->assertRedirect(route('merchant.dashboard'));

        $this->assertEquals($ownerA->id, auth()->id());
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenantA->id,
            'user_id' => $admin->id,
            'action' => 'support.session_started',
        ]);

        // Banner shows inside merchant workspace
        $this->get(route('merchant.dashboard'))
            ->assertOk()
            ->assertSee('Audited Support Session active for Cafe Alpha')
            ->assertSee('Exit Support Session');

        // Strictly isolated from Tenant B and blocked from Super Admin mutations
        $this->patch(route('merchant.branches.toggle', $branchB))->assertNotFound();
        $this->post(route('admin.businesses.store'), [])->assertForbidden();

        // Exit cleanly restores Super Admin
        $this->post(route('support_session.exit'))
            ->assertRedirect(route('admin.businesses.show', ['tenant' => $tenantA->id]));

        $this->assertEquals($admin->id, auth()->id());
        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenantA->id,
            'user_id' => $admin->id,
            'action' => 'support.session_ended',
        ]);
    }

    public function test_edit_suspend_safe_archive_restore_and_rbac_blocking(): void
    {
        $admin = $this->createSuperAdmin();

        $tenant = Tenant::create([
            'name' => 'Lotus Tea House',
            'slug' => 'lotus-tea',
            'category' => 'cafe',
            'status' => 'active',
            'is_approved' => true,
            'is_published' => true,
        ]);
        $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Lotus Main', 'code' => 'LTH1']);
        $owner = User::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'name' => 'Owner Tea',
            'email' => 'owner@lotustea.in',
            'role' => UserRole::BusinessOwner,
            'password' => Hash::make('TeaOwner99!'),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        // Non-admin blocked from /admin/businesses
        $this->actingAs($owner)
            ->post(route('admin.businesses.store'), [])
            ->assertForbidden();

        // Admin edit updates business profile & audit log
        $this->actingAs($admin)->put(route('admin.businesses.update', $tenant), [
            'name' => 'Lotus Botanical Tea House',
            'category' => 'cafe',
            'slug' => 'lotus-tea',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'pin_code' => '400001',
            'primary_color' => '#183A32',
            'accent_color' => '#A88B63',
            'show_menu' => '1',
        ])->assertRedirect(route('admin.businesses.show', ['tenant' => $tenant->id, 'tab' => 'overview']));

        $this->assertEquals('Lotus Botanical Tea House', $tenant->fresh()->name);

        // Suspend pauses public storefront
        $this->actingAs($admin)->patch(route('admin.businesses.status', $tenant), ['action' => 'suspend'])
            ->assertRedirect();
        $this->get(route('public.business', ['slug' => 'lotus-tea']))->assertNotFound();

        // Safe archive sets archived_at without deleting tenant or branches
        $this->actingAs($admin)->patch(route('admin.businesses.status', $tenant), ['action' => 'archive'])
            ->assertRedirect();
        $this->assertNotNull($tenant->fresh()->archived_at);
        $this->assertDatabaseHas('branches', ['id' => $branch->id, 'tenant_id' => $tenant->id]);

        // Excluded from default directory, visible under archived filter
        $this->actingAs($admin)
            ->get(route('admin.businesses.index'))
            ->assertOk()
            ->assertDontSee('/b/lotus-tea');

        $this->actingAs($admin)
            ->get(route('admin.businesses.index', ['status' => 'archived']))
            ->assertOk()
            ->assertSee('Lotus Botanical Tea House');

        // Restore re-enables public storefront cleanly
        $this->actingAs($admin)->patch(route('admin.businesses.status', $tenant), ['action' => 'restore'])
            ->assertRedirect();
        $this->assertNull($tenant->fresh()->archived_at);
        $this->actingAs($admin)->patch(route('admin.businesses.status', $tenant), ['action' => 'activate'])
            ->assertRedirect();

        $this->get(route('public.business', ['slug' => 'lotus-tea']))->assertOk()->assertSee('Lotus Botanical Tea House');
    }
}
