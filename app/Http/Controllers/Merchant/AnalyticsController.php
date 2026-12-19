<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\CustomerCard;
use App\Models\Feedback;
use App\Models\RewardVoucher;
use App\Models\StampTransaction;
use App\Models\TagVisit;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $days = in_array((int) $request->query('days', 14), [7, 14, 30], true) ? (int) $request->query('days', 14) : 14;
        $since = now()->subDays($days - 1)->startOfDay();

        $totalCards = CustomerCard::count();
        $repeatCustomers = CustomerCard::where('lifetime_stamps', '>=', 2)->count();
        $newCustomersPeriod = CustomerCard::where('created_at', '>=', $since)->count();
        $repeatRate = $totalCards > 0 ? round(($repeatCustomers / $totalCards) * 100, 1) : 0;

        $totalRevenueInr = (float) StampTransaction::sum('purchase_amount_inr');
        $totalStamps = (int) StampTransaction::where('type', 'stamp_earned')->sum('stamps_delta');
        $totalRedemptions = RewardVoucher::where('status', 'redeemed')->count();
        $totalTagVisits = TagVisit::count();
        $avgFeedback = round((float) Feedback::avg('rating'), 1);

        $period = CarbonPeriod::create($since, now()->startOfDay());
        $dailyStamps = StampTransaction::where('type', 'stamp_earned')
            ->where('created_at', '>=', $since)
            ->selectRaw('DATE(created_at) as day, SUM(stamps_delta) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $dailyVisits = TagVisit::where('created_at', '>=', $since)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $dailyNewMembers = CustomerCard::where('created_at', '>=', $since)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $labels = [];
        $stampsSeries = [];
        $visitsSeries = [];
        $membersSeries = [];

        foreach ($period as $date) {
            $key = $date->format('Y-m-d');
            $labels[] = $date->format('M j');
            $stampsSeries[] = (int) ($dailyStamps[$key] ?? 0);
            $visitsSeries[] = (int) ($dailyVisits[$key] ?? 0);
            $membersSeries[] = (int) ($dailyNewMembers[$key] ?? 0);
        }

        $branchStats = Branch::withCount(['customerCards', 'stampTransactions'])->get();

        return view('merchant.analytics.index', compact(
            'days',
            'totalCards',
            'repeatCustomers',
            'newCustomersPeriod',
            'repeatRate',
            'totalRevenueInr',
            'totalStamps',
            'totalRedemptions',
            'totalTagVisits',
            'avgFeedback',
            'labels',
            'stampsSeries',
            'visitsSeries',
            'membersSeries',
            'branchStats'
        ));
    }
}
