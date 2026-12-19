<?php

namespace App\Services\Otp;

class DevLogOtpProvider extends DevOtpProvider
{
    public function providerName(): string
    {
        return 'log_dev';
    }
}
