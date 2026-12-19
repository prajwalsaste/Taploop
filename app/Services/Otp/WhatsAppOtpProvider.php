<?php

namespace App\Services\Otp;

use App\Contracts\OtpProviderInterface;
use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class WhatsAppOtpProvider implements OtpProviderInterface
{
    public function providerName(): string
    {
        return 'whatsapp';
    }

    public function sendOtp(string $phone, string $code): bool
    {
        if (! config('taploop.integrations.whatsapp.enabled') || ! config('taploop.integrations.whatsapp.phone_number_id')) {
            throw new RuntimeException('WhatsApp Business Cloud API credentials are not configured.');
        }

        return false;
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
