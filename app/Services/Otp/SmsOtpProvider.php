<?php

namespace App\Services\Otp;

use App\Contracts\OtpProviderInterface;
use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SmsOtpProvider implements OtpProviderInterface
{
    public function providerName(): string
    {
        return 'sms';
    }

    public function sendOtp(string $phone, string $code): bool
    {
        $cfg = config('taploop.integrations.sms', []);

        if (empty($cfg['enabled']) || empty($cfg['api_key']) || empty($cfg['endpoint']) || empty($cfg['template_id'])) {
            throw new RuntimeException('Live SMS OTP gateway credentials (MSG91_AUTH_KEY and MSG91_TEMPLATE_ID) are not configured.');
        }

        $response = Http::timeout(8)
            ->withHeaders(['authkey' => (string) $cfg['api_key']])
            ->post((string) $cfg['endpoint'], [
                'template_id' => $cfg['template_id'],
                'sender' => $cfg['sender_id'] ?? 'TAPLOP',
                'mobiles' => ltrim($phone, '+'),
                'otp' => $code,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('SMS gateway rejected OTP dispatch (HTTP ' . $response->status() . ').');
        }

        return true;
    }

    public function retryOtp(string $phone, string $code): bool
    {
        return $this->sendOtp($phone, $code);
    }

    public function verifyOtp(string $phone, string $code, ?OtpCode $record = null): bool
    {
        return $record !== null && Hash::check(trim($code), $record->code_hash);
    }
}
