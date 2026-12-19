<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class RewardVoucher extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'customer_card_id',
        'loyalty_program_id',
        'user_id',
        'voucher_code',
        'qr_token',
        'reward_title',
        'status',
        'issued_at',
        'expires_at',
        'redeemed_at',
        'redeemed_by_user_id',
        'redeemed_branch_id',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'expires_at' => 'datetime',
            'redeemed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (RewardVoucher $voucher) {
            if (! $voucher->voucher_code) {
                $voucher->voucher_code = 'RWD-' . strtoupper(Str::random(4)) . '-' . strtoupper(Str::random(4));
            }
            if (! $voucher->qr_token) {
                $voucher->qr_token = 'VCHR-' . strtoupper(Str::random(20));
            }
            if (! $voucher->issued_at) {
                $voucher->issued_at = now();
            }
        });
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(CustomerCard::class, 'customer_card_id');
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(LoyaltyProgram::class, 'loyalty_program_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function redeemedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'redeemed_by_user_id');
    }

    public function redeemedBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'redeemed_branch_id');
    }

    public function isAvailable(): bool
    {
        if ($this->status !== 'available') {
            return false;
        }

        return $this->expires_at === null || $this->expires_at->isFuture();
    }
}
