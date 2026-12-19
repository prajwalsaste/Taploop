<?php

namespace App\Exceptions;

use RuntimeException;

class OtpException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode = 'otp_error',
        public readonly int $status = 422,
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($message);
    }
}
