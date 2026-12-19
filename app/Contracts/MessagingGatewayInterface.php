<?php

namespace App\Contracts;

interface MessagingGatewayInterface
{
    public function isConfigured(): bool;

    public function sendTemplate(string $phone, string $template, array $variables = []): bool;
}
