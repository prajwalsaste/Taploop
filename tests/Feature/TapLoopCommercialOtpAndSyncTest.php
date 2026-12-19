<?php

namespace Tests\Feature;

use App\Models\CustomerCard;
use App\Models\LoyaltyProgram;
use App\Models\Tenant;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class TapLoopCommercialOtpAndSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_msg91_otp_success_failure_http200_error_and_zero_leakage(): void
    {
        $this->seed();

        config([
            'taploop.otp.provider' => 'msg91',
            'taploop.otp.dev_expose_code' => true,
            'taploop.otp.msg91.auth_key' => 'test_msg91_auth_key',
            'taploop.otp.msg91.template_id' => 'tpl_123456',
            'taploop.otp.msg91.base_url' => 'https://control.msg91.com/api/v5',
        ]);

        // 1. Provider failure (non-success JSON type) returns 502 and deletes pending OTP
        // 2. Subsequent successful MSG91 dispatch NEVER exposes dev_code and masks phone
        $sendAttempts = 0;
        $verifyAttempts = 0;
        Http::fake(function ($request) use (&$sendAttempts, &$verifyAttempts) {
            $url = $request->url();
            if (str_contains($url, '/otp/verify')) {
                $verifyAttempts++;
                if ($verifyAttempts === 1) {
                    // MSG91 returns HTTP 200 even when OTP is invalid ("type": "error")
                    return Http::response(['type' => 'error', 'message' => 'OTP not match'], 200);
                }

                return Http::response(['type' => 'success', 'message' => 'OTP verified success'], 200);
            }

            if (str_contains($url, '/otp')) {
                $sendAttempts++;
                if ($sendAttempts === 1) {
                    return Http::response(['type' => 'error', 'message' => 'Invalid template_id'], 400);
                }

                return Http::response(['type' => 'success', 'request_id' => 'req_msg91_001'], 200);
            }

            return Http::response([], 404);
        });

        $failRes = $this->postJson('/customer/otp/send', [
            'phone' => '9876501122',
            'purpose' => 'register',
            'tenant_slug' => 'verve-roasters',
        ]);
        $failRes->assertStatus(502)->assertJsonPath('ok', false);
        $this->assertDatabaseMissing('otp_codes', ['phone' => '+919876501122']);

        RateLimiter::clear('otp-daily-phone:' . sha1('+919876501122'));
        RateLimiter::clear('otp-cooldown:' . sha1('+919876501122'));

        $sendRes = $this->postJson('/customer/otp/send', [
            'phone' => '9876501122',
            'purpose' => 'register',
            'tenant_slug' => 'verve-roasters',
        ]);

        $sendRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('provider', 'msg91')
            ->assertJsonPath('masked_phone', '+91 ••••••1122')
            ->assertJsonMissingPath('dev_code');

        // 3. HTTP 200 {"type":"error"} from MSG91 verify MUST fail verification cleanly
        $this->postJson('/customer/otp/verify', [
            'phone' => '+919876501122',
            'code' => '999999',
            'purpose' => 'register',
            'name' => 'Riya Kulkarni',
            'join_token' => 'ENROLL-VERVE-CLUB',
        ])->assertStatus(422)->assertJsonPath('ok', false);
        $this->assertGuest();

        // 4. Valid MSG91 verification creates verified customer, membership card, and real notifications
        $verifyRes = $this->postJson('/customer/otp/verify', [
            'phone' => '+919876501122',
            'code' => '448822',
            'purpose' => 'register',
            'name' => 'Riya Kulkarni',
            'marketing_consent' => true,
            'join_token' => 'ENROLL-VERVE-CLUB',
            'tenant_slug' => 'verve-roasters',
        ]);

        $verifyRes->assertOk()->assertJsonPath('ok', true);
        $this->assertAuthenticated();

        $user = User::where('phone', '+919876501122')->firstOrFail();
        $this->assertNotNull($user->mobile_verified_at);
        $this->assertTrue($user->marketing_consent);
        $this->assertDatabaseHas('customer_cards', ['user_id' => $user->id]);
        $this->assertGreaterThanOrEqual(2, $user->notifications()->count());
    }

    public function test_invalid_otp_max_attempts_expired_replay_and_resend_cooldown(): void
    {
        $this->seed();
        config(['taploop.otp.provider' => 'dev', 'taploop.otp.resend_cooldown_seconds' => 60, 'taploop.otp.max_attempts' => 5]);

        $otpRes = $this->postJson('/customer/otp/send', [
            'phone' => '9876512345',
            'purpose' => 'register',
        ])->assertOk();

        $validCode = $otpRes->json('dev_code');
        $this->assertNotEmpty($validCode);

        // Immediate resend within 60s cooldown is rejected with 429 + retry_after
        $this->postJson('/customer/otp/send', [
            'phone' => '9876512345',
            'purpose' => 'register',
            'is_resend' => true,
        ])->assertStatus(429)
            ->assertJsonPath('code', 'cooldown');

        // Exhaust 5 failed verification attempts -> locks code even against valid OTP afterward
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/customer/otp/verify', [
                'phone' => '+919876512345',
                'code' => '000001',
                'purpose' => 'register',
                'name' => 'Dev Test User',
            ])->assertStatus(422);
        }

        $this->postJson('/customer/otp/verify', [
            'phone' => '+919876512345',
            'code' => $validCode,
            'purpose' => 'register',
            'name' => 'Dev Test User',
        ])->assertStatus(422)->assertJsonPath('ok', false);

        // Expired & replay tests executed with distinct client IP to verify OTP logic independently of per-IP 12/min route throttle
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.21']);

        RateLimiter::clear('otp-cooldown:' . sha1('+919876598765'));
        $expRes = $this->postJson('/customer/otp/send', [
            'phone' => '9876598765',
            'purpose' => 'register',
        ])->assertOk();
        $expCode = $expRes->json('dev_code');

        \App\Models\OtpCode::where('phone', '+919876598765')->update(['expires_at' => now()->subMinute()]);

        $this->postJson('/customer/otp/verify', [
            'phone' => '+919876598765',
            'code' => $expCode,
            'purpose' => 'register',
            'name' => 'Expired User',
        ])->assertStatus(422);

        // Replay protection test
        RateLimiter::clear('otp-cooldown:' . sha1('+919876544332'));
        $okRes = $this->postJson('/customer/otp/send', [
            'phone' => '9876544332',
            'purpose' => 'register',
        ])->assertOk();
        $okCode = $okRes->json('dev_code');

        $this->postJson('/customer/otp/verify', [
            'phone' => '+919876544332',
            'code' => $okCode,
            'purpose' => 'register',
            'name' => 'Single Use User',
        ])->assertOk();

        auth()->logout();

        // Attempting to replay the already verified OTP fails
        $this->postJson('/customer/otp/verify', [
            'phone' => '+919876544332',
            'code' => $okCode,
            'purpose' => 'register',
            'name' => 'Single Use User',
        ])->assertStatus(422)->assertJsonPath('ok', false);
    }

    public function test_duplicate_registration_prevented_and_existing_customer_recovers_card_and_live_sync(): void
    {
        $this->seed();
        config(['taploop.otp.provider' => 'dev']);

        $staff = User::where('email', 'elena@ververoasters.com')->firstOrFail();

        // Step 1: Register brand-new customer via OTP & join Verve
        $r1 = $this->postJson('/customer/otp/send', ['phone' => '9811122334', 'purpose' => 'register'])->assertOk();
        $this->postJson('/customer/otp/verify', [
            'phone' => '+919811122334',
            'code' => $r1->json('dev_code'),
            'purpose' => 'register',
            'name' => 'Ananya Deshmukh',
            'join_token' => 'ENROLL-VERVE-CLUB',
        ])->assertOk();

        $customer = User::where('phone', '+919811122334')->firstOrFail();
        $card = CustomerCard::withoutGlobalScope('tenant')->where('user_id', $customer->id)->firstOrFail();

        // Staff awards 2 stamps -> customer balance updates and triggers live notification
        $this->actingAs($staff)->postJson('/staff/scanner/stamp', [
            'card_id' => $card->id,
            'stamps' => 2,
            'purchase_reference' => 'LIVE-SYNC-101',
        ])->assertOk();

        // Logout & recover account via OTP again (even using 'register' purpose must NOT create a duplicate user/card!)
        auth()->logout();
        $r2 = $this->postJson('/customer/otp/send', ['phone' => '09811122334', 'purpose' => 'register'])->assertOk();
        $this->postJson('/customer/otp/verify', [
            'phone' => '+919811122334',
            'code' => $r2->json('dev_code'),
            'purpose' => 'register',
            'name' => 'Ananya Deshmukh Duplicate Attempt',
            'join_token' => 'ENROLL-VERVE-CLUB',
        ])->assertOk();

        $this->assertSame(1, User::where('phone', '+919811122334')->count());
        $this->assertSame(1, CustomerCard::withoutGlobalScope('tenant')->where('user_id', $customer->id)->count());

        // Customer polls live endpoints and receives updated stamp balance (2)
        $this->actingAs($customer)
            ->getJson("/wallet/cards/{$card->id}/live")
            ->assertOk()
            ->assertJsonPath('current_stamps', 2);

        $this->actingAs($customer)
            ->getJson('/b/verve-roasters/loyalty/live')
            ->assertOk()
            ->assertJsonPath('authenticated', true)
            ->assertJsonPath('card.current_stamps', 2);

        // Tenant / cross-customer isolation on live card polling
        $otherCustomer = User::where('email', 'chloe@example.com')->firstOrFail();
        $this->actingAs($otherCustomer)
            ->getJson("/wallet/cards/{$card->id}/live")
            ->assertForbidden();
    }

    public function test_new_business_registration_email_verification_and_notification_bell(): void
    {
        $this->seed();

        $this->post('/register/business', [
            'business_name' => 'Monsoon Roastery',
            'category' => 'cafe',
            'branch_name' => 'Bandra West',
            'city' => 'Mumbai',
            'owner_name' => 'Kabir Rao',
            'email' => 'kabir@monsoonroastery.in',
            'phone' => '+919822334455',
            'password' => 'StrongPass!2026',
            'password_confirmation' => 'StrongPass!2026',
        ])->assertRedirect(route('merchant.setup'));

        $owner = User::where('email', 'kabir@monsoonroastery.in')->firstOrFail();
        $this->assertNull($owner->email_verified_at);

        $verifyUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            ['id' => $owner->id, 'hash' => sha1($owner->email)]
        );

        $this->actingAs($owner)->get($verifyUrl)->assertRedirect();
        $this->assertNotNull($owner->fresh()->email_verified_at);

        $this->actingAs($owner)
            ->getJson('/notifications')
            ->assertOk()
            ->assertJsonPath('ok', true);
    }
}
