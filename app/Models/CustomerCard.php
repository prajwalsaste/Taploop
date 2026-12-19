<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CustomerCard extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'public_uuid',
        'tenant_id',
        'loyalty_program_id',
        'user_id',
        'branch_id',
        'card_code',
        'qr_token',
        'current_stamps',
        'lifetime_stamps',
        'points_balance',
        'locked_stamps_required',
        'rewards_earned',
        'rewards_redeemed',
        'status',
        'last_stamped_at',
    ];

    protected function casts(): array
    {
        return [
            'current_stamps' => 'integer',
            'lifetime_stamps' => 'integer',
            'points_balance' => 'integer',
            'locked_stamps_required' => 'integer',
            'rewards_earned' => 'integer',
            'rewards_redeemed' => 'integer',
            'last_stamped_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (CustomerCard $card) {
            if (! $card->public_uuid) {
                $card->public_uuid = (string) Str::uuid();
            }
            if (! $card->card_code) {
                $card->card_code = 'TL-' . strtoupper(Str::random(4)) . '-' . strtoupper(Str::random(4));
            }
            if (! $card->qr_token) {
                $card->qr_token = 'CARD-' . strtoupper(Str::random(20));
            }
        });
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(LoyaltyProgram::class, 'loyalty_program_id');
    }

    public function loyaltyProgram(): BelongsTo
    {
        return $this->belongsTo(LoyaltyProgram::class, 'loyalty_program_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(RewardVoucher::class);
    }

    public function availableVouchers(): HasMany
    {
        return $this->hasMany(RewardVoucher::class)->where('status', 'available');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(StampTransaction::class)->latest();
    }

    public function effectiveStampsRequired(): int
    {
        return max(1, $this->locked_stamps_required ?? $this->program?->stamps_required ?? 8);
    }

    public function stampsRemaining(): int
    {
        return max(0, $this->effectiveStampsRequired() - $this->current_stamps);
    }

    public function progressPercent(): int
    {
        return (int) min(100, round(($this->current_stamps / $this->effectiveStampsRequired()) * 100));
    }
}
