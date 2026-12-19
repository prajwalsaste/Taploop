<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\CustomerCard;
use App\Models\Feedback;
use App\Models\MenuEngagementEvent;
use App\Models\RewardVoucher;
use App\Models\StampTransaction;
use App\Models\TagVisit;
use App\Services\PlanFeatureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InsightsRoiController extends Controller
{
    public function index(Request $request, PlanFeatureService $planService): View
    {
        $tenant = $request->user()->tenant;
        $plan = $planService->resolvePlan($tenant);

        $measured = [
            'menu_views' => MenuEngagementEvent::where('event_type', 'menu_view')->count(),
            'menu_item_clicks' => MenuEngagementEvent::where('event_type', 'item_click')->count(),
            'tag_scans' => TagVisit::count(),
            'total_members' => CustomerCard::count(),
            'verified_repeat_customers' => CustomerCard::where('lifetime_stamps', '>=', 2)->count(),
            'stamps_issued' => (int) StampTransaction::where('type', 'stamp_earned')->sum('stamps_delta'),
            'rewards_redeemed' => RewardVoucher::where('status', 'redeemed')->count(),
            'avg_feedback' => round((float) Feedback::avg('rating'), 1),
            'feedback_count' => Feedback::count(),
        ];

        $measured['retention_rate'] = $measured['total_members'] > 0
            ? round(($measured['verified_repeat_customers'] / $measured['total_members']) * 100, 1)
            : 0;

        $branchComparison = Branch::withCount(['customerCards', 'stampTransactions'])
            ->withCount(['qrCodes as total_qr_tags'])
            ->get();

        $staffActivity = StampTransaction::query()
            ->select('staff_user_id', DB::raw('COUNT(*) as actions_count'), DB::raw('SUM(stamps_delta) as stamps_total'))
            ->whereNotNull('staff_user_id')
            ->with('staff:id,name,role')
            ->groupBy('staff_user_id')
            ->orderByDesc('stamps_total')
            ->limit(8)
            ->get();

        $defaultSubscriptionInr = $plan?->monthly_price_inr ?? 2499;

        return view('merchant.insights.index', compact(
            'tenant',
            'measured',
            'branchComparison',
            'staffActivity',
            'defaultSubscriptionInr'
        ));
    }
}
