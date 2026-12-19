<?php

namespace App\Contracts;

use App\Models\CustomerCard;

interface WalletPassProviderInterface
{
    public function isConfigured(): bool;

    public function driver(): string;

    public function buildPassPayload(CustomerCard $card): array;
}
