<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;

class TenantContext
{
    private ?int $tenantId = null;

    private bool $bypass = true;

    public function setTenantId(?int $tenantId): void
    {
        $this->tenantId = $tenantId;
    }

    public function getTenantId(): ?int
    {
        return $this->tenantId;
    }

    public function setFromUser(?User $user): void
    {
        if (! $user) {
            $this->tenantId = null;
            $this->bypass = true;

            return;
        }

        if ($user->role === UserRole::SuperAdmin) {
            $this->tenantId = null;
            $this->bypass = true;

            return;
        }

        if ($user->role === UserRole::Customer) {
            // Customers can hold cards across multiple participating businesses;
            // customer queries scope explicitly by user_id instead of a single tenant.
            $this->tenantId = null;
            $this->bypass = true;

            return;
        }

        $this->tenantId = $user->tenant_id;
        $this->bypass = false;
    }

    public function shouldBypass(): bool
    {
        return $this->bypass;
    }

    public function withoutScoping(callable $callback): mixed
    {
        $prevBypass = $this->bypass;
        $this->bypass = true;

        try {
            return $callback();
        } finally {
            $this->bypass = $prevBypass;
        }
    }

    public function forTenant(Tenant|int $tenant, callable $callback): mixed
    {
        $prevTenantId = $this->tenantId;
        $prevBypass = $this->bypass;

        $this->tenantId = $tenant instanceof Tenant ? $tenant->id : $tenant;
        $this->bypass = false;

        try {
            return $callback();
        } finally {
            $this->tenantId = $prevTenantId;
            $this->bypass = $prevBypass;
        }
    }
}
