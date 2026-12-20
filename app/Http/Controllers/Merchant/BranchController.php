<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Services\PlanFeatureService;
use App\Services\TenantCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(Request $request, PlanFeatureService $planService): View
    {
        $user = $request->user();
        $tenant = $user->tenant;
        $plan = $planService->resolvePlan($tenant);

        $branches = Branch::withCount(['staff', 'customerCards', 'stampTransactions'])
            ->when($user->isBranchManager() && $user->branch_id, fn ($q) => $q->whereKey($user->branch_id))
            ->latest()
            ->get();

        $canAdd = ! $user->isBranchManager() && $planService->canAddBranch($tenant);

        return view('merchant.branches.index', compact('branches', 'plan', 'canAdd'));
    }

    public function store(Request $request, PlanFeatureService $planService): RedirectResponse
    {
        $user = $request->user();
        if ($user->isBranchManager()) {
            abort(403, 'Only Business Owners can create new branches.');
        }

        if (! $planService->canAddBranch($user->tenant)) {
            return back()->with('error', 'Branch limit reached for your current subscription plan. Upgrade to add more branches.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'code' => ['nullable', 'string', 'max:16'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pin_code' => ['nullable', 'string', 'max:12'],
            'phone' => ['nullable', 'string', 'max:40'],
            'opening_hours' => ['nullable', 'string', 'max:60'],
            'closing_hours' => ['nullable', 'string', 'max:60'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($validated['code'] ?? '')) ?: Str::slug(substr($validated['name'], 0, 6), ''));
        if ($code === '') {
            $code = 'BR' . random_int(10, 99);
        }

        if (Branch::where('code', $code)->exists()) {
            $code .= random_int(10, 99);
        }

        $imageUrl = $request->hasFile('image_file')
            ? $this->storeTenantMedia($request->file('image_file'), "tenants/{$user->tenant_id}/branches", 'branch')
            : null;

        $branch = Branch::create([
            'tenant_id' => $user->tenant_id,
            'name' => $validated['name'],
            'code' => $code,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'state' => $validated['state'] ?? null,
            'pin_code' => $validated['pin_code'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'opening_hours' => $validated['opening_hours'] ?? null,
            'closing_hours' => $validated['closing_hours'] ?? null,
            'image_url' => $imageUrl,
            'is_active' => true,
        ]);

        AuditLog::record('branch.created', "Created branch {$branch->name}", $user->tenant_id, $user->id, Branch::class, $branch->id);
        app(TenantCacheService::class)->invalidateTenant($user->tenant_id);

        return back()->with('success', "Branch '{$branch->name}' added.");
    }

    public function toggle(Request $request, Branch $branch): RedirectResponse
    {
        $user = $request->user();
        abort_unless($branch->tenant_id === $user->tenant_id, 403);
        if ($user->isBranchManager() && $user->branch_id !== $branch->id) {
            abort(403, 'Branch Managers can only manage their assigned branch.');
        }

        $branch->update(['is_active' => ! $branch->is_active]);
        app(TenantCacheService::class)->invalidateTenant($user->tenant_id);

        return back()->with('success', "Branch '{$branch->name}' is now " . ($branch->is_active ? 'active' : 'paused') . '.');
    }
}
