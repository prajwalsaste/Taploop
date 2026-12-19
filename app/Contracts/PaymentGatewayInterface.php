<?php

namespace App\Contracts;

use App\Models\SubscriptionPlan;
use App\Models\Tenant;

interface PaymentGatewayInterface
{
    public function isConfigured(): bool;

    public function createSubscriptionCheckout(Tenant $tenant, SubscriptionPlan $plan, string $billingCycle): array;
}
