<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\CustomerCard;
use App\Models\HotelRequest;
use App\Models\RewardVoucher;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\TapLoopNotification;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotificationService
{
    public function notifyCustomerVerified(User $customer): void
    {
        $this->safeNotify($customer, new TapLoopNotification(
            category: 'customer_verified',
            title: 'Email Address Verified',
            message: 'Your TapLoop loyalty wallet is verified and ready for stamp collection.',
            actionUrl: route('wallet.index'),
            actionLabel: 'Open Wallet',
        ));
    }

    public function notifyMembershipCreated(User $customer, CustomerCard $card): void
    {
        $card->loadMissing(['tenant', 'program']);

        $this->safeNotify($customer, new TapLoopNotification(
            category: 'membership_created',
            title: 'Loyalty Card Activated',
            message: "You joined {$card->tenant->name} ({$card->program->name}). Card code: {$card->card_code}.",
            actionUrl: route('wallet.cards.show', $card),
            actionLabel: 'View Card',
            meta: ['tenant_id' => $card->tenant_id, 'card_id' => $card->id],
        ));
    }

    public function notifyStampAwarded(CustomerCard $card, int $stamps, int $balanceAfter): void
    {
        $card->loadMissing(['customer', 'tenant', 'program']);
        if (! $card->customer) {
            return;
        }

        $required = $card->effectiveStampsRequired();

        $this->safeNotify($card->customer, new TapLoopNotification(
            category: 'stamp_earned',
            title: "+{$stamps} Stamp Awarded at {$card->tenant->name}",
            message: "Your {$card->program->name} balance is now {$balanceAfter}/{$required}.",
            actionUrl: route('wallet.cards.show', $card),
            actionLabel: 'View Progress',
            meta: ['tenant_id' => $card->tenant_id, 'card_id' => $card->id],
        ));
    }

    public function notifyRewardUnlocked(CustomerCard $card, RewardVoucher $voucher): void
    {
        $card->loadMissing(['customer', 'tenant']);
        if (! $card->customer) {
            return;
        }

        $this->safeNotify($card->customer, new TapLoopNotification(
            category: 'reward_unlocked',
            title: 'Reward Unlocked!',
            message: "{$card->tenant->name}: {$voucher->reward_title} is ready to redeem ({$voucher->voucher_code}).",
            actionUrl: route('wallet.cards.show', $card),
            actionLabel: 'Open Voucher',
            meta: ['tenant_id' => $card->tenant_id, 'voucher_id' => $voucher->id],
        ));
    }

    public function notifyRewardRedeemed(CustomerCard $card, RewardVoucher $voucher): void
    {
        $card->loadMissing(['customer', 'tenant']);
        if (! $card->customer) {
            return;
        }

        $this->safeNotify($card->customer, new TapLoopNotification(
            category: 'reward_redeemed',
            title: 'Reward Redeemed',
            message: "Redeemed '{$voucher->reward_title}' at {$card->tenant->name} ({$voucher->voucher_code}).",
            actionUrl: route('wallet.cards.show', $card),
            actionLabel: 'View History',
            meta: ['tenant_id' => $card->tenant_id, 'voucher_id' => $voucher->id],
        ));
    }

    public function notifyStaffInvited(User $member, Tenant $tenant): void
    {
        $this->safeNotify($member, new TapLoopNotification(
            category: 'staff_invited',
            title: "Invited to {$tenant->name}",
            message: "You have been added as {$member->role->label()} in the {$tenant->name} workspace on TapLoop.",
            actionUrl: route('login'),
            actionLabel: 'Sign In to Workspace',
            meta: ['tenant_id' => $tenant->id],
            sendEmail: true,
        ));
    }

    public function notifyHotelRequestSubmitted(Tenant $tenant, HotelRequest $hotelRequest): void
    {
        $operators = User::where('tenant_id', $tenant->id)
            ->whereIn('role', [UserRole::BusinessOwner->value, UserRole::BranchManager->value, UserRole::Staff->value])
            ->where('is_active', true)
            ->get();

        foreach ($operators as $operator) {
            $this->safeNotify($operator, new TapLoopNotification(
                category: 'hotel_request',
                title: "Room {$hotelRequest->room_number} Request",
                message: ucwords(str_replace('_', ' ', $hotelRequest->request_type)) . ": {$hotelRequest->title}",
                actionUrl: route('merchant.hotel.index'),
                actionLabel: 'View Hotel Requests',
                meta: ['tenant_id' => $tenant->id, 'hotel_request_id' => $hotelRequest->id],
            ));
        }
    }

    public function notifySubscriptionStatus(Tenant $tenant, string $title, string $message): void
    {
        $owners = User::where('tenant_id', $tenant->id)
            ->where('role', UserRole::BusinessOwner->value)
            ->where('is_active', true)
            ->get();

        foreach ($owners as $owner) {
            $this->safeNotify($owner, new TapLoopNotification(
                category: 'subscription_status',
                title: $title,
                message: $message,
                actionUrl: route('merchant.subscription.index'),
                actionLabel: 'Manage Plan',
                meta: ['tenant_id' => $tenant->id],
                sendEmail: true,
            ));
        }
    }

    private function safeNotify(User $recipient, TapLoopNotification $notification): void
    {
        try {
            $recipient->notify($notification);
        } catch (Throwable $e) {
            Log::warning('In-app/transactional notification dispatch failed', [
                'user_id' => $recipient->id,
                'category' => $notification->category,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
