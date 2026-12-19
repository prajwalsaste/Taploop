<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class TenantCacheService
{
    public function key(int $tenantId, string $suffix): string
    {
        $version = Cache::get("tenant:{$tenantId}:version", 1);

        return "tenant:{$tenantId}:v{$version}:{$suffix}";
    }

    public function remember(int $tenantId, string $suffix, int $ttlSeconds, callable $callback): mixed
    {
        return Cache::remember($this->key($tenantId, $suffix), $ttlSeconds, $callback);
    }

    public function invalidateTenant(int $tenantId): void
    {
        $key = "tenant:{$tenantId}:version";
        $current = (int) Cache::get($key, 1);
        Cache::forever($key, $current + 1);
    }
}
