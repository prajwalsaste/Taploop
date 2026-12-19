<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder) {
            $context = app(TenantContext::class);

            if ($context->shouldBypass()) {
                return;
            }

            $tenantId = $context->getTenantId();
            if ($tenantId !== null) {
                $builder->where($builder->getModel()->qualifyColumn('tenant_id'), $tenantId);
            } else {
                // Fail-closed when an authenticated non-bypass context lacks a tenant_id.
                $builder->whereRaw('1 = 0');
            }
        });

        static::creating(function (Model $model) {
            if (! $model->getAttribute('tenant_id')) {
                $tenantId = app(TenantContext::class)->getTenantId();
                if ($tenantId !== null) {
                    $model->setAttribute('tenant_id', $tenantId);
                }
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
