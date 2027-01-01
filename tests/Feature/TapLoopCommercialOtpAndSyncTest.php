<?php

namespace Tests\Feature;

use App\Mail\CustomerOtpMail;
use App\Models\CustomerCard;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class TapLoopCommercialOtpAndSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_https_email_otp_resend_api_smtp_fallback_and_zero_leakage(): void
    {
        $this->seed();

        config([
            'taploop.otp.transport' => 'resend',
            'taploop.otp.dev_expose_code' => true,
            'taploop.otp.resend.api_key' => 're_test_key_123',
            'taploop.otp.resend.endpoint' => 'https://api.resend.com',
        ]);

        // 1. Provider HTTP error returns 502 and deletes pending OTP row
        // 2. Successful HTTPS Resend API dispatch NEVER leaks dev_code and masks email
        $sendAttempts = 0;
        $capturedCode = null;
        Http::fake(function ($request) use (&$sendAttempts, &$capturedCode) {
            if (str_contains($request->url(), 'api.resend.com/emails')) {
                $sendAttempts++;
                if ($sendAttempts === 1) {
                    return Http::response(['message' => 'Invalid API key'], 401);
                }

                $body = $request->data();
                if (preg_match('/\b(\d{6})\b/', (string) ($body['text'] ?? ''), $m)) {
                    $capturedCode = $m[1];
                }

                return Http::response(['id' => 're_msg_001'], 200);
            }

            return Http::response([], 404);
        });

        $failRes = $this->postJson('/customer/otp/send', [
            'email' => 'riya.kulkarni@example.com',
            'purpose' => 'register',
            'tenant_slug' => 'verve-roasters',
        ]);
        $failRes->assertStatus(502)->assertJsonPath('ok', false);
        $this->assertDatabaseMissing('otp_codes', ['email' => 'riya.kulkarni@example.com']);

        RateLimiter::clear('otp-email-daily:' . sha1('riya.kulkarni@example.com'));
        RateLimiter::clear('otp-email-cooldown:' . sha1('riya.kulkarni@example.com'));

        $sendRes = $this->postJson('/customer/otp/send', [
            'email' => 'RIYA.KULKARNI@example.com',
            'purpose' => 'register',
            'tenant_slug' => 'verve-roasters',
        ]);

        $sendRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('provider', 'resend_http')
            ->assertJsonMissingPath('dev_code');

        $this->assertStringContainsString('@example.com', (string) $sendRes->json('masked_email'));
        $this->assertNotNull($capturedCode);

        // Wrong code fails verification
        $this->postJson('/customer/otp/verify', [
            'email' => 'riya.kulkarni@example.com',
            'code' => '000000',
            'purpose' => 'register',
            'name' => 'Riya Kulkarni',
            'join_token' => 'ENROLL-VERVE-CLUB',
        ])->assertStatus(422)->assertJsonPath('ok', false);
        $this->assertGuest();

        // Valid 6-digit OTP registers email-verified customer & activates loyalty card
        $verifyRes = $this->postJson('/customer/otp/verify', [
            'email' => 'riya.kulkarni@example.com',
            'code' => $capturedCode,
            'purpose' => 'register',
            'name' => 'Riya Kulkarni',
            'marketing_consent' => true,
            'join_token' => 'ENROLL-VERVE-CLUB',
            'tenant_slug' => 'verve-roasters',
        ]);

        $verifyRes->assertOk()->assertJsonPath('ok', true);
        $this->assertAuthenticated();

        $user = User::where('email', 'riya.kulkarni@example.com')->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->marketing_consent);
        $this->assertDatabaseHas('customer_cards', ['user_id' => $user->id]);
        $this->assertGreaterThanOrEqual(2, $user->notifications()->count());
    }

    public function test_laravel_smtp_mailable_renders_branded_html_otp_cleanly(): void
    {
        $this->seed();
        Mail::fake();

        config([
            'taploop.otp.transport' => 'auto',
            'taploop.otp.resend.api_key' => null,
            'taploop.otp.https_api.url' => null,
            'mail.default' => 'smtp',
        ]);

        $this->postJson('/customer/otp/send', [
            'email' => 'smtp.guest@example.com',
            'purpose' => 'register',
            'tenant_slug' => 'verve-roasters',
        ])->assertOk()->assertJsonPath('provider', 'mail:smtp');

        Mail::assertSent(CustomerOtpMail::class, function (CustomerOtpMail $mail) {
            return $mail->hasTo('smtp.guest@example.com') && $mail->venueName === 'Verve Roasters';
        });
    }

    public function test_invalid_otp_max_attempts_expired_replay_and_resend_cooldown(): void
    {
        $this->seed();
        config([
            'taploop.otp.transport' => 'dev',
            'taploop.otp.resend_cooldown_seconds' => 60,
            'taploop.otp.max_attempts' => 5,
            'taploop.otp.dev_expose_code' => true,
        ]);

        $otpRes = $this->postJson('/customer/otp/send', [
            'email' => 'cooldown.guest@example.com',
            'purpose' => 'register',
        ])->assertOk();

        $validCode = $otpRes->json('dev_code');
        $this->assertNotEmpty($validCode);

        // Immediate resend within 60s cooldown is rejected with 429 + retry_after
        $this->postJson('/customer/otp/send', [
            'email' => 'cooldown.guest@example.com',
            'purpose' => 'register',
            'is_resend' => true,
        ])->assertStatus(429)
            ->assertJsonPath('code', 'cooldown');

        // Exhaust 5 failed attempts -> locks code even against valid OTP afterward
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/customer/otp/verify', [
                'email' => 'cooldown.guest@example.com',
                'code' => '000001',
                'purpose' => 'register',
                'name' => 'Dev Test User',
            ])->assertStatus(422);
        }

        $this->postJson('/customer/otp/verify', [
            'email' => 'cooldown.guest@example.com',
            'code' => $validCode,
            'purpose' => 'register',
            'name' => 'Dev Test User',
        ])->assertStatus(422)->assertJsonPath('ok', false);

        // Expired & replay tests with distinct IP
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.21']);

        RateLimiter::clear('otp-email-cooldown:' . sha1('expired.guest@example.com'));
        $expRes = $this->postJson('/customer/otp/send', [
            'email' => 'expired.guest@example.com',
            'purpose' => 'register',
        ])->assertOk();
        $expCode = $expRes->json('dev_code');

        OtpCode::where('email', 'expired.guest@example.com')->update(['expires_at' => now()->subMinute()]);

        $this->postJson('/customer/otp/verify', [
            'email' => 'expired.guest@example.com',
            'code' => $expCode,
            'purpose' => 'register',
            'name' => 'Expired User',
        ])->assertStatus(422);

        // Replay protection test
        RateLimiter::clear('otp-email-cooldown:' . sha1('singleuse.guest@example.com'));
        $okRes = $this->postJson('/customer/otp/send', [
            'email' => 'singleuse.guest@example.com',
            'purpose' => 'register',
        ])->assertOk();
        $okCode = $okRes->json('dev_code');

        $this->postJson('/customer/otp/verify', [
            'email' => 'singleuse.guest@example.com',
            'code' => $okCode,
            'purpose' => 'register',
            'name' => 'Single Use User',
        ])->assertOk();

        auth()->logout();

        // Attempting to replay the already verified OTP fails
        $this->postJson('/customer/otp/verify', [
            'email' => 'singleuse.guest@example.com',
            'code' => $okCode,
            'purpose' => 'register',
            'name' => 'Single Use User',
        ])->assertStatus(422)->assertJsonPath('ok', false);
    }

    public function test_duplicate_registration_prevented_and_existing_customer_recovers_card_and_live_sync(): void
    {
        $this->seed();
        config(['taploop.otp.transport' => 'dev', 'taploop.otp.dev_expose_code' => true]);

        $staff = User::where('email', 'elena@ververoasters.com')->firstOrFail();

        // Step 1: Register brand-new customer via Email OTP & join Verve
        $r1 = $this->postJson('/customer/otp/send', ['email' => 'ananya@example.com', 'purpose' => 'register'])->assertOk();
        $this->postJson('/customer/otp/verify', [
            'email' => 'ananya@example.com',
            'code' => $r1->json('dev_code'),
            'purpose' => 'register',
            'name' => 'Ananya Deshmukh',
            'join_token' => 'ENROLL-VERVE-CLUB',
        ])->assertOk();

        $customer = User::where('email', 'ananya@example.com')->firstOrFail();
        $card = CustomerCard::withoutGlobalScope('tenant')->where('user_id', $customer->id)->firstOrFail();

        // Staff awards 2 stamps
        $this->actingAs($staff)->postJson('/staff/scanner/stamp', [
            'card_id' => $card->id,
            'stamps' => 2,
            'purchase_reference' => 'LIVE-SYNC-101',
        ])->assertOk();

        // Logout & recover account via Email OTP again (even using 'register' purpose must NOT create a duplicate user/card!)
        auth()->logout();
        RateLimiter::clear('otp-email-cooldown:' . sha1('ananya@example.com'));
        $r2 = $this->postJson('/customer/otp/send', ['email' => 'ANANYA@example.com', 'purpose' => 'register'])->assertOk();
        $this->postJson('/customer/otp/verify', [
            'email' => 'ananya@example.com',
            'code' => $r2->json('dev_code'),
            'purpose' => 'register',
            'name' => 'Ananya Deshmukh Duplicate Attempt',
            'join_token' => 'ENROLL-VERVE-CLUB',
        ])->assertOk();

        $this->assertSame(1, User::where('email', 'ananya@example.com')->count());
        $this->assertSame(1, CustomerCard::withoutGlobalScope('tenant')->where('user_id', $customer->id)->count());

        $this->actingAs($customer)
            ->getJson("/wallet/cards/{$card->id}/live")
            ->assertOk()
            ->assertJsonPath('current_stamps', 2);

        $this->actingAs($customer)
            ->getJson('/b/verve-roasters/loyalty/live')
            ->assertOk()
            ->assertJsonPath('authenticated', true)
            ->assertJsonPath('card.current_stamps', 2);

        // Cross-customer isolation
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
