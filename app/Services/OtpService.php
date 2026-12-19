<?php

namespace App\Services;

use App\Contracts\OtpProviderInterface;
use App\Exceptions\OtpException;
use App\Models\AuditLog;
use App\Models\OtpCode;
use App\Services\Otp\DevLogOtpProvider;
use App\Services\Otp\DevOtpProvider;
use App\Services\Otp\Msg91OtpProvider;
use App\Services\Otp\SmsOtpProvider;
use App\Services\Otp\WhatsAppOtpProvider;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

class OtpService
{
    public function resolveProvider(): OtpProviderInterface
    {
        $configured = strtolower((string) config('taploop.otp.provider', 'dev'));

        return match ($configured) {
            'msg91' => new Msg91OtpProvider,
            'whatsapp' => new WhatsAppOtpProvider,
            'sms' => new SmsOtpProvider,
            'dev' => $this->resolveDevProvider(DevOtpProvider::class),
            'log_dev' => $this->resolveDevProvider(DevLogOtpProvider::class),
            default => throw new RuntimeException("Unsupported OTP provider '{$configured}'."),
        };
    }

    /**
     * @param  class-string<OtpProviderInterface>  $class
     */
    private function resolveDevProvider(string $class): OtpProviderInterface
    {
        if (app()->isProduction() || ! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('No production SMS/WhatsApp OTP provider is configured.');
        }

        return new $class;
    }

    public function normalizePhone(string $phone): string
    {
        $cleaned = preg_replace('/[^\d+]/', '', trim($phone)) ?? '';
        if ($cleaned === '') {
            return '';
        }

        if (! str_starts_with($cleaned, '+')) {
            if (strlen($cleaned) === 11 && str_starts_with($cleaned, '0')) {
                $cleaned = '+91' . substr($cleaned, 1);
            } elseif (strlen($cleaned) === 10) {
                $cleaned = '+91' . $cleaned;
            } elseif (strlen($cleaned) === 12 && str_starts_with($cleaned, '91')) {
                $cleaned = '+' . $cleaned;
            } else {
                $cleaned = '+' . $cleaned;
            }
        }

        return $cleaned;
    }

    public function isValidPhone(string $normalizedPhone): bool
    {
        if (str_starts_with($normalizedPhone, '+91')) {
            return (bool) preg_match('/^\+91[6-9]\d{9}$/', $normalizedPhone);
        }

        return (bool) preg_match('/^\+[1-9]\d{7,14}$/', $normalizedPhone);
    }

    public function maskPhone(string $normalizedPhone): string
    {
        $len = strlen($normalizedPhone);
        if ($len <= 6) {
            return $normalizedPhone;
        }

        $prefix = str_starts_with($normalizedPhone, '+91') ? '+91 ' : substr($normalizedPhone, 0, 3) . ' ';

        return $prefix . str_repeat('•', max(4, $len - 7)) . substr($normalizedPhone, -4);
    }

    /**
     * @return array{ok: bool, message: string, masked_phone: string, dev_code?: string, expires_in: int, cooldown: int, provider: string}
     */
    public function issue(
        string $rawPhone,
        string $purpose = 'login',
        ?string $ip = null,
        ?int $tenantId = null,
        bool $isResend = false
    ): array {
        $phone = $this->normalizePhone($rawPhone);
        if (! $this->isValidPhone($phone)) {
            throw new OtpException(
                'Please enter a valid 10-digit Indian mobile number (+91) or international number.',
                'invalid_phone',
                422
            );
        }

        $cooldownSeconds = max(15, (int) config('taploop.otp.resend_cooldown_seconds', 60));
        $cooldownKey = 'otp-cooldown:' . sha1($phone);
        if (RateLimiter::tooManyAttempts($cooldownKey, 1)) {
            $wait = RateLimiter::availableIn($cooldownKey);
            throw new OtpException(
                "Please wait {$wait} seconds before requesting another OTP.",
                'cooldown',
                429,
                $wait
            );
        }

        $dailyPhoneLimit = max(3, (int) config('taploop.otp.daily_phone_limit', 8));
        $dailyPhoneKey = 'otp-daily-phone:' . sha1($phone);
        if (RateLimiter::tooManyAttempts($dailyPhoneKey, $dailyPhoneLimit)) {
            $wait = RateLimiter::availableIn($dailyPhoneKey);
            $this->logAbuse('otp.phone_daily_limit', $phone, $ip, $tenantId);
            throw new OtpException(
                'Daily OTP limit reached for this mobile number. Try again later.',
                'daily_limit',
                429,
                $wait
            );
        }

        $ipHourlyLimit = max(5, (int) config('taploop.otp.ip_hourly_limit', 15));
        $ipKey = 'otp-ip-hourly:' . sha1((string) ($ip ?? 'cli'));
        if (RateLimiter::tooManyAttempts($ipKey, $ipHourlyLimit)) {
            $wait = RateLimiter::availableIn($ipKey);
            $this->logAbuse('otp.ip_hourly_limit', $phone, $ip, $tenantId);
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
                $this->logAbuse('otp.tenant_daily_limit', $phone, $ip, $tenantId);
                throw new OtpException(
                    'Daily SMS verification quota reached for this business. Contact business support.',
                    'tenant_limit',
                    429,
                    $wait
                );
            }
            RateLimiter::hit($tenantKey, 86400);
        }

        RateLimiter::hit($dailyPhoneKey, 86400);
        RateLimiter::hit($ipKey, 3600);

        $provider = $this->resolveProvider();
        $ttl = max(1, (int) config('taploop.otp.ttl_minutes', 5));
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $activeUnverified = $isResend
            ? OtpCode::where('phone', $phone)
                ->where('purpose', $purpose)
                ->whereNull('verified_at')
                ->where('expires_at', '>', now())
                ->latest()
                ->first()
            : null;

        if ($isResend && $activeUnverified && $provider instanceof Msg91OtpProvider) {
            $sent = $provider->retryOtp($phone, $code);
            if (! $sent) {
                throw new OtpException('SMS gateway could not resend the verification code.', 'provider_error', 502);
            }
            $activeUnverified->increment('resend_count');
            $activeUnverified->update(['last_sent_at' => now()]);
        } else {
            OtpCode::where('phone', $phone)
                ->where('purpose', $purpose)
                ->whereNull('verified_at')
                ->delete();

            $record = OtpCode::create([
                'tenant_id' => $tenantId,
                'phone' => $phone,
                'purpose' => $purpose,
                'code_hash' => Hash::make($code),
                'provider' => $provider->providerName(),
                'attempts' => 0,
                'resend_count' => $isResend ? 1 : 0,
                'last_sent_at' => now(),
                'expires_at' => now()->addMinutes($ttl),
                'ip_address' => $ip,
            ]);

            try {
                $sent = $provider->sendOtp($phone, $code);
                if (! $sent) {
                    $record->delete();
                    throw new OtpException('SMS gateway rejected the verification request.', 'provider_error', 502);
                }
            } catch (RuntimeException $e) {
                $record->delete();
                if ($e instanceof OtpException) {
                    throw $e;
                }
                throw new OtpException($e->getMessage(), 'provider_error', 502);
            }
        }

        RateLimiter::hit($cooldownKey, $cooldownSeconds);

        $masked = $this->maskPhone($phone);
        $isDevProvider = in_array($provider->providerName(), ['dev', 'log_dev'], true);

        $payload = [
            'ok' => true,
            'message' => $isDevProvider
                ? "Local dev verification code generated for {$masked}."
                : "Verification code requested via SMS for {$masked}. Enter the 6-digit code when it arrives.",
            'masked_phone' => $masked,
            'expires_in' => $ttl * 60,
            'cooldown' => $cooldownSeconds,
            'provider' => $provider->providerName(),
        ];

        // Strictly restricted to non-production local/testing when explicitly enabled
        if (! app()->isProduction() && app()->environment(['local', 'testing']) && config('taploop.otp.dev_expose_code') && $isDevProvider) {
            $payload['dev_code'] = $code;
        }

        return $payload;
    }

    /**
     * @return array{ok: bool, reason: string, message: string, remaining_attempts?: int}
     */
    public function verifyWithResult(string $rawPhone, string $code, string $purpose = 'login'): array
    {
        $phone = $this->normalizePhone($rawPhone);
        $rateKey = 'otp-verify:' . sha1($phone);
        if (RateLimiter::tooManyAttempts($rateKey, 10)) {
            $wait = RateLimiter::availableIn($rateKey);
            throw new OtpException(
                "Too many invalid OTP attempts. Wait {$wait} seconds and request a new code.",
                'verify_locked',
                429,
                $wait
            );
        }

        $record = OtpCode::where('phone', $phone)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->latest()
            ->first();

        if (! $record) {
            RateLimiter::hit($rateKey, 300);

            return [
                'ok' => false,
                'reason' => 'not_found',
                'message' => 'Invalid or already used verification code. Please request a fresh OTP.',
            ];
        }

        if ($record->expires_at->isPast()) {
            RateLimiter::hit($rateKey, 300);

            return [
                'ok' => false,
                'reason' => 'expired',
                'message' => 'This verification code has expired. Tap Resend OTP for a new code.',
            ];
        }

        $maxAttempts = max(1, (int) config('taploop.otp.max_attempts', 5));
        if ($record->attempts >= $maxAttempts) {
            RateLimiter::hit($rateKey, 300);

            return [
                'ok' => false,
                'reason' => 'locked',
                'message' => 'Maximum verification attempts reached for this code. Please request a new OTP.',
            ];
        }

        $provider = $this->resolveProvider();
        $isValid = $provider->verifyOtp($phone, $code, $record);

        if (! $isValid) {
            $record->increment('attempts');
            RateLimiter::hit($rateKey, 300);
            $remaining = max(0, $maxAttempts - ($record->attempts + 1));

            return [
                'ok' => false,
                'reason' => 'invalid',
                'remaining_attempts' => $remaining,
                'message' => $remaining > 0
                    ? "Incorrect 6-digit OTP code. {$remaining} " . ($remaining === 1 ? 'attempt' : 'attempts') . ' remaining.'
                    : 'Maximum verification attempts reached for this code. Please request a new OTP.',
            ];
        }

        // Atomic one-time claim protects against concurrent replay requests
        $claimed = OtpCode::whereKey($record->id)
            ->whereNull('verified_at')
            ->update(['verified_at' => now()]);

        if ($claimed !== 1) {
            return [
                'ok' => false,
                'reason' => 'replayed',
                'message' => 'This verification code has already been used.',
            ];
        }

        RateLimiter::clear($rateKey);
        RateLimiter::clear('otp-cooldown:' . sha1($phone));

        return [
            'ok' => true,
            'reason' => 'verified',
            'message' => 'Mobile number verified successfully.',
        ];
    }

    public function verify(string $rawPhone, string $code, string $purpose = 'login'): bool
    {
        return $this->verifyWithResult($rawPhone, $code, $purpose)['ok'];
    }

    private function logAbuse(string $action, string $phone, ?string $ip, ?int $tenantId): void
    {
        AuditLog::record(
            action: $action,
            description: 'OTP throttle triggered for ' . $this->maskPhone($phone),
            tenantId: $tenantId,
            metadata: ['ip' => $ip, 'phone_suffix' => substr($phone, -4)],
        );
    }
}
