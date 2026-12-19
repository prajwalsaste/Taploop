<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\ContactRequest;
use App\Models\CustomerCard;
use App\Models\PlatformSetting;
use App\Models\QrCode;
use App\Models\RewardVoucher;
use App\Models\StampTransaction;
use App\Models\SubscriptionPlan;
use App\Models\SupportTicket;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Services\PlanFeatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SuperAdminDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $statusFilter = $request->query('status', 'all');

        $tenants = Tenant::query()
            ->with(['activeSubscription.plan'])
            ->withCount(['branches', 'loyaltyPrograms', 'customerCards', 'users'])
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            }))
            ->when(in_array($statusFilter, ['active', 'trial', 'suspended'], true), fn ($q) => $q->where('status', $statusFilter))
            ->when($statusFilter === 'pending', fn ($q) => $q->where('is_approved', false))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $subscriptionRevenueInr = (int) TenantSubscription::withoutGlobalScope('tenant')
            ->whereIn('status', ['active', 'replaced'])
            ->sum('amount_inr');

        $recordedPurchaseInr = (float) StampTransaction::withoutGlobalScope('tenant')
            ->sum('purchase_amount_inr');

        $stats = [
            'total_tenants' => Tenant::count(),
            'active_tenants' => Tenant::where('status', 'active')->where('is_approved', true)->count(),
            'pending_approvals' => Tenant::where('is_approved', false)->count(),
            'total_branches' => Branch::withoutGlobalScope('tenant')->count(),
            'total_customers' => User::where('role', 'customer')->count(),
            'total_cards' => CustomerCard::withoutGlobalScope('tenant')->count(),
            'total_stamps' => (int) StampTransaction::withoutGlobalScope('tenant')->where('type', 'stamp_earned')->sum('stamps_delta'),
            'total_redeemed' => RewardVoucher::withoutGlobalScope('tenant')->where('status', 'redeemed')->count(),
            'subscription_revenue_inr' => $subscriptionRevenueInr,
            'recorded_purchase_inr' => $recordedPurchaseInr,
            'open_tickets' => SupportTicket::withoutGlobalScope('tenant')->where('status', '!=', 'resolved')->count(),
            'new_leads' => ContactRequest::where('status', 'new')->count(),
            'pending_jobs' => \Illuminate\Support\Facades\DB::table('jobs')->count(),
            'failed_jobs' => \Illuminate\Support\Facades\DB::table('failed_jobs')->count(),
        ];

        $tenantHealth = Tenant::query()
            ->withCount([
                'stampTransactions as stamps_30d' => fn ($q) => $q->withoutGlobalScope('tenant')->where('type', 'stamp_earned')->where('created_at', '>=', now()->subDays(30)),
                'customerCards',
            ])
            ->orderByDesc('stamps_30d')
            ->limit(6)
            ->get();

        $planDistribution = SubscriptionPlan::orderBy('sort_order')->get()->map(function (SubscriptionPlan $plan) {
            return [
                'name' => $plan->name,
                'count' => Tenant::where('plan', $plan->slug)->count(),
            ];
        });

        $recentLogs = AuditLog::with(['tenant', 'user'])->latest()->limit(8)->get();
        $plans = SubscriptionPlan::orderBy('sort_order')->get();

        return view('admin.dashboard', compact(
            'tenants',
            'stats',
            'tenantHealth',
            'planDistribution',
            'recentLogs',
            'plans',
            'search',
            'statusFilter'
        ));
    }

    public function updateTenantStatus(Request $request, Tenant $tenant, PlanFeatureService $planService): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:active,trial,suspended'],
            'plan' => ['sometimes', 'in:starter,growth,pro'],
            'is_approved' => ['sometimes', 'boolean'],
        ]);

        $tenant->update([
            'status' => $validated['status'],
            'is_approved' => $request->has('is_approved') ? $request->boolean('is_approved') : $tenant->is_approved,
        ]);

        if (! empty($validated['plan']) && $validated['plan'] !== $tenant->plan) {
            $plan = SubscriptionPlan::where('slug', $validated['plan'])->first();
            if ($plan) {
                $planService->provisionPlan($tenant, $plan, 'monthly', 'active', 'Updated by Super Admin');
            }
        }

        AuditLog::record(
            action: 'tenant.governance_updated',
            description: "Super Admin updated {$tenant->name}: status={$tenant->status}, approved=" . ($tenant->is_approved ? 'yes' : 'no') . ", plan={$tenant->plan}",
            tenantId: $tenant->id,
            entityType: Tenant::class,
            entityId: $tenant->id,
        );

        return back()->with('success', "{$tenant->name} governance settings updated.");
    }

    public function plans(): View
    {
        $plans = SubscriptionPlan::withCount('subscriptions')->orderBy('sort_order')->get();
        $subscriptions = TenantSubscription::withoutGlobalScope('tenant')
            ->with(['tenant', 'plan'])
            ->latest()
            ->paginate(12);

        return view('admin.plans', compact('plans', 'subscriptions'));
    }

    public function updatePlan(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'tagline' => ['nullable', 'string', 'max:200'],
            'monthly_price_inr' => ['required', 'integer', 'min:0', 'max:500000'],
            'yearly_price_inr' => ['required', 'integer', 'min:0', 'max:5000000'],
            'max_branches' => ['required', 'integer', 'min:1', 'max:1000'],
            'max_staff' => ['required', 'integer', 'min:1', 'max:5000'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:90'],
        ]);

        $features = [];
        foreach (array_keys($plan->featureLabels()) as $key) {
            $features[$key] = $request->boolean("features.{$key}");
        }

        $plan->update([
            ...$validated,
            'features' => $features,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::record('plan.updated', "Updated subscription plan {$plan->name}", null, $request->user()->id, SubscriptionPlan::class, $plan->id);

        return back()->with('success', "Plan '{$plan->name}' updated.");
    }

    public function nfcInventory(Request $request): View
    {
        $filter = $request->query('type', 'all');

        $tags = QrCode::withoutGlobalScope('tenant')
            ->with(['tenant', 'branch', 'loyaltyProgram'])
            ->when(in_array($filter, ['qr', 'nfc', 'hybrid'], true), fn ($q) => $q->where('tag_type', $filter))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $tenants = Tenant::orderBy('name')->get();
        $branches = Branch::withoutGlobalScope('tenant')->with('tenant')->orderBy('name')->get();

        return view('admin.nfc-inventory', compact('tags', 'tenants', 'branches', 'filter'));
    }

    public function storeNfcTag(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => ['required', 'exists:tenants,id'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'label' => ['required', 'string', 'max:160'],
            'location_label' => ['nullable', 'string', 'max:120'],
            'tag_type' => ['required', 'in:nfc,qr,hybrid'],
            'tag_uid' => ['nullable', 'string', 'max:64', 'unique:qr_codes,tag_uid'],
            'batch_code' => ['nullable', 'string', 'max:64'],
        ]);

        $tenant = Tenant::findOrFail($validated['tenant_id']);
        $programId = $tenant->loyaltyPrograms()->withoutGlobalScope('tenant')->value('id');

        $tag = QrCode::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $validated['branch_id'] ?? null,
            'loyalty_program_id' => $programId,
            'label' => $validated['label'],
            'location_label' => $validated['location_label'] ?? null,
            'type' => 'branch_checkin',
            'tag_type' => $validated['tag_type'],
            'tag_uid' => $validated['tag_uid'] ?: null,
            'batch_code' => $validated['batch_code'] ?: 'ADMIN-' . now()->format('Ym'),
            'inventory_status' => 'assigned',
            'is_active' => true,
        ]);

        AuditLog::record('nfc_tag.provisioned', "Provisioned {$tag->tag_type} tag {$tag->token} for {$tenant->name}", $tenant->id, $request->user()->id, QrCode::class, $tag->id);

        return back()->with('success', "Tag {$tag->token} provisioned for {$tenant->name}.");
    }

    public function branchesOverview(): View
    {
        $branches = Branch::withoutGlobalScope('tenant')
            ->with('tenant')
            ->withCount(['staff', 'customerCards', 'stampTransactions'])
            ->latest()
            ->paginate(15);

        return view('admin.branches', compact('branches'));
    }

    public function users(Request $request): View
    {
        $role = $request->query('role', 'all');
        $search = trim((string) $request->query('search', ''));

        $users = User::with(['tenant', 'branch'])
            ->when($role !== 'all', fn ($q) => $q->where('role', $role))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            }))
            ->latest()
            ->paginate(18)
            ->withQueryString();

        return view('admin.users', compact('users', 'role', 'search'));
    }

    public function toggleUser(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Cannot deactivate your own Super Admin account.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', "{$user->name} is now " . ($user->is_active ? 'active' : 'suspended') . '.');
    }

    public function support(): View
    {
        $tickets = SupportTicket::withoutGlobalScope('tenant')->with(['tenant', 'user'])->latest()->paginate(10, ['*'], 'tickets_page');
        $leads = ContactRequest::latest()->paginate(10, ['*'], 'leads_page');

        return view('admin.support', compact('tickets', 'leads'));
    }

    public function updateTicket(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:open,in_progress,resolved'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $ticket->update($validated);

        return back()->with('success', 'Support ticket updated.');
    }

    public function updateLead(Request $request, ContactRequest $lead): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:new,contacted,closed'],
        ]);

        $lead->update($validated);

        return back()->with('success', 'Lead status updated.');
    }

    public function auditLogs(Request $request): View
    {
        $action = trim((string) $request->query('action', ''));
        $logs = AuditLog::with(['tenant', 'user'])
            ->when($action !== '', fn ($q) => $q->where('action', 'like', "%{$action}%"))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.audit-logs', compact('logs', 'action'));
    }

    public function settings(): View
    {
        $settings = PlatformSetting::all()->pluck('value', 'key');
        $integrations = app(\App\Services\IntegrationRegistryService::class)->listAll();

        return view('admin.settings', compact('settings', 'integrations'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform_name' => ['required', 'string', 'max:100'],
            'support_email' => ['required', 'email', 'max:160'],
            'auto_approve_businesses' => ['nullable', 'boolean'],
        ]);

        PlatformSetting::setValue('platform_name', $validated['platform_name'], 'general');
        PlatformSetting::setValue('support_email', $validated['support_email'], 'general');
        PlatformSetting::setValue('auto_approve_businesses', $request->boolean('auto_approve_businesses') ? '1' : '0', 'governance');

        AuditLog::record('platform.settings_updated', 'Updated platform governance settings', null, $request->user()->id);

        return back()->with('success', 'Platform settings saved.');
    }
}
