<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class QrCode extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'loyalty_program_id',
        'label',
        'location_label',
        'type',
        'tag_type',
        'token',
        'tag_uid',
        'batch_code',
        'inventory_status',
        'scan_count',
        'is_active',
        'last_scanned_at',
    ];

    protected function casts(): array
    {
        return [
            'scan_count' => 'integer',
            'is_active' => 'boolean',
            'last_scanned_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (QrCode $qrCode) {
            if (! $qrCode->token) {
                $qrCode->token = 'TLTAG-' . strtoupper(Str::random(12));
            }
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function loyaltyProgram(): BelongsTo
    {
        return $this->belongsTo(LoyaltyProgram::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(TagVisit::class)->latest('created_at');
    }

    public function targetUrl(): string
    {
        return route('public.tag', ['token' => $this->token]);
    }

    public function enrollmentUrl(): string
    {
        return route('join.show', ['token' => $this->token]);
    }
}
