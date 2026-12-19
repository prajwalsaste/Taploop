<?php

namespace App\Services;

use App\Exceptions\DuplicateRedemptionException;
use App\Exceptions\LoyaltyRuleException;
use App\Models\AuditLog;
use App\Models\CustomerCard;
use App\Models\LoyaltyProgram;
use App\Models\QrCode;
use App\Models\RewardVoucher;
use App\Models\StampTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LoyaltyEngineService
{
    public function enrollCustomer(User $customer, LoyaltyProgram $program, ?int $branchId = null): CustomerCard
    {
        return DB::transaction(function () use ($customer, $program, $branchId): CustomerCard {
            $existing = CustomerCard::withoutGlobalScope('tenant')
                ->where('tenant_id', $program->tenant_id)
                ->where('loyalty_program_id', $program->id)
                ->where('user_id', $customer->id)
                ->first();

            if ($existing) {
                return $existing;
            }

            $card = CustomerCard::create([
                'tenant_id' => $program->tenant_id,
                'loyalty_program_id' => $program->id,
                'user_id' => $customer->id,
                'branch_id' => $branchId,
                'current_stamps' => 0,
                'lifetime_stamps' => 0,
                'points_balance' => 0,
                'locked_stamps_required' => $program->stamps_required,
                'rewards_earned' => 0,
                'rewards_redeemed' => 0,
                'status' => 'active',
            ]);

            AuditLog::record(
                action: 'customer.enrolled',
                description: "{$customer->name} enrolled in {$program->name}",
                tenantId: $program->tenant_id,
                userId: $customer->id,
                entityType: CustomerCard::class,
                entityId: $card->id,
            );

            $tenantId = $program->tenant_id;
            DB::afterCommit(fn () => app(TenantCacheService::class)->invalidateTenant($tenantId));

            return $card;
        });
    }

    /**
     * @return array{kind: 'card'|'voucher', card: CustomerCard, voucher: ?RewardVoucher}|null
     */
    public function resolveScanTarget(string $rawInput, int $tenantId): ?array
    {
        $code = trim($rawInput);
        if ($code === '') {
            return null;
        }

        if (str_contains($code, '/')) {
            $segments = array_values(array_filter(explode('/', parse_url($code, PHP_URL_PATH) ?? $code)));
            $code = end($segments) ?: $code;
        }

        $voucher = RewardVoucher::withoutGlobalScope('tenant')
            ->with(['card.program', 'card.customer', 'card.availableVouchers', 'redeemedBy', 'redeemedBranch'])
            ->where('tenant_id', $tenantId)
            ->where(function ($q) use ($code) {
                $q->where('qr_token', $code)
                    ->orWhere('voucher_code', strtoupper($code));
            })
            ->first();

        if ($voucher && $voucher->card) {
            return [
                'kind' => 'voucher',
                'card' => $voucher->card,
                'voucher' => $voucher,
            ];
        }

        $card = CustomerCard::withoutGlobalScope('tenant')
            ->with(['program', 'customer', 'branch', 'availableVouchers', 'transactions' => fn ($q) => $q->limit(8)])
            ->where('tenant_id', $tenantId)
            ->where(function ($q) use ($code) {
                $q->where('qr_token', $code)
                    ->orWhere('card_code', strtoupper($code))
                    ->orWhere('public_uuid', $code)
                    ->orWhereHas('customer', function ($cq) use ($code) {
                        $digits = preg_replace('/[^\d]/', '', $code) ?? '';
                        $cq->where('email', $code)
                            ->orWhere('phone', $code);
                        if (strlen($digits) >= 7) {
                            $cq->orWhere('phone', 'like', '%' . substr($digits, -10));
                        }
                    });
            })
            ->first();

        if (! $card) {
            return null;
        }

        return [
            'kind' => 'card',
            'card' => $card,
            'voucher' => $card->availableVouchers->first(),
        ];
    }

    /**
     * @return array{card: CustomerCard, unlocked_vouchers: array<int, RewardVoucher>, transaction: StampTransaction}
     */
    public function awardStamps(
        CustomerCard $card,
        User $staff,
        int $stamps = 1,
        ?int $branchId = null,
        ?int $purchaseAmountCents = null,
        ?string $note = null,
        ?string $idempotencyKey = null,
        ?string $purchaseReference = null,
        ?float $purchaseAmountInr = null
    ): array {
        if ($stamps < 1 || $stamps > 10) {
            throw new LoyaltyRuleException('Stamps per scan must be between 1 and 10.');
        }

        $cleanReference = $purchaseReference !== null && trim($purchaseReference) !== ''
            ? strtoupper(trim($purchaseReference))
            : null;
        $effectiveAmountInr = $purchaseAmountInr ?? ($purchaseAmountCents !== null ? round($purchaseAmountCents / 100, 2) : null);
        $effectiveCents = $purchaseAmountCents ?? ($effectiveAmountInr !== null ? (int) round($effectiveAmountInr * 100) : null);

        return DB::transaction(function () use ($card, $staff, $stamps, $branchId, $effectiveCents, $effectiveAmountInr, $cleanReference, $note, $idempotencyKey): array {
            /** @var CustomerCard $lockedCard */
            $lockedCard = CustomerCard::withoutGlobalScope('tenant')
                ->with('program')
                ->whereKey($card->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedCard->tenant_id !== $staff->tenant_id) {
                throw new LoyaltyRuleException('Cross-tenant stamp action denied.');
            }

            // Branch Managers & Staff assigned to a branch cannot bypass branch check if cross-tenant; within tenant multi-branch stamps are valid
            if ($lockedCard->status !== 'active') {
                throw new LoyaltyRuleException('This loyalty card is currently suspended.');
            }

            $program = $lockedCard->program;
            if (! $program || ! $program->isCurrentlyValid()) {
                throw new LoyaltyRuleException('This loyalty program is currently paused or outside its validity dates.');
            }

            if ($cleanReference !== null) {
                $dupRef = StampTransaction::withoutGlobalScope('tenant')
                    ->where('tenant_id', $lockedCard->tenant_id)
                    ->where('purchase_reference', $cleanReference)
                    ->exists();
                if ($dupRef) {
                    throw new DuplicateRedemptionException("Purchase reference '{$cleanReference}' has already been stamped. Duplicate purchase stamp blocked.");
                }
            }

            if ($idempotencyKey) {
                $existingTx = StampTransaction::withoutGlobalScope('tenant')
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();
                if ($existingTx) {
                    return [
                        'card' => $lockedCard->fresh(['program', 'customer', 'availableVouchers']),
                        'unlocked_vouchers' => [],
                        'transaction' => $existingTx,
                    ];
                }
            }

            if (($program->program_type === 'purchase_stamps' || $program->min_spend_cents > 0) && ($effectiveCents ?? 0) < $program->min_spend_cents) {
                $minFormatted = number_format($program->min_spend_cents / 100, 2);
                throw new LoyaltyRuleException("Minimum purchase of ₹{$minFormatted} is required to earn a stamp.");
            }

            $stampsToday = (int) StampTransaction::withoutGlobalScope('tenant')
                ->where('customer_card_id', $lockedCard->id)
                ->where('type', 'stamp_earned')
                ->where('created_at', '>=', now()->startOfDay())
                ->sum('stamps_delta');

            if (($stampsToday + $stamps) > $program->max_stamps_per_day) {
                throw new LoyaltyRuleException("Daily limit of {$program->max_stamps_per_day} stamps per day reached for this card.");
            }

            $required = max(1, $lockedCard->locked_stamps_required ?? $program->stamps_required);
            $pointsEarned = 0;
            if ($program->program_type === 'spend_points' && $effectiveAmountInr !== null && $effectiveAmountInr > 0) {
                $pointsEarned = (int) floor(($effectiveAmountInr / 100) * max(1, $program->points_per_100_inr));
            }

            $newRawBalance = $lockedCard->current_stamps + $stamps;
            $rewardsEarnedNow = intdiv($newRawBalance, $required);
            $carryOverStamps = $newRawBalance % $required;

            $newPointsBalance = $lockedCard->points_balance + $pointsEarned;
            if ($program->program_type === 'spend_points' && $program->reward_points_cost && $newPointsBalance >= $program->reward_points_cost) {
                $pointsRewards = intdiv($newPointsBalance, $program->reward_points_cost);
                $rewardsEarnedNow = max($rewardsEarnedNow, $pointsRewards);
                $newPointsBalance = $newPointsBalance % $program->reward_points_cost;
            }

            $lockedCard->update([
                'current_stamps' => $carryOverStamps,
                'lifetime_stamps' => $lockedCard->lifetime_stamps + $stamps,
                'points_balance' => $newPointsBalance,
                'rewards_earned' => $lockedCard->rewards_earned + $rewardsEarnedNow,
                'last_stamped_at' => now(),
            ]);

            $effectiveBranchId = $branchId ?? $staff->branch_id ?? $lockedCard->branch_id;

            $stampTx = StampTransaction::create([
                'tenant_id' => $lockedCard->tenant_id,
                'customer_card_id' => $lockedCard->id,
                'branch_id' => $effectiveBranchId,
                'staff_user_id' => $staff->id,
                'type' => 'stamp_earned',
                'stamps_delta' => $stamps,
                'points_delta' => $pointsEarned,
                'balance_after' => $carryOverStamps,
                'points_balance_after' => $newPointsBalance,
                'program_version' => $program->version ?? 1,
                'purchase_amount_cents' => $effectiveCents,
                'purchase_amount_inr' => $effectiveAmountInr,
                'purchase_reference' => $cleanReference,
                'note' => $note ?: "Collected {$stamps} stamp(s) at counter",
                'idempotency_key' => $idempotencyKey,
            ]);

            $unlockedVouchers = [];
            for ($i = 0; $i < $rewardsEarnedNow; $i++) {
                $voucher = RewardVoucher::create([
                    'tenant_id' => $lockedCard->tenant_id,
                    'customer_card_id' => $lockedCard->id,
                    'loyalty_program_id' => $program->id,
                    'user_id' => $lockedCard->user_id,
                    'reward_title' => $program->reward_title,
                    'status' => 'available',
                    'issued_at' => now(),
                    'expires_at' => now()->addMonths(6),
                ]);

                StampTransaction::create([
                    'tenant_id' => $lockedCard->tenant_id,
                    'customer_card_id' => $lockedCard->id,
                    'branch_id' => $effectiveBranchId,
                    'staff_user_id' => $staff->id,
                    'reward_voucher_id' => $voucher->id,
                    'type' => 'reward_unlocked',
                    'stamps_delta' => 0,
                    'points_delta' => 0,
                    'balance_after' => $carryOverStamps,
                    'points_balance_after' => $newPointsBalance,
                    'program_version' => $program->version ?? 1,
                    'note' => "Unlocked reward: {$program->reward_title}",
                ]);

                $unlockedVouchers[] = $voucher;
            }

            AuditLog::record(
                action: 'stamp.awarded',
                description: "{$staff->name} issued {$stamps} stamp(s) on card {$lockedCard->card_code}",
                tenantId: $lockedCard->tenant_id,
                userId: $staff->id,
                entityType: CustomerCard::class,
                entityId: $lockedCard->id,
                metadata: [
                    'stamps' => $stamps,
                    'points' => $pointsEarned,
                    'rewards_unlocked' => $rewardsEarnedNow,
                ]
            );

            $tenantId = $lockedCard->tenant_id;
            $unlockedCopy = $unlockedVouchers;
            $cardId = $lockedCard->id;
            DB::afterCommit(function () use ($tenantId, $cardId, $stamps, $carryOverStamps, $unlockedCopy): void {
                app(TenantCacheService::class)->invalidateTenant($tenantId);
                $freshCard = CustomerCard::withoutGlobalScope('tenant')->find($cardId);
                if ($freshCard) {
                    $notifier = app(NotificationService::class);
                    $notifier->notifyStampAwarded($freshCard, $stamps, $carryOverStamps);
                    foreach ($unlockedCopy as $v) {
                        $notifier->notifyRewardUnlocked($freshCard, $v);
                    }
                }
            });

            return [
                'card' => $lockedCard->fresh(['program', 'customer', 'availableVouchers']),
                'unlocked_vouchers' => $unlockedVouchers,
                'transaction' => $stampTx,
            ];
        });
    }

    public function redeemVoucher(
        RewardVoucher $voucher,
        User $staff,
        ?int $branchId = null,
        ?string $note = null
    ): RewardVoucher {
        return DB::transaction(function () use ($voucher, $staff, $branchId, $note): RewardVoucher {
            /** @var RewardVoucher $lockedVoucher */
            $lockedVoucher = RewardVoucher::withoutGlobalScope('tenant')
                ->whereKey($voucher->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedVoucher->tenant_id !== $staff->tenant_id) {
                throw new LoyaltyRuleException('Cross-tenant reward redemption denied.');
            }

            if ($lockedVoucher->status === 'redeemed') {
                $when = $lockedVoucher->redeemed_at?->format('M j, Y g:i A') ?? 'earlier';
                throw new DuplicateRedemptionException(
                    "Voucher {$lockedVoucher->voucher_code} has already been redeemed ({$when}). Duplicate redemption blocked."
                );
            }

            if ($lockedVoucher->status !== 'available') {
                throw new LoyaltyRuleException("Voucher {$lockedVoucher->voucher_code} is {$lockedVoucher->status} and cannot be redeemed.");
            }

            if ($lockedVoucher->expires_at && $lockedVoucher->expires_at->isPast()) {
                $lockedVoucher->update(['status' => 'expired']);
                throw new LoyaltyRuleException("Voucher {$lockedVoucher->voucher_code} has expired.");
            }

            /** @var CustomerCard $lockedCard */
            $lockedCard = CustomerCard::withoutGlobalScope('tenant')
                ->whereKey($lockedVoucher->customer_card_id)
                ->lockForUpdate()
                ->firstOrFail();

            $effectiveBranchId = $branchId ?? $staff->branch_id ?? $lockedCard->branch_id;

            $lockedVoucher->update([
                'status' => 'redeemed',
                'redeemed_at' => now(),
                'redeemed_by_user_id' => $staff->id,
                'redeemed_branch_id' => $effectiveBranchId,
                'idempotency_key' => 'RDM-' . $lockedVoucher->id . '-' . Str::uuid(),
            ]);

            $lockedCard->increment('rewards_redeemed');

            StampTransaction::create([
                'tenant_id' => $lockedVoucher->tenant_id,
                'customer_card_id' => $lockedCard->id,
                'branch_id' => $effectiveBranchId,
                'staff_user_id' => $staff->id,
                'reward_voucher_id' => $lockedVoucher->id,
                'type' => 'reward_redeemed',
                'stamps_delta' => 0,
                'points_delta' => 0,
                'balance_after' => $lockedCard->current_stamps,
                'points_balance_after' => $lockedCard->points_balance,
                'note' => $note ?: "Redeemed {$lockedVoucher->reward_title} ({$lockedVoucher->voucher_code})",
            ]);

            AuditLog::record(
                action: 'reward.redeemed',
                description: "{$staff->name} redeemed voucher {$lockedVoucher->voucher_code}",
                tenantId: $lockedVoucher->tenant_id,
                userId: $staff->id,
                entityType: RewardVoucher::class,
                entityId: $lockedVoucher->id,
            );

            $tenantId = $lockedVoucher->tenant_id;
            $voucherId = $lockedVoucher->id;
            $cardId = $lockedCard->id;
            DB::afterCommit(function () use ($tenantId, $voucherId, $cardId): void {
                app(TenantCacheService::class)->invalidateTenant($tenantId);
                $freshCard = CustomerCard::withoutGlobalScope('tenant')->find($cardId);
                $freshVoucher = RewardVoucher::withoutGlobalScope('tenant')->find($voucherId);
                if ($freshCard && $freshVoucher) {
                    app(NotificationService::class)->notifyRewardRedeemed($freshCard, $freshVoucher);
                }
            });

            return $lockedVoucher->fresh(['card.program', 'customer', 'redeemedBy', 'redeemedBranch']);
        });
    }

    public function recordQrScan(QrCode $qrCode): void
    {
        $qrCode->increment('scan_count');
        $qrCode->update(['last_scanned_at' => now()]);
    }
}
