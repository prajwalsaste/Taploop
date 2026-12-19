<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OwnerInvitation extends Model
{
    protected $fillable = [
        'tenant_id',
        'user_id',
        'invited_by_user_id',
        'email',
        'token_hash',
        'sent_via',
        'expires_at',
        'accepted_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_user_id');
    }

    public function isPending(): bool
    {
        return $this->accepted_at === null
            && $this->revoked_at === null
            && $this->expires_at !== null
            && $this->expires_at->isFuture();
    }

    public function statusLabel(): string
    {
        if ($this->accepted_at !== null) {
            return 'Accepted';
        }
        if ($this->revoked_at !== null) {
            return 'Revoked';
        }
        if ($this->expires_at === null || $this->expires_at->isPast()) {
            return 'Expired';
        }

        return 'Pending';
    }
}
