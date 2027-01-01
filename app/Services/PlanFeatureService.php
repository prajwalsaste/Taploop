<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use Carbon\CarbonInterface;

class PlanFeatureService
{
    public const GRACE_DAYS = 3;

    /** @var array<int, ?TenantSubscription> */
    private array $activeSubCache = [];

    /** @var array<string, ?SubscriptionPlan> */
    private array $planSlugCache = [];

    private function getActiveSubscription(Tenant $tenant): ?TenantSubscription
    {
        if (! array_key_exists($tenant->id, $this->activeSubCache)) {
            $this->activeSubCache[$tenant->id] = $tenant->activeSubscription()->with('plan')->first();
        }

        return $this->activeSubCache[$tenant->id];
    }

    private function getPlanBySlug(string $slug): ?SubscriptionPlan
    {
        if (! array_key_exists($slug, $this->planSlugCache)) {
            $this->planSlugCache[$slug] = SubscriptionPlan::where('slug', $slug)->first();
        }

        return $this->planSlugCache[$slug];
    }

    public function resolvePlan(Tenant $tenant): ?SubscriptionPlan
    {
        $activeSub = $this->getActiveSubscription($tenant);
        if ($activeSub && $this->isSubscriptionUsable($activeSub) && $activeSub->plan) {
            return $activeSub->plan;
        }

        return $this->getPlanBySlug($tenant->plan ?: 'starter');
    }

    public function isSubscriptionUsable(TenantSubscription $sub): bool
    {
        if (! in_array($sub->status, ['active', 'trial'], true)) {
            return false;
        }

        if ($sub->status === 'trial' && $sub->trial_ends_at && $sub->trial_ends_at->isPast()) {
            return false;
        }

        if ($sub->ends_at && $sub->ends_at->copy()->addDays(self::GRACE_DAYS)->isPast()) {
            return false;
        }

        return true;
    }

    public function inGracePeriod(TenantSubscription $sub): bool
    {
        return $sub->status === 'active'
            && $sub->ends_at !== null
            && $sub->ends_at->isPast()
            && $sub->ends_at->copy()->addDays(self::GRACE_DAYS)->isFuture();
    }

    public function hasFeature(Tenant $tenant, string $feature): bool
    {
        $activeSub = $this->getActiveSubscription($tenant);
        if ($activeSub && ! $this->isSubscriptionUsable($activeSub)) {
            return false;
        }

        $plan = $activeSub?->plan ?? $this->getPlanBySlug($tenant->plan ?: 'starter');
        if (! $plan) {
            return true;
        }

        if (in_array($feature, ['customer_games', 'winter_theme'], true) && ! array_key_exists($feature, $plan->features ?? [])) {
            return true;
        }

        return $plan->hasFeature($feature);
    }

    public function canAddBranch(Tenant $tenant): bool
    {
        $plan = $this->resolvePlan($tenant);
        if (! $plan) {
            return true;
        }

        $currentCount = Branch::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->count();

        return $currentCount < $plan->max_branches;
    }

    public function canAddStaff(Tenant $tenant): bool
    {
        $plan = $this->resolvePlan($tenant);
        if (! $plan) {
            return true;
        }

        $currentStaff = User::where('tenant_id', $tenant->id)
            ->whereIn('role', [UserRole::BranchManager->value, UserRole::Staff->value])
            ->count();

        return $currentStaff < $plan->max_staff;
    }

    public static function ensureDefaultPlans(): void
    {
        if (SubscriptionPlan::count() > 0) {
            return;
        }

        $defaults = [
            [
                'slug' => 'starter',
                'name' => 'Starter',
                'tagline' => 'Digital storefront, QR/NFC tags, digital menu & guest feedback.',
                'monthly_price_inr' => 999,
                'yearly_price_inr' => 9990,
                'trial_days' => 14,
                'max_branches' => 1,
                'max_staff' => 2,
                'sort_order' => 1,
                'is_active' => true,
                'features' => [
                    'digital_page' => true,
                    'qr_tags' => true,
                    'digital_menu' => true,
                    'customer_games' => true,
                    'winter_theme' => true,
                    'reviews_feedback' => true,
                    'digital_loyalty' => false,
                    'customer_crm' => false,
                    'staff_access' => false,
                    'advanced_analytics' => false,
                    'future_automation' => false,
                ],
            ],
            [
                'slug' => 'growth',
                'name' => 'Growth',
                'tagline' => 'Full digital loyalty cards, customer CRM & staff counter scanner.',
                'monthly_price_inr' => 2499,
                'yearly_price_inr' => 24990,
                'trial_days' => 14,
                'max_branches' => 5,
                'max_staff' => 15,
                'sort_order' => 2,
                'is_active' => true,
                'features' => [
                    'digital_page' => true,
                    'qr_tags' => true,
                    'digital_menu' => true,
                    'customer_games' => true,
                    'winter_theme' => true,
                    'reviews_feedback' => true,
                    'digital_loyalty' => true,
                    'customer_crm' => true,
                    'staff_access' => true,
                    'advanced_analytics' => false,
                    'future_automation' => false,
                ],
            ],
            [
                'slug' => 'pro',
                'name' => 'Pro',
                'tagline' => 'Multi-branch scale, cohort retention analytics & future automations.',
                'monthly_price_inr' => 4999,
                'yearly_price_inr' => 49990,
                'trial_days' => 14,
                'max_branches' => 25,
                'max_staff' => 100,
                'sort_order' => 3,
                'is_active' => true,
                'features' => [
                    'digital_page' => true,
                    'qr_tags' => true,
                    'digital_menu' => true,
                    'customer_games' => true,
                    'winter_theme' => true,
                    'reviews_feedback' => true,
                    'digital_loyalty' => true,
                    'customer_crm' => true,
                    'staff_access' => true,
                    'advanced_analytics' => true,
                    'future_automation' => true,
                ],
            ],
        ];

        foreach ($defaults as $plan) {
            SubscriptionPlan::updateOrCreate(['slug' => $plan['slug']], $plan);
        }
    }

    public function provisionPlan(
        Tenant $tenant,
        SubscriptionPlan $plan,
        string $billingCycle = 'monthly',
        string $status = 'active',
        ?string $notes = null,
        ?string $gateway = 'manual_local',
        ?string $gatewayReference = null,
        ?int $trialDays = null,
        ?CarbonInterface $startsAt = null,
        ?CarbonInterface $endsAt = null,
        bool $isComplimentary = false,
        ?int $customAmountInr = null
    ): TenantSubscription {
        TenantSubscription::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->whereIn('status', ['active', 'trial'])
            ->update(['status' => 'replaced', 'ends_at' => now()]);

        $amount = $billingCycle === 'yearly' ? $plan->yearly_price_inr : $plan->monthly_price_inr;
        $start = $startsAt ? $startsAt->copy() : now();
        $effectiveTrialDays = max(1, $trialDays ?? ($plan->trial_days ?: 14));
        $defaultEnd = $status === 'trial'
            ? $start->copy()->addDays($effectiveTrialDays)
            : ($billingCycle === 'yearly' ? $start->copy()->addYear() : $start->copy()->addMonth());
        $resolvedEnd = $endsAt ? $endsAt->copy() : $defaultEnd;
        $trialEndsAt = $status === 'trial' ? $resolvedEnd->copy() : null;

        $billedInr = ($status === 'trial' || $isComplimentary)
            ? 0
            : ($customAmountInr !== null ? max(0, $customAmountInr) : $amount);

        $tax = app(BillingTaxService::class)->calculateForSubscription($tenant, (float) $billedInr);

        $sub = TenantSubscription::create([
            'tenant_id' => $tenant->id,
            'subscription_plan_id' => $plan->id,
            'billing_cycle' => $billingCycle,
            'status' => $status,
            'amount_inr' => $billedInr,
            'starts_at' => $start,
            'ends_at' => $resolvedEnd,
            'trial_ends_at' => $trialEndsAt,
            'auto_renew' => false,
            'is_complimentary' => $isComplimentary,
            'payment_gateway' => $isComplimentary ? 'complimentary' : $gateway,
            'gateway_reference' => $gatewayReference,
            'sac_code' => $tax['sac_code'],
            'taxable_amount_inr' => $tax['taxable_amount_inr'],
            'cgst_inr' => $tax['cgst_inr'],
            'sgst_inr' => $tax['sgst_inr'],
            'igst_inr' => $tax['igst_inr'],
            'total_gst_inr' => $tax['total_gst_inr'],
            'notes' => $notes ?? ($isComplimentary ? 'Complimentary plan provisioned by Super Admin' : 'Activated in TapLoop local billing mode'),
        ]);

        $sub->update([
            'invoice_number' => app(BillingTaxService::class)->generateInvoiceNumber($sub),
        ]);

        $tenant->update([
            'plan' => $plan->slug,
            'trial_ends_at' => $sub->trial_ends_at,
        ]);

        unset($this->activeSubCache[$tenant->id]);

        return $sub;
    }
}
