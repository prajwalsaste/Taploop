<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class HotelStay extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'room_number',
        'guest_name',
        'guest_phone',
        'stay_access_code',
        'stay_token',
        'check_in_at',
        'check_out_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (HotelStay $stay) {
            if (! $stay->stay_access_code) {
                $stay->stay_access_code = 'STAY-' . strtoupper(Str::random(4));
            }
            if (! $stay->stay_token) {
                $stay->stay_token = Str::random(32);
            }
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(HotelRequest::class)->latest();
    }

    public function isActiveStay(): bool
    {
        return $this->status === 'active'
            && $this->check_in_at->isPast()
            && $this->check_out_at->isFuture();
    }
}
