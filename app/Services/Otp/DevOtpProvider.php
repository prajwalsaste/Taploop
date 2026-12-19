<?php

namespace App\Services\Otp;

use App\Contracts\OtpProviderInterface;
use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class DevOtpProvider implements OtpProviderInterface
{
    public function providerName(): string
    {
        return 'dev';
    }

    public function sendOtp(string $phone, string $code): bool
    {
        if (app()->isProduction() || ! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Development OTP provider is strictly prohibited outside local/testing environments.');
        }

        Log::debug('TapLoop Dev OTP issued (local/testing only)', [
            'phone_suffix' => substr($phone, -4),
            'env' => app()->environment(),
        ]);

        return true;
    }

    public function retryOtp(string $phone, string $code): bool
    {
        return $this->sendOtp($phone, $code);
    }

    public function verifyOtp(string $phone, string $code, ?OtpCode $record = null): bool
    {
        if (app()->isProduction() || ! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Development OTP provider is strictly prohibited outside local/testing environments.');
        }

        if (! $record) {
            return false;
        }

        return Hash::check(trim($code), $record->code_hash);
    }
}
