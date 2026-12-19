<?php

namespace App\Services\Otp;

use App\Contracts\OtpProviderInterface;
use App\Models\OtpCode;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class Msg91OtpProvider implements OtpProviderInterface
{
    public function providerName(): string
    {
        return 'msg91';
    }

    public function sendOtp(string $phone, string $code): bool
    {
        $cfg = $this->config();
        $mobile = $this->formatMobile($phone);

        $query = [
            'template_id' => $cfg['template_id'],
            'mobile' => $mobile,
            'otp_length' => max(4, min(9, (int) ($cfg['otp_length'] ?? 6))),
            'otp_expiry' => max(1, (int) ($cfg['otp_expiry_minutes'] ?? 5)),
            'otp' => $code,
        ];

        if (! empty($cfg['sender_id'])) {
            $query['sender'] = (string) $cfg['sender_id'];
        }

        $endpoint = $cfg['base_url'] . '/otp?' . http_build_query($query);

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'authkey' => (string) $cfg['auth_key'],
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])
                ->post($endpoint, (object) []);
        } catch (ConnectionException) {
            throw new RuntimeException('Unable to reach SMS gateway. Please try again shortly.');
        }

        $payload = $response->json() ?? [];
        $type = strtolower((string) ($payload['type'] ?? ''));

        if (! $response->successful() || $type !== 'success') {
            Log::warning('MSG91 OTP send failure', [
                'status' => $response->status(),
                'type' => $payload['type'] ?? null,
                'message' => $payload['message'] ?? null,
            ]);

            throw new RuntimeException($this->friendlyProviderError((string) ($payload['message'] ?? ''), 'SMS gateway rejected the verification request.'));
        }

        return true;
    }

    public function retryOtp(string $phone, string $code): bool
    {
        $cfg = $this->config();
        $mobile = $this->formatMobile($phone);

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'authkey' => (string) $cfg['auth_key'],
                    'Accept' => 'application/json',
                ])
                ->get($cfg['base_url'] . '/otp/retry', [
                    'mobile' => $mobile,
                    'retrytype' => 'text',
                ]);
        } catch (ConnectionException) {
            throw new RuntimeException('Unable to reach SMS gateway to resend OTP.');
        }

        $payload = $response->json() ?? [];
        $type = strtolower((string) ($payload['type'] ?? ''));

        if ($response->successful() && $type === 'success') {
            return true;
        }

        // If MSG91 has no active session (or retry cap exhausted on carrier), issue a fresh OTP if permitted by TapLoop rate limiter
        return $this->sendOtp($phone, $code);
    }

    public function verifyOtp(string $phone, string $code, ?OtpCode $record = null): bool
    {
        $cfg = $this->authConfig();
        $mobile = $this->formatMobile($phone);

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'authkey' => (string) $cfg['auth_key'],
                    'Accept' => 'application/json',
                ])
                ->get($cfg['base_url'] . '/otp/verify', [
                    'otp' => trim($code),
                    'mobile' => $mobile,
                ]);
        } catch (ConnectionException) {
            throw new RuntimeException('Unable to reach SMS verification service. Please retry.');
        }

        if (! $response->successful()) {
            Log::warning('MSG91 OTP verify HTTP error', ['status' => $response->status()]);

            throw new RuntimeException('SMS verification service returned an error. Please retry.');
        }

        $payload = $response->json() ?? [];
        $type = strtolower((string) ($payload['type'] ?? ''));

        // Official MSG91 v5 returns HTTP 200 even for "OTP not match" or "OTP expired";
        // strictly require JSON "type" === "success".
        return $type === 'success';
    }

    private function formatMobile(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($digits) === 10) {
            return '91' . $digits;
        }

        return $digits;
    }

    /**
     * @return array{auth_key: string, template_id: string, sender_id: ?string, otp_length: int, otp_expiry_minutes: int, base_url: string}
     */
    private function config(): array
    {
        $cfg = config('taploop.otp.msg91', []);
        if (empty($cfg['auth_key']) || empty($cfg['template_id'])) {
            throw new RuntimeException('MSG91 SMS OTP credentials (MSG91_AUTH_KEY and MSG91_TEMPLATE_ID) are not configured.');
        }

        return $cfg;
    }

    /**
     * @return array{auth_key: string, base_url: string}
     */
    private function authConfig(): array
    {
        $cfg = config('taploop.otp.msg91', []);
        if (empty($cfg['auth_key'])) {
            throw new RuntimeException('MSG91_AUTH_KEY is not configured.');
        }

        return [
            'auth_key' => (string) $cfg['auth_key'],
            'base_url' => (string) ($cfg['base_url'] ?? 'https://control.msg91.com/api/v5'),
        ];
    }

    private function friendlyProviderError(string $raw, string $fallback): string
    {
        $lower = strtolower($raw);
        if (str_contains($lower, 'auth') || str_contains($lower, 'token') || str_contains($lower, 'template')) {
            return 'SMS OTP gateway configuration error. Please contact support.';
        }
        if (str_contains($lower, 'limit') || str_contains($lower, 'max')) {
            return 'SMS retry limit reached for this number. Please wait before requesting another code.';
        }

        return $fallback;
    }
}
