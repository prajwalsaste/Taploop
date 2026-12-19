<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StampTransaction extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'customer_card_id',
        'branch_id',
        'staff_user_id',
        'reward_voucher_id',
        'type',
        'stamps_delta',
        'points_delta',
        'balance_after',
        'points_balance_after',
        'program_version',
        'purchase_amount_cents',
        'purchase_amount_inr',
        'purchase_reference',
        'note',
        'idempotency_key',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'stamps_delta' => 'integer',
            'points_delta' => 'integer',
            'balance_after' => 'integer',
            'points_balance_after' => 'integer',
            'program_version' => 'integer',
            'purchase_amount_cents' => 'integer',
            'purchase_amount_inr' => 'decimal:2',
            'metadata' => 'array',
        ];
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(CustomerCard::class, 'customer_card_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_user_id');
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(RewardVoucher::class, 'reward_voucher_id');
    }
}
