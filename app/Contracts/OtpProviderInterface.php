<?php

namespace App\Contracts;

use App\Models\OtpCode;

interface OtpProviderInterface
{
    public function providerName(): string;

    public function sendOtp(string $phone, string $code): bool;

    public function verifyOtp(string $phone, string $code, ?OtpCode $record = null): bool;

    public function retryOtp(string $phone, string $code): bool;
}
