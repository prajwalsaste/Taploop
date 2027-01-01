<?php

namespace App\Services;

use App\Exceptions\OtpException;
use App\Mail\CustomerOtpMail;
use App\Models\AuditLog;
use App\Models\OtpCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Throwable;

class OtpService
{
    public function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    public function isValidEmail(string $normalizedEmail): bool
    {
        return $normalizedEmail !== '' && filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function maskEmail(string $normalizedEmail): string
    {
        if (! str_contains($normalizedEmail, '@')) {
            return $normalizedEmail;
        }

        [$local, $domain] = explode('@', $normalizedEmail, 2);
        $len = strlen($local);
        if ($len <= 2) {
            $maskedLocal = substr($local, 0, 1) . '•';
        } else {
            $maskedLocal = substr($local, 0, 2) . str_repeat('•', min(5, max(2, $len - 3))) . substr($local, -1);
        }

        return $maskedLocal . '@' . $domain;
    }

    /**
     * Resolve transactional email delivery driver.
     * Prefers HTTPS API (Resend / configured webhook) on cloud hosts, falling back to Laravel SMTP.
     */
    public function resolveTransport(): string
    {
        $configured = strtolower(trim((string) config('taploop.otp.transport', 'auto')));
        $hasResend = ! empty(config('taploop.otp.resend.api_key'));
        $hasHttpsApi = ! empty(config('taploop.otp.https_api.url')) && ! empty(config('taploop.otp.https_api.api_key'));
        $mailer = strtolower((string) config('mail.default', 'log'));
        $hasRealMailer = in_array($mailer, ['smtp', 'ses', 'postmark', 'resend', 'failover', 'roundrobin'], true);

        if ($configured === 'resend') {
            if (! $hasResend && ! $hasRealMailer) {
                throw new RuntimeException('Resend email API key (RESEND_API_KEY) is not configured.');
            }

            return $hasResend ? 'resend_http' : 'mail:' . $mailer;
        }

        if ($configured === 'https') {
            if (! $hasHttpsApi) {
                throw new RuntimeException('HTTPS email API credentials are not configured.');
            }

            return 'https_api';
        }

        if ($configured === 'smtp') {
            if ($mailer !== 'smtp' && ! app()->environment(['local', 'testing'])) {
                throw new RuntimeException('SMTP mail transport is not active.');
            }

            return 'mail:smtp';
        }

        if ($configured === 'dev') {
            if (app()->isProduction() || ! app()->environment(['local', 'testing'])) {
                throw new RuntimeException('Development OTP mode is disabled in production.');
            }

            return 'dev';
        }

        // Auto transport resolution: HTTPS API first (Railway-friendly), then real SMTP/mailers, then local/testing dev
        if ($hasResend) {
            return 'resend_http';
        }
        if ($hasHttpsApi) {
            return 'https_api';
        }
        if ($hasRealMailer) {
            return 'mail:' . $mailer;
        }

        if (app()->environment(['local', 'testing']) && ! app()->isProduction()) {
            return $mailer === 'array' ? 'mail:array' : 'dev';
        }

        throw new RuntimeException('Transactional email OTP delivery is not configured. Set RESEND_API_KEY or MAIL_MAILER=smtp.');
    }

    /**
     * Issue a single-use 6-digit hashed email OTP with 60s resend cooldown and rate limits.
     *
     * @return array{ok: bool, message: string, masked_email: string, dev_code?: string, expires_in: int, cooldown: int, provider: string}
     */
    public function issue(
        string $rawEmail,
        string $purpose = 'login',
        ?string $ip = null,
        ?int $tenantId = null,
        bool $isResend = false,
        ?string $venueName = null
    ): array {
        $email = $this->normalizeEmail($rawEmail);
        if (! $this->isValidEmail($email)) {
            throw new OtpException(
                'Please enter a valid email address.',
                'invalid_email',
                422
            );
        }

        $cooldownSeconds = max(15, (int) config('taploop.otp.resend_cooldown_seconds', 60));
        $cooldownKey = 'otp-email-cooldown:' . sha1($email);
        if (RateLimiter::tooManyAttempts($cooldownKey, 1)) {
            $wait = RateLimiter::availableIn($cooldownKey);
            throw new OtpException(
                "Please wait {$wait} seconds before requesting another code.",
                'cooldown',
                429,
                $wait
            );
        }

        $dailyEmailLimit = max(3, (int) config('taploop.otp.daily_email_limit', 8));
        $dailyEmailKey = 'otp-email-daily:' . sha1($email);
        if (RateLimiter::tooManyAttempts($dailyEmailKey, $dailyEmailLimit)) {
            $wait = RateLimiter::availableIn($dailyEmailKey);
            $this->logAbuse('otp.email_daily_limit', $email, $ip, $tenantId);
            throw new OtpException(
                'Daily verification limit reached for this email address. Try again later.',
                'daily_limit',
                429,
                $wait
            );
        }

        $ipHourlyLimit = max(5, (int) config('taploop.otp.ip_hourly_limit', 15));
        $ipKey = 'otp-ip-hourly:' . sha1((string) ($ip ?? 'cli'));
        if (RateLimiter::tooManyAttempts($ipKey, $ipHourlyLimit)) {
            $wait = RateLimiter::availableIn($ipKey);
            $this->logAbuse('otp.ip_hourly_limit', $email, $ip, $tenantId);
            throw new OtpException(
                'Too many verification requests from your network. Please try again shortly.',
                'ip_rate_limit',
                429,
                $wait
            );
        }

        if ($tenantId !== null) {
            $tenantLimit = max(20, (int) config('taploop.otp.tenant_daily_limit', 200));
            $tenantKey = 'otp-tenant-daily:' . $tenantId;
            if (RateLimiter::tooManyAttempts($tenantKey, $tenantLimit)) {
                $wait = RateLimiter::availableIn($tenantKey);
                $this->logAbuse('otp.tenant_daily_limit', $email, $ip, $tenantId);
                throw new OtpException(
                    'Daily email verification quota reached for this business. Contact business support.',
                    'tenant_limit',
                    429,
                    $wait
                );
            }
            RateLimiter::hit($tenantKey, 86400);
        }

        RateLimiter::hit($dailyEmailKey, 86400);
        RateLimiter::hit($ipKey, 3600);

        $transport = $this->resolveTransport();
        $ttl = max(1, (int) config('taploop.otp.ttl_minutes', 5));
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // Invalidate previous unverified codes so only the newest OTP is valid
        OtpCode::where('email', $email)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->delete();

        $record = OtpCode::create([
            'tenant_id' => $tenantId,
            'phone' => null,
            'email' => $email,
            'purpose' => $purpose,
            'channel' => 'email',
            'code_hash' => Hash::make($code),
            'provider' => $transport,
            'attempts' => 0,
            'resend_count' => $isResend ? 1 : 0,
            'last_sent_at' => now(),
            'expires_at' => now()->addMinutes($ttl),
            'ip_address' => $ip,
        ]);

        try {
            $this->dispatchEmail($transport, $email, $code, $ttl, $venueName);
        } catch (Throwable $e) {
            $record->delete();
            if ($e instanceof OtpException) {
                throw $e;
            }
            if ($e instanceof RuntimeException) {
                throw $e;
            }
            throw new OtpException('Unable to deliver verification email. Check mail provider configuration.', 'provider_error', 502);
        }

        RateLimiter::hit($cooldownKey, $cooldownSeconds);

        $masked = $this->maskEmail($email);
        $isDev = $transport === 'dev';

        $payload = [
            'ok' => true,
            'message' => $isDev
                ? "Local dev OTP generated for {$masked}."
                : "Verification code sent to {$masked}. Check your inbox and spam folder.",
            'masked_email' => $masked,
            'expires_in' => $ttl * 60,
            'cooldown' => $cooldownSeconds,
            'provider' => $transport,
        ];

        // Strictly limited to local/testing when explicitly enabled; never exposed in production or logs
        if (! app()->isProduction() && app()->environment(['local', 'testing']) && config('taploop.otp.dev_expose_code') && in_array($transport, ['dev', 'mail:array'], true)) {
            $payload['dev_code'] = $code;
        }

        return $payload;
    }

    /**
     * Verify a 6-digit single-use email OTP securely with attempt caps and expiry check.
     *
     * @return array{ok: bool, reason: string, message: string, remaining_attempts?: int}
     */
    public function verifyWithResult(string $rawEmail, string $code, string $purpose = 'login'): array
    {
        $email = $this->normalizeEmail($rawEmail);
        $rateKey = 'otp-email-verify:' . sha1($email);
        if (RateLimiter::tooManyAttempts($rateKey, 10)) {
            $wait = RateLimiter::availableIn($rateKey);
            throw new OtpException(
                "Too many invalid attempts. Wait {$wait} seconds and request a new code.",
                'verify_locked',
                429,
                $wait
            );
        }

        return DB::transaction(function () use ($email, $code, $purpose, $rateKey): array {
            $record = OtpCode::where('email', $email)
                ->where('purpose', $purpose)
                ->whereNull('verified_at')
                ->latest()
                ->lockForUpdate()
                ->first();

            if (! $record) {
                RateLimiter::hit($rateKey, 600);

                return [
                    'ok' => false,
                    'reason' => 'not_found',
                    'message' => 'Invalid or already used verification code. Please request a fresh OTP.',
                ];
            }

            if ($record->expires_at->isPast()) {
                RateLimiter::hit($rateKey, 600);

                return [
                    'ok' => false,
                    'reason' => 'expired',
                    'message' => 'This verification code has expired. Tap Resend Code for a new OTP.',
                ];
            }

            $maxAttempts = max(1, (int) config('taploop.otp.max_attempts', 5));
            if ($record->attempts >= $maxAttempts) {
                RateLimiter::hit($rateKey, 600);

                return [
                    'ok' => false,
                    'reason' => 'max_attempts',
                    'message' => 'Maximum verification attempts reached for this code. Please request a new OTP.',
                ];
            }

            $cleanCode = trim($code);
            if (! preg_match('/^\d{6}$/', $cleanCode) || ! Hash::check($cleanCode, $record->code_hash)) {
                $record->increment('attempts');
                RateLimiter::hit($rateKey, 600);
                $remaining = max(0, $maxAttempts - $record->attempts);

                return [
                    'ok' => false,
                    'reason' => 'mismatch',
                    'remaining_attempts' => $remaining,
                    'message' => $remaining > 0
                        ? "Incorrect 6-digit code. {$remaining} " . ($remaining === 1 ? 'attempt' : 'attempts') . ' remaining.'
                        : 'Maximum verification attempts reached for this code. Please request a new OTP.',
                ];
            }

            // Single-use invalidation
            $record->update(['verified_at' => now()]);
            RateLimiter::clear($rateKey);

            return [
                'ok' => true,
                'reason' => 'verified',
                'message' => 'Email verified successfully.',
            ];
        });
    }

    private function dispatchEmail(string $transport, string $email, string $code, int $ttlMinutes, ?string $venueName): void
    {
        if ($transport === 'dev') {
            return;
        }

        $mailable = new CustomerOtpMail($code, $ttlMinutes, $venueName);
        $fromAddress = (string) config('mail.from.address', 'noreply@taploop.app');
        $fromName = (string) config('mail.from.name', 'TapLoop');

        if ($transport === 'resend_http') {
            $apiKey = (string) config('taploop.otp.resend.api_key');
            $endpoint = (string) config('taploop.otp.resend.endpoint', 'https://api.resend.com');
            $html = view('emails.customer-otp', [
                'code' => $code,
                'ttlMinutes' => $ttlMinutes,
                'venueName' => $venueName,
            ])->render();
            $subject = ($venueName ? "{$venueName} · TapLoop" : 'TapLoop') . " — {$code} is your verification code";

            $response = Http::withToken($apiKey)
                ->timeout(10)
                ->acceptJson()
                ->post($endpoint . '/emails', [
                    'from' => "{$fromName} <{$fromAddress}>",
                    'to' => [$email],
                    'subject' => $subject,
                    'html' => $html,
                    'text' => "Your TapLoop verification code is {$code}. It expires in {$ttlMinutes} minutes.",
                ]);

            if (! $response->successful()) {
                throw new OtpException('Email provider rejected delivery request.', 'provider_error', 502);
            }

            return;
        }

        if ($transport === 'https_api') {
            $url = (string) config('taploop.otp.https_api.url');
            $apiKey = (string) config('taploop.otp.https_api.api_key');
            $html = view('emails.customer-otp', [
                'code' => $code,
                'ttlMinutes' => $ttlMinutes,
                'venueName' => $venueName,
            ])->render();

            $response = Http::withToken($apiKey)
                ->timeout(10)
                ->acceptJson()
                ->post($url, [
                    'from' => $fromAddress,
                    'from_name' => $fromName,
                    'to' => $email,
                    'subject' => "TapLoop verification code: {$code}",
                    'html' => $html,
                    'text' => "Your TapLoop verification code is {$code}. Valid for {$ttlMinutes} minutes.",
                ]);

            if (! $response->successful()) {
                throw new OtpException('Transactional email API returned an error.', 'provider_error', 502);
            }

            return;
        }

        if (str_starts_with($transport, 'mail:')) {
            $mailer = substr($transport, 5);
            Mail::mailer($mailer)->to($email)->send($mailable);
        }
    }

    private function logAbuse(string $event, string $email, ?string $ip, ?int $tenantId): void
    {
        AuditLog::record(
            action: $event,
            description: 'Email OTP rate limit triggered for ' . $this->maskEmail($email) . ' from IP ' . ($ip ?? 'unknown'),
            tenantId: $tenantId,
        );
    }
}
