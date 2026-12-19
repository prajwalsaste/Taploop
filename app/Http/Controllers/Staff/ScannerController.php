<?php

namespace App\Http\Controllers\Staff;

use App\Exceptions\DuplicateRedemptionException;
use App\Exceptions\LoyaltyRuleException;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\CustomerCard;
use App\Models\RewardVoucher;
use App\Models\StampTransaction;
use App\Services\LoyaltyEngineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScannerController extends Controller
{
    public function __construct(private readonly LoyaltyEngineService $loyaltyEngine) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $branches = Branch::where('is_active', true)
            ->when(! $user->isBusinessOwner() && $user->branch_id, fn ($q) => $q->whereKey($user->branch_id))
            ->get();
        $recentCards = CustomerCard::with(['customer', 'program', 'availableVouchers'])
            ->latest('last_stamped_at')
            ->latest()
            ->limit(6)
            ->get();

        $recentActivity = StampTransaction::with(['card.customer', 'branch', 'staff'])
            ->latest()
            ->limit(8)
            ->get();

        $todayScans = StampTransaction::where('created_at', '>=', now()->startOfDay())
            ->where('type', 'stamp_earned')
            ->count();

        $todayRedemptions = StampTransaction::where('created_at', '>=', now()->startOfDay())
            ->where('type', 'reward_redeemed')
            ->count();

        $prefillCode = (string) $request->query('code', '');

        return view('staff.scanner', compact(
            'user',
            'branches',
            'recentCards',
            'recentActivity',
            'todayScans',
            'todayRedemptions',
            'prefillCode'
        ));
    }

    public function lookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:120'],
        ]);

        $user = $request->user();
        $result = $this->loyaltyEngine->resolveScanTarget($validated['code'], $user->tenant_id);

        if (! $result) {
            return response()->json([
                'found' => false,
                'message' => 'No matching loyalty card or voucher found in your business workspace.',
            ], 404);
        }

        $card = $result['card'];
        $voucher = $result['voucher'];

        return response()->json([
            'found' => true,
            'kind' => $result['kind'],
            'card' => [
                'id' => $card->id,
                'card_code' => $card->card_code,
                'qr_token' => $card->qr_token,
                'current_stamps' => $card->current_stamps,
                'stamps_required' => $card->program->stamps_required,
                'lifetime_stamps' => $card->lifetime_stamps,
                'rewards_earned' => $card->rewards_earned,
                'rewards_redeemed' => $card->rewards_redeemed,
                'status' => $card->status,
                'customer_name' => $card->customer->name,
                'customer_email' => $card->customer->email,
                'program_name' => $card->program->name,
                'reward_title' => $card->program->reward_title,
                'available_vouchers' => $card->availableVouchers->map(fn (RewardVoucher $v) => [
                    'id' => $v->id,
                    'voucher_code' => $v->voucher_code,
                    'reward_title' => $v->reward_title,
                    'status' => $v->status,
                    'issued_at' => $v->issued_at?->format('M j, Y'),
                ])->values(),
            ],
            'scanned_voucher' => $voucher ? [
                'id' => $voucher->id,
                'voucher_code' => $voucher->voucher_code,
                'reward_title' => $voucher->reward_title,
                'status' => $voucher->status,
                'issued_at' => $voucher->issued_at?->format('M j, Y g:i A'),
                'redeemed_at' => $voucher->redeemed_at?->format('M j, Y g:i A'),
                'redeemed_by' => $voucher->redeemedBy?->name,
            ] : null,
        ]);
    }

    public function stamp(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'card_id' => ['required', 'integer'],
            'stamps' => ['required', 'integer', 'min:1', 'max:10'],
            'branch_id' => ['nullable', 'integer'],
            'purchase_amount' => ['nullable', 'numeric', 'min:0', 'max:500000'],
            'purchase_reference' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:255'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ]);

        $user = $request->user();
        $card = CustomerCard::whereKey($validated['card_id'])->first();

        if (! $card) {
            return $this->errorResponse($request, 'Card not found in your business workspace.', 404);
        }

        if (! $user->isBusinessOwner() && $user->branch_id) {
            if (! empty($validated['branch_id']) && (int) $validated['branch_id'] !== $user->branch_id) {
                return $this->errorResponse($request, 'You are restricted to stamping at your assigned branch.', 403);
            }
            $branchId = $user->branch_id;
        } else {
            $branchId = $validated['branch_id'] ?? $user->branch_id;
            if ($branchId) {
                $branch = Branch::whereKey($branchId)->first();
                $branchId = $branch?->id;
            }
        }

        $amountInr = isset($validated['purchase_amount']) && $validated['purchase_amount'] !== '' ? (float) $validated['purchase_amount'] : null;

        try {
            $result = $this->loyaltyEngine->awardStamps(
                card: $card,
                staff: $user,
                stamps: (int) $validated['stamps'],
                branchId: $branchId,
                purchaseAmountCents: $amountInr !== null ? (int) round($amountInr * 100) : null,
                note: $validated['note'] ?? null,
                idempotencyKey: $validated['idempotency_key'] ?? null,
                purchaseReference: $validated['purchase_reference'] ?? null,
                purchaseAmountInr: $amountInr,
            );
        } catch (DuplicateRedemptionException $e) {
            return $this->errorResponse($request, $e->getMessage(), 409);
        } catch (LoyaltyRuleException $e) {
            return $this->errorResponse($request, $e->getMessage(), 422);
        }

        $unlockedCount = count($result['unlocked_vouchers']);
        $updatedCard = $result['card'];

        $message = $unlockedCount > 0
            ? "Added {$validated['stamps']} stamp(s)! Reward unlocked for {$updatedCard->customer->name}!"
            : "Added {$validated['stamps']} stamp(s) to {$updatedCard->customer->name}'s card.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'unlocked_count' => $unlockedCount,
                'card' => [
                    'id' => $updatedCard->id,
                    'card_code' => $updatedCard->card_code,
                    'current_stamps' => $updatedCard->current_stamps,
                    'stamps_required' => $updatedCard->program->stamps_required,
                    'lifetime_stamps' => $updatedCard->lifetime_stamps,
                    'rewards_earned' => $updatedCard->rewards_earned,
                    'rewards_redeemed' => $updatedCard->rewards_redeemed,
                    'available_vouchers' => $updatedCard->availableVouchers->map(fn (RewardVoucher $v) => [
                        'id' => $v->id,
                        'voucher_code' => $v->voucher_code,
                        'reward_title' => $v->reward_title,
                        'status' => $v->status,
                        'issued_at' => $v->issued_at?->format('M j, Y'),
                    ])->values(),
                ],
            ]);
        }

        return back()->with('success', $message);
    }

    public function redeem(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'voucher_id' => ['required', 'integer'],
            'branch_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $voucher = RewardVoucher::whereKey($validated['voucher_id'])->first();

        if (! $voucher) {
            return $this->errorResponse($request, 'Reward voucher not found in your business workspace.', 404);
        }

        if (! $user->isBusinessOwner() && $user->branch_id) {
            if (! empty($validated['branch_id']) && (int) $validated['branch_id'] !== $user->branch_id) {
                return $this->errorResponse($request, 'You are restricted to redeeming at your assigned branch.', 403);
            }
            $branchId = $user->branch_id;
        } else {
            $branchId = $validated['branch_id'] ?? $user->branch_id;
            if ($branchId) {
                $branch = Branch::whereKey($branchId)->first();
                $branchId = $branch?->id;
            }
        }

        try {
            $redeemed = $this->loyaltyEngine->redeemVoucher(
                voucher: $voucher,
                staff: $user,
                branchId: $branchId,
                note: $validated['note'] ?? null,
            );
        } catch (DuplicateRedemptionException $e) {
            return $this->errorResponse($request, $e->getMessage(), 409);
        } catch (LoyaltyRuleException $e) {
            return $this->errorResponse($request, $e->getMessage(), 422);
        }

        $message = "Redeemed '{$redeemed->reward_title}' ({$redeemed->voucher_code})!";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'voucher' => [
                    'id' => $redeemed->id,
                    'voucher_code' => $redeemed->voucher_code,
                    'status' => $redeemed->status,
                    'redeemed_at' => $redeemed->redeemed_at?->format('M j, Y g:i A'),
                ],
                'available_vouchers' => $redeemed->card->availableVouchers->map(fn (RewardVoucher $v) => [
                    'id' => $v->id,
                    'voucher_code' => $v->voucher_code,
                    'reward_title' => $v->reward_title,
                    'status' => $v->status,
                    'issued_at' => $v->issued_at?->format('M j, Y'),
                ])->values(),
            ]);
        }

        return back()->with('success', $message);
    }

    private function errorResponse(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $message], $status);
        }

        return back()->with('error', $message);
    }
}
