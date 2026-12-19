<?php

namespace App\Contracts;

interface PosConnectorInterface
{
    public function isConfigured(): bool;

    public function verifyWebhookSignature(string $payload, string $signature): bool;
}
