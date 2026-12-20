<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CustomerCard;
use App\Models\LoyaltyProgram;
use App\Models\RewardVoucher;
use App\Services\LoyaltyEngineService;
use App\Services\QrCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function __construct(
        private readonly QrCodeService $qrCodeService,
        private readonly LoyaltyEngineService $loyaltyEngine,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $cards = CustomerCard::withoutGlobalScope('tenant')
            ->with(['tenant', 'program', 'branch', 'availableVouchers'])
            ->where('user_id', $user->id)
            ->latest('last_stamped_at')
            ->latest()
            ->get();

        $availableVouchers = RewardVoucher::withoutGlobalScope('tenant')
            ->with(['card.tenant', 'program'])
            ->where('user_id', $user->id)
            ->where('status', 'available')
            ->latest()
            ->get();

        $enrolledProgramIds = $cards->pluck('loyalty_program_id')->all();

        $discoverPrograms = LoyaltyProgram::withoutGlobalScope('tenant')
            ->with('tenant')
            ->where('is_active', true)
            ->whereHas('tenant', fn ($q) => $q->whereNull('archived_at')->where('is_approved', true)->whereIn('status', ['active', 'trial']))
            ->when(count($enrolledProgramIds) > 0, fn ($q) => $q->whereNotIn('id', $enrolledProgramIds))
            ->limit(6)
            ->get();

        return view('wallet.index', compact('user', 'cards', 'availableVouchers', 'discoverPrograms'));
    }

    public function showCard(Request $request, CustomerCard $card): View
    {
        abort_unless($card->user_id === $request->user()->id, 403);

        $card->load([
            'tenant',
            'program',
            'branch',
            'vouchers' => fn ($q) => $q->withoutGlobalScope('tenant')->latest(),
            'transactions' => fn ($q) => $q->withoutGlobalScope('tenant')->with(['branch', 'staff'])->latest()->limit(15),
        ]);

        $cardQrUri = $this->qrCodeService->svgDataUri($card->qr_token);

        $voucherQrUris = [];
        foreach ($card->vouchers->where('status', 'available') as $voucher) {
            $voucherQrUris[$voucher->id] = $this->qrCodeService->svgDataUri($voucher->qr_token);
        }

        return view('wallet.card-show', compact('card', 'cardQrUri', 'voucherQrUris'));
    }

    public function liveCard(Request $request, CustomerCard $card): JsonResponse
    {
        abort_unless($card->user_id === $request->user()->id, 403);

        $card->load([
            'program',
            'vouchers' => fn ($q) => $q->withoutGlobalScope('tenant')->where('status', 'available')->latest(),
            'transactions' => fn ($q) => $q->withoutGlobalScope('tenant')->with('branch')->latest()->limit(8),
        ]);

        return response()->json([
            'ok' => true,
            'current_stamps' => $card->current_stamps,
            'stamps_required' => $card->effectiveStampsRequired(),
            'stamps_remaining' => $card->stampsRemaining(),
            'rewards_earned' => $card->rewards_earned,
            'rewards_redeemed' => $card->rewards_redeemed,
            'available_vouchers' => $card->vouchers->map(fn ($v) => [
                'id' => $v->id,
                'voucher_code' => $v->voucher_code,
                'reward_title' => $v->reward_title,
                'qr_uri' => $this->qrCodeService->svgDataUri($v->qr_token),
            ])->values(),
            'transactions' => $card->transactions->map(fn ($tx) => [
                'id' => $tx->id,
                'note' => $tx->note ?: ucwords(str_replace('_', ' ', $tx->type)),
                'branch' => $tx->branch?->name ?? $card->tenant?->name,
                'stamps_delta' => $tx->stamps_delta,
                'time_human' => $tx->created_at?->diffForHumans(),
            ])->values(),
            'updated_at' => now()->format('g:i:s A'),
        ]);
    }

    public function enrollProgram(Request $request, LoyaltyProgram $program): RedirectResponse
    {
        abort_unless($program->is_active && $program->tenant?->isActive(), 404);

        $card = $this->loyaltyEngine->enrollCustomer($request->user(), $program);

        return redirect()
            ->route('wallet.cards.show', $card)
            ->with('success', "Joined {$program->tenant->name} — {$program->name}!");
    }
}
