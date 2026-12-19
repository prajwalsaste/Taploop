<?php

namespace App\Http\Controllers\Merchant;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\PlanFeatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(Request $request, PlanFeatureService $planService): View
    {
        $actor = $request->user();
        $tenantId = $actor->tenant_id;
        $plan = $planService->resolvePlan($actor->tenant);

        $members = User::query()
            ->with('branch')
            ->where('tenant_id', $tenantId)
            ->whereIn('role', [UserRole::BusinessOwner->value, UserRole::BranchManager->value, UserRole::Staff->value])
            ->when($actor->isBranchManager() && $actor->branch_id, fn ($q) => $q->where('branch_id', $actor->branch_id))
            ->latest()
            ->get();

        $branches = Branch::where('is_active', true)
            ->when($actor->isBranchManager() && $actor->branch_id, fn ($q) => $q->whereKey($actor->branch_id))
            ->get();

        $canAddStaff = $planService->canAddStaff($actor->tenant);

        return view('merchant.team.index', compact('members', 'branches', 'plan', 'canAddStaff'));
    }

    public function store(Request $request, PlanFeatureService $planService): RedirectResponse
    {
        $actor = $request->user();

        if (! $planService->canAddStaff($actor->tenant)) {
            return back()->with('error', 'Staff seat limit reached for your current plan. Upgrade to add more team members.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', 'in:branch_manager,staff'],
            'branch_id' => ['nullable', 'integer'],
            'password' => ['required', Password::min(8)],
        ]);

        if ($actor->isBranchManager() && $validated['role'] !== 'staff') {
            abort(403, 'Branch Managers can only invite Staff members.');
        }

        $branchId = $actor->branch_id;
        if (! $actor->isBranchManager() && ! empty($validated['branch_id'])) {
            $branch = Branch::findOrFail($validated['branch_id']);
            $branchId = $branch->id;
        }

        $member = User::create([
            'tenant_id' => $actor->tenant_id,
            'branch_id' => $branchId,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => UserRole::from($validated['role']),
            'password' => Hash::make($validated['password']),
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        AuditLog::record('team.invited', "Added {$member->role->label()} {$member->name}", $actor->tenant_id, $actor->id, User::class, $member->id);
        app(NotificationService::class)->notifyStaffInvited($member, $actor->tenant);

        return back()->with('success', "{$member->name} added to your team as {$member->role->label()}.");
    }

    public function toggle(Request $request, User $member): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($member->tenant_id === $actor->tenant_id, 403);

        if ($actor->isBranchManager() && $member->branch_id !== $actor->branch_id) {
            abort(403, 'Branch Managers can only manage staff in their assigned branch.');
        }

        if ($member->id === $actor->id) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $member->update(['is_active' => ! $member->is_active]);

        return back()->with('success', "{$member->name} is now " . ($member->is_active ? 'active' : 'deactivated') . '.');
    }
}
