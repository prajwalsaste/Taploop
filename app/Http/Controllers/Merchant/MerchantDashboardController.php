<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\CustomerCard;
use App\Models\Feedback;
use App\Models\LoyaltyProgram;
use App\Models\MenuEngagementEvent;
use App\Models\MenuItem;
use App\Models\QrCode;
use App\Models\RewardVoucher;
use App\Models\StampTransaction;
use App\Models\TagVisit;
use App\Services\PlanFeatureService;
use App\Services\TenantCacheService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MerchantDashboardController extends Controller
{
    public function index(Request $request, PlanFeatureService $planService, TenantCacheService $cache): View
    {
        $user = $request->user();
        $tenant = $user->tenant;
        $currentPlan = $planService->resolvePlan($tenant);

        [$range, $since, $until, $branchId] = $this->resolveFilters($request);

        $summary = $this->computeSummaryMetrics($tenant->id, $range, $since, $until, $branchId, $cache);
        $charts = $this->computeChartsAndBranches($since, $until, $branchId, $user);
        $branches = $charts['branches'];
        $programs = LoyaltyProgram::withCount('customerCards')->latest()->get();
        $primaryQr = QrCode::where('is_active', true)->first();

        $setupChecklist = $user->isBusinessOwner() ? [
            'profile' => (bool) ($tenant->name && ($tenant->support_phone || $tenant->support_email)),
            'logo' => ! empty($tenant->logo_url),
            'cover' => ! empty($tenant->cover_image_url),
            'program' => $programs->isNotEmpty(),
            'menu' => ($summary['stats']['menu_items_count'] ?? 0) > 0,
            'wifi' => ! empty($tenant->wifi_ssid),
            'socials' => ! empty($tenant->social_links) || ! empty($tenant->google_review_url),
            'qr' => $primaryQr !== null,
            'published' => (bool) $tenant->is_published,
        ] : null;
        $setupComplete = $setupChecklist ? ! in_array(false, $setupChecklist, true) : true;

        return view('merchant.dashboard', [
            'tenant' => $tenant,
            'user' => $user,
            'currentPlan' => $currentPlan,
            'range' => $range,
            'since' => $since,
            'until' => $until,
            'branchId' => $branchId,
            'branches' => $branches,
            'programs' => $programs,
            'primaryQr' => $primaryQr,
            'setupChecklist' => $setupChecklist,
            'setupComplete' => $setupComplete,
            'stats' => $summary['stats'],
            'recentTransactions' => $summary['recentTransactions'],
            'chartLabels' => $charts['chartLabels'],
            'chartVisits' => $charts['chartVisits'],
            'chartScans' => $charts['chartScans'],
            'branchPerformance' => $charts['branchPerformance'],
        ]);
    }

    public function liveMetrics(Request $request, TenantCacheService $cache): JsonResponse
    {
        $user = $request->user();
        [$range, $since, $until, $branchId] = $this->resolveFilters($request);
        $summary = $this->computeSummaryMetrics($user->tenant_id, $range, $since, $until, $branchId, $cache);

        return response()->json([
            'ok' => true,
            'updated_at' => now()->format('g:i:s A'),
            'stats' => $summary['stats'],
            'recent_transactions' => $summary['recentTransactions'],
        ]);
    }

    /**
     * @return array{0: string, 1: Carbon, 2: Carbon, 3: ?int}
     */
    private function resolveFilters(Request $request): array
    {
        $user = $request->user();
        $range = (string) $request->query('range', '30d');
        $until = now()->endOfDay();

        $since = match ($range) {
            'today' => now()->startOfDay(),
            '7d' => now()->subDays(6)->startOfDay(),
            '90d' => now()->subDays(89)->startOfDay(),
            'custom' => $request->query('start_date') ? Carbon::parse($request->query('start_date'))->startOfDay() : now()->subDays(29)->startOfDay(),
            default => now()->subDays(29)->startOfDay(),
        };

        if ($range === 'custom' && $request->query('end_date')) {
            $until = Carbon::parse($request->query('end_date'))->endOfDay();
        }

        if ($since->greaterThan($until)) {
            $since = $until->copy()->subDays(29)->startOfDay();
        }

        $branchId = null;
        if ($user->isBranchManager() && $user->branch_id) {
            $branchId = $user->branch_id;
        } elseif (is_numeric($request->query('branch_id'))) {
            $branchId = Branch::whereKey((int) $request->query('branch_id'))->value('id');
        }

        return [$range, $since, $until, $branchId];
    }

    private function computeSummaryMetrics(
        int $tenantId,
        string $range,
        Carbon $since,
        Carbon $until,
        ?int $branchId,
        TenantCacheService $cache
    ): array {
        $cacheKey = 'dashboard_summary:' . md5($range . '|' . ($range === 'custom' ? $since->timestamp . ':' . $until->timestamp : '') . '|' . ($branchId ?? 'all'));

        return $cache->remember($tenantId, $cacheKey, 15, function () use ($since, $until, $branchId) {
            $sinceStr = $since->toDateTimeString();
            $untilStr = $until->toDateTimeString();

            $cardAgg = CustomerCard::when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->selectRaw(
                    'COUNT(*) as total_members,
                    SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as new_customers,
                    SUM(CASE WHEN lifetime_stamps >= 2 THEN 1 ELSE 0 END) as verified_repeat,
                    SUM(CASE WHEN last_stamped_at >= ? THEN 1 ELSE 0 END) as active_members',
                    [$sinceStr, $untilStr, $sinceStr]
                )
                ->first();

            $txAgg = StampTransaction::whereBetween('created_at', [$sinceStr, $untilStr])
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->selectRaw(
                    "COALESCE(SUM(CASE WHEN type = 'stamp_earned' THEN stamps_delta ELSE 0 END), 0) as stamps_issued,
                    SUM(CASE WHEN type = 'stamp_earned' THEN 1 ELSE 0 END) as verified_visits,
                    SUM(CASE WHEN type = 'reward_unlocked' THEN 1 ELSE 0 END) as rewards_earned,
                    SUM(CASE WHEN type = 'reward_redeemed' THEN 1 ELSE 0 END) as rewards_redeemed"
                )
                ->first();

            $voucherAgg = RewardVoucher::selectRaw(
                "COUNT(*) as total_earned,
                SUM(CASE WHEN status = 'redeemed' THEN 1 ELSE 0 END) as total_redeemed"
            )->first();

            $publicTagScans = TagVisit::whereBetween('created_at', [$sinceStr, $untilStr])
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->count();

            $menuEngagement = MenuEngagementEvent::whereBetween('created_at', [$sinceStr, $untilStr])
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->count();

            $feedbackAgg = Feedback::whereBetween('created_at', [$sinceStr, $untilStr])
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->selectRaw('COUNT(*) as total_count, COALESCE(AVG(rating), 0) as avg_rating')
                ->first();

            $menuItemsCount = MenuItem::where('is_available', true)->count();

            $totalMembers = (int) ($cardAgg?->total_members ?? 0);
            $verifiedRepeat = (int) ($cardAgg?->verified_repeat ?? 0);
            $totalVouchersEarned = (int) ($voucherAgg?->total_earned ?? 0);
            $totalVouchersRedeemed = (int) ($voucherAgg?->total_redeemed ?? 0);

            $stats = [
                'total_members' => $totalMembers,
                'new_customers' => (int) ($cardAgg?->new_customers ?? 0),
                'verified_repeat' => $verifiedRepeat,
                'retention_rate' => $totalMembers > 0 ? round(($verifiedRepeat / $totalMembers) * 100, 1) : 0,
                'active_members' => (int) ($cardAgg?->active_members ?? 0),
                'stamps_issued' => (int) ($txAgg?->stamps_issued ?? 0),
                'verified_visits' => (int) ($txAgg?->verified_visits ?? 0),
                'rewards_earned' => (int) ($txAgg?->rewards_earned ?? 0),
                'rewards_redeemed' => (int) ($txAgg?->rewards_redeemed ?? 0),
                'redemption_rate' => $totalVouchersEarned > 0
                    ? round(($totalVouchersRedeemed / $totalVouchersEarned) * 100, 1)
                    : 0,
                'public_tag_scans' => $publicTagScans,
                'menu_engagement' => $menuEngagement,
                'menu_items_count' => $menuItemsCount,
                'avg_feedback' => round((float) ($feedbackAgg?->avg_rating ?? 0), 1),
                'feedback_count' => (int) ($feedbackAgg?->total_count ?? 0),
            ];

            $recentTransactions = StampTransaction::with(['card.customer', 'branch', 'staff'])
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->latest()
                ->limit(8)
                ->get()
                ->map(fn ($tx) => [
                    'id' => $tx->id,
                    'member' => $tx->card?->customer?->name ?? 'Member',
                    'card_code' => $tx->card?->card_code ?? '',
                    'type' => $tx->type,
                    'stamps_delta' => $tx->stamps_delta,
                    'branch' => $tx->branch?->name ?? '—',
                    'time' => $tx->created_at?->diffForHumans() ?? '',
                ])
                ->values()
                ->all();

            return compact('stats', 'recentTransactions');
        });
    }

    private function computeChartsAndBranches(Carbon $since, Carbon $until, ?int $branchId, $user): array
    {
        $chartStart = $since->copy();
        if ($chartStart->diffInDays($until) > 30) {
            $chartStart = $until->copy()->subDays(29)->startOfDay();
        }
        $period = CarbonPeriod::create($chartStart, $until);

        $dailyVisits = StampTransaction::where('type', 'stamp_earned')
            ->whereBetween('created_at', [$chartStart, $until])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $dailyScans = TagVisit::whereBetween('created_at', [$chartStart, $until])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $chartLabels = [];
        $chartVisits = [];
        $chartScans = [];

        foreach ($period as $date) {
            $key = $date->format('Y-m-d');
            $chartLabels[] = $date->format('M j');
            $chartVisits[] = (int) ($dailyVisits[$key] ?? 0);
            $chartScans[] = (int) ($dailyScans[$key] ?? 0);
        }

        $branchPerformance = Branch::when($user->isBranchManager() && $user->branch_id, fn ($q) => $q->whereKey($user->branch_id))
            ->withCount([
                'customerCards',
                'stampTransactions as verified_visits_count' => fn ($q) => $q->where('type', 'stamp_earned')->whereBetween('created_at', [$since, $until]),
            ])
            ->orderBy('name')
            ->get();

        return [
            'chartLabels' => $chartLabels,
            'chartVisits' => $chartVisits,
            'chartScans' => $chartScans,
            'branchPerformance' => $branchPerformance,
            'branches' => $branchPerformance,
        ];
    }
}
