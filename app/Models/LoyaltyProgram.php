<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class LoyaltyProgram extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'name',
        'program_type',
        'description',
        'reward_title',
        'reward_description',
        'reward_conditions',
        'stamps_required',
        'card_theme',
        'artwork_url',
        'stamp_icon',
        'min_spend_cents',
        'points_per_100_inr',
        'reward_points_cost',
        'max_stamps_per_day',
        'valid_from',
        'valid_until',
        'version',
        'enrollment_qr_token',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'stamps_required' => 'integer',
            'min_spend_cents' => 'integer',
            'points_per_100_inr' => 'integer',
            'reward_points_cost' => 'integer',
            'max_stamps_per_day' => 'integer',
            'version' => 'integer',
            'valid_from' => 'datetime',
            'valid_until' => 'datetime',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (LoyaltyProgram $program) {
            if (! $program->enrollment_qr_token) {
                $program->enrollment_qr_token = 'ENROLL-' . strtoupper(Str::random(14));
            }
        });
    }

    public function customerCards(): HasMany
    {
        return $this->hasMany(CustomerCard::class);
    }

    public function qrCodes(): HasMany
    {
        return $this->hasMany(QrCode::class);
    }

    public function rewardVouchers(): HasMany
    {
        return $this->hasMany(RewardVoucher::class);
    }

    public function isCurrentlyValid(): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->valid_from && $this->valid_from->isFuture()) {
            return false;
        }
        if ($this->valid_until && $this->valid_until->isPast()) {
            return false;
        }

        return true;
    }

    public function themeGradientClass(): string
    {
        return match ($this->card_theme) {
            'emerald' => 'from-[#064e3b] via-[#065f46] to-[#047857]',
            'amber' => 'from-[#1c1917] via-[#451a03] to-[#78350f]',
            'rose' => 'from-[#1e1b2e] via-[#4c0519] to-[#881337]',
            'ocean' => 'from-[#0f172a] via-[#0c4a6e] to-[#1e3a8a]',
            default => 'from-[#0c1412] via-[#13221d] to-[#064e3b]',
        };
    }

    public function programTypeLabel(): string
    {
        return match ($this->program_type) {
            'purchase_stamps' => 'Purchase-Based Stamps',
            'spend_points' => 'Spend-Based Points',
            default => 'Visit-Based Stamps',
        };
    }
}
