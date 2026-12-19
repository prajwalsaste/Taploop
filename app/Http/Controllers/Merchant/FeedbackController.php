<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use App\Services\TenantCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeedbackController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $tenant = $user->tenant;
        $statusFilter = $request->query('status', 'all');
        $ratingFilter = $request->query('rating', 'all');
        $branchScope = ($user->isBranchManager() && $user->branch_id) ? $user->branch_id : null;

        $feedbacks = Feedback::with(['branch', 'customer'])
            ->when($branchScope, fn ($q) => $q->where('branch_id', $branchScope))
            ->when(in_array($statusFilter, ['new', 'reviewed', 'resolved'], true), fn ($q) => $q->where('status', $statusFilter))
            ->when(in_array($ratingFilter, ['1', '2', '3', '4', '5'], true), fn ($q) => $q->where('rating', (int) $ratingFilter))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $agg = Feedback::when($branchScope, fn ($q) => $q->where('branch_id', $branchScope))
            ->selectRaw('COUNT(*) as total_count, COALESCE(AVG(rating), 0) as avg_rating')
            ->first();
        $avgRating = round((float) ($agg?->avg_rating ?? 0), 1);
        $totalCount = (int) ($agg?->total_count ?? 0);

        return view('merchant.feedback.index', compact(
            'tenant',
            'feedbacks',
            'avgRating',
            'totalCount',
            'statusFilter',
            'ratingFilter'
        ));
    }

    public function update(Request $request, Feedback $feedback): RedirectResponse
    {
        $user = $request->user();
        abort_unless($feedback->tenant_id === $user->tenant_id, 403);
        if ($user->isBranchManager() && $user->branch_id && $feedback->branch_id !== $user->branch_id) {
            abort(403, 'Branch Managers can only manage feedback for their assigned branch.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:new,reviewed,resolved'],
            'staff_reply' => ['nullable', 'string', 'max:1000'],
        ]);

        $feedback->update($validated);
        app(TenantCacheService::class)->invalidateTenant($user->tenant_id);

        return back()->with('success', 'Feedback updated.');
    }

    public function updateChannels(Request $request): RedirectResponse
    {
        $tenant = $request->user()->tenant;

        $validated = $request->validate([
            'google_review_url' => ['nullable', 'url', 'max:500'],
            'wifi_ssid' => ['nullable', 'string', 'max:100'],
            'wifi_password' => ['nullable', 'string', 'max:100'],
            'wifi_security' => ['required', 'in:WPA2,WPA3,Open'],
            'wifi_note' => ['nullable', 'string', 'max:255'],
        ]);

        $tenant->update($validated);
        app(TenantCacheService::class)->invalidateTenant($tenant->id);

        return back()->with('success', 'Google Review link and Guest Wi-Fi settings saved.');
    }
}
