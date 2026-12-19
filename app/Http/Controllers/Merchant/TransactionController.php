<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\RewardVoucher;
use App\Models\StampTransaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $branchScope = ($user->isBranchManager() && $user->branch_id) ? $user->branch_id : null;

        $type = $request->query('type', 'all');
        $branchId = $branchScope ?? $request->query('branch_id', 'all');

        $transactions = StampTransaction::with(['card.customer', 'branch', 'staff', 'voucher'])
            ->when(in_array($type, ['stamp_earned', 'reward_unlocked', 'reward_redeemed'], true), fn ($q) => $q->where('type', $type))
            ->when(is_numeric($branchId), fn ($q) => $q->where('branch_id', (int) $branchId))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $vouchers = RewardVoucher::with(['customer', 'redeemedBy', 'redeemedBranch'])
            ->when($branchScope, fn ($q) => $q->where('redeemed_branch_id', $branchScope))
            ->latest()
            ->limit(10)
            ->get();

        $branches = Branch::when($branchScope, fn ($q) => $q->whereKey($branchScope))
            ->orderBy('name')
            ->get();

        return view('merchant.transactions.index', compact('transactions', 'vouchers', 'branches', 'type', 'branchId'));
    }
}
