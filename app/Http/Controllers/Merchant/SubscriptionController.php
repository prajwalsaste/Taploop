<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SubscriptionPlan;
use App\Models\TenantSubscription;
use App\Services\BillingTaxService;
use App\Services\IntegrationRegistryService;
use App\Services\NotificationService;
use App\Services\PlanFeatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function index(Request $request, PlanFeatureService $planService, IntegrationRegistryService $integrations): View
    {
        $tenant = $request->user()->tenant;
        $plans = SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get();
        $currentPlan = $planService->resolvePlan($tenant);
        $activeSub = $tenant->activeSubscription()->with('plan')->first();
        $history = TenantSubscription::with('plan')->latest()->limit(12)->get();
        $integrationList = $integrations->listAll();

        return view('merchant.subscription.index', compact(
            'tenant',
            'plans',
            'currentPlan',
            'activeSub',
            'history',
            'integrationList'
        ));
    }

    public function activate(Request $request, PlanFeatureService $planService): RedirectResponse
    {
        $tenant = $request->user()->tenant;

        $validated = $request->validate([
            'plan_slug' => ['required', 'exists:subscription_plans,slug'],
            'billing_cycle' => ['required', 'in:monthly,yearly'],
            'mode' => ['nullable', 'in:trial,activate'],
        ]);

        $plan = SubscriptionPlan::where('slug', $validated['plan_slug'])->firstOrFail();
        $mode = $validated['mode'] ?? 'activate';
        $status = $mode === 'trial' ? 'trial' : 'active';

        if (app()->isProduction() && $status === 'active') {
            return back()->with('error', 'Self-serve paid activation requires verified Razorpay payment in production. Start a 14-day trial or complete payment checkout.');
        }

        $planService->provisionPlan(
            $tenant,
            $plan,
            $validated['billing_cycle'],
            $status,
            $status === 'trial'
                ? '14-day local trial activated'
                : 'Manual local plan activation (payment gateway disabled until Razorpay credentials configured)'
        );

        AuditLog::record(
            'subscription.changed',
            "Changed {$tenant->name} plan to {$plan->name} ({$validated['billing_cycle']}, {$status})",
            $tenant->id,
            $request->user()->id
        );

        app(NotificationService::class)->notifySubscriptionStatus(
            $tenant,
            "Plan Updated: {$plan->name}",
            "Your subscription is now {$status} on {$plan->name} ({$validated['billing_cycle']})."
        );

        return back()->with('success', "Workspace plan updated to {$plan->name} ({$validated['billing_cycle']}).");
    }

    public function invoice(Request $request, TenantSubscription $subscription, BillingTaxService $taxService): View
    {
        $tenant = $request->user()->tenant;
        abort_unless($subscription->tenant_id === $tenant->id, 403);
        $subscription->load('plan');

        $tax = $subscription->taxable_amount_inr > 0
            ? [
                'sac_code' => $subscription->sac_code ?? BillingTaxService::SAC_SAAS,
                'taxable_amount_inr' => (float) $subscription->taxable_amount_inr,
                'cgst_inr' => (float) $subscription->cgst_inr,
                'sgst_inr' => (float) $subscription->sgst_inr,
                'igst_inr' => (float) $subscription->igst_inr,
                'total_gst_inr' => (float) $subscription->total_gst_inr,
                'total_inr' => (float) $subscription->amount_inr,
                'supply_type' => $subscription->igst_inr > 0 ? 'Inter-State (IGST 18%)' : 'Intra-State (CGST 9% + SGST 9%)',
            ]
            : $taxService->calculateForSubscription($tenant, (float) $subscription->amount_inr);

        return view('merchant.subscription.invoice', compact('tenant', 'subscription', 'tax'));
    }
}
