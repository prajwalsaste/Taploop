<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantSubscription extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'subscription_plan_id',
        'billing_cycle',
        'status',
        'amount_inr',
        'starts_at',
        'ends_at',
        'trial_ends_at',
        'auto_renew',
        'is_complimentary',
        'payment_gateway',
        'gateway_reference',
        'invoice_number',
        'sac_code',
        'taxable_amount_inr',
        'cgst_inr',
        'sgst_inr',
        'igst_inr',
        'total_gst_inr',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount_inr' => 'integer',
            'taxable_amount_inr' => 'decimal:2',
            'cgst_inr' => 'decimal:2',
            'sgst_inr' => 'decimal:2',
            'igst_inr' => 'decimal:2',
            'total_gst_inr' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'auto_renew' => 'boolean',
            'is_complimentary' => 'boolean',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function isCurrentlyActive(): bool
    {
        if (! in_array($this->status, ['active', 'trial'], true)) {
            return false;
        }

        if ($this->status === 'trial' && $this->trial_ends_at && $this->trial_ends_at->isPast()) {
            return false;
        }

        if ($this->ends_at && $this->ends_at->isPast()) {
            return false;
        }

        return true;
    }
}
