<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\CustomerCard;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerDirectoryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $branchScope = ($user->isBranchManager() && $user->branch_id) ? $user->branch_id : null;
        $search = trim((string) $request->query('search', ''));
        $segment = (string) $request->query('segment', $request->query('consent', 'all'));

        $cards = CustomerCard::with(['customer', 'program', 'branch', 'availableVouchers'])
            ->when($branchScope, fn ($q) => $q->where('branch_id', $branchScope))
            ->when($search !== '', function ($outer) use ($search) {
                $outer->where(function ($query) use ($search) {
                    $query->where('card_code', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($sub) use ($search) {
                            $sub->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%");
                        });
                });
            })
            ->when($segment === 'new', fn ($q) => $q->where('created_at', '>=', now()->subDays(14)))
            ->when(in_array($segment, ['returning', 'repeat'], true), fn ($q) => $q->where('lifetime_stamps', '>=', 2))
            ->when($segment === 'inactive', fn ($q) => $q->where(fn ($sub) => $sub->whereNull('last_stamped_at')->orWhere('last_stamped_at', '<', now()->subDays(30))))
            ->when($segment === 'frequent', fn ($q) => $q->where('lifetime_stamps', '>=', 6))
            ->when($segment === 'unused_rewards', fn ($q) => $q->whereHas('availableVouchers'))
            ->when($segment === 'close_to_reward', function ($q) {
                $q->whereHas('program', function ($pq) {
                    $pq->whereRaw('customer_cards.current_stamps >= GREATEST(1, loyalty_programs.stamps_required - 2)')
                        ->whereRaw('customer_cards.current_stamps < loyalty_programs.stamps_required');
                });
            })
            ->when($segment === 'opted_in', fn ($q) => $q->whereHas('customer', fn ($sub) => $sub->where('marketing_consent', true)))
            ->latest('last_stamped_at')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $since14 = now()->subDays(14)->toDateTimeString();
        $cardAgg = CustomerCard::when($branchScope, fn ($q) => $q->where('branch_id', $branchScope))
            ->selectRaw(
                'COUNT(*) as total_cards,
                SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as new_cards,
                SUM(CASE WHEN lifetime_stamps >= 2 THEN 1 ELSE 0 END) as repeat_cards',
                [$since14]
            )->first();

        $crmStats = [
            'total' => (int) ($cardAgg?->total_cards ?? 0),
            'new' => (int) ($cardAgg?->new_cards ?? 0),
            'repeat' => (int) ($cardAgg?->repeat_cards ?? 0),
            'unused_rewards' => CustomerCard::when($branchScope, fn ($q) => $q->where('branch_id', $branchScope))->whereHas('availableVouchers')->count(),
            'opted_in' => CustomerCard::when($branchScope, fn ($q) => $q->where('branch_id', $branchScope))->whereHas('customer', fn ($q) => $q->where('marketing_consent', true))->count(),
        ];

        return view('merchant.customers.index', compact('cards', 'search', 'segment', 'crmStats'));
    }

    public function show(Request $request, CustomerCard $card): View
    {
        $user = $request->user();
        abort_unless($card->tenant_id === $user->tenant_id, 403);
        if ($user->isBranchManager() && $user->branch_id && $card->branch_id !== $user->branch_id) {
            abort(403, 'Branch Managers can only inspect customers enrolled at their assigned branch.');
        }

        $card->load([
            'customer',
            'program',
            'branch',
            'vouchers' => fn ($q) => $q->with(['redeemedBy', 'redeemedBranch'])->latest(),
            'transactions' => fn ($q) => $q->with(['branch', 'staff'])->latest(),
        ]);

        return view('merchant.customers.show', compact('card'));
    }

    public function export(Request $request): StreamedResponse
    {
        $user = $request->user();
        $tenantSlug = $user->tenant->slug;
        $filename = "taploop-customers-{$tenantSlug}-" . now()->format('Ymd') . '.csv';

        $cards = CustomerCard::with(['customer', 'program', 'branch'])
            ->when($user->isBranchManager() && $user->branch_id, fn ($q) => $q->where('branch_id', $user->branch_id))
            ->orderByDesc('lifetime_stamps')
            ->get();

        return response()->streamDownload(function () use ($cards) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Public UUID',
                'Card Code',
                'Customer Name',
                'Phone',
                'Email',
                'Birthday',
                'Marketing Consent',
                'Program',
                'Branch',
                'Current Stamps',
                'Lifetime Stamps',
                'Points Balance',
                'Rewards Earned',
                'Rewards Redeemed',
                'Last Visit',
            ]);

            foreach ($cards as $card) {
                $c = $card->customer;
                fputcsv($out, [
                    $card->public_uuid,
                    $card->card_code,
                    $c?->name,
                    $c?->phone,
                    $c?->email,
                    $c?->birthday?->format('Y-m-d'),
                    $c?->marketing_consent ? 'Yes' : 'No',
                    $card->program?->name,
                    $card->branch?->name,
                    $card->current_stamps,
                    $card->lifetime_stamps,
                    $card->points_balance,
                    $card->rewards_earned,
                    $card->rewards_redeemed,
                    $card->last_stamped_at?->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
