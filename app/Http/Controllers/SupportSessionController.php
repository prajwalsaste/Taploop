<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SupportSessionController extends Controller
{
    public const SESSION_IMPERSONATOR_ID = 'taploop_support_impersonator_id';
    public const SESSION_IMPERSONATOR_NAME = 'taploop_support_impersonator_name';
    public const SESSION_TENANT_ID = 'taploop_support_tenant_id';
    public const SESSION_REASON = 'taploop_support_reason';
    public const SESSION_STARTED_AT = 'taploop_support_started_at';

    public function exit(Request $request): RedirectResponse
    {
        $impersonatorId = (int) $request->session()->get(self::SESSION_IMPERSONATOR_ID);
        $tenantId = (int) $request->session()->get(self::SESSION_TENANT_ID);

        abort_if($impersonatorId <= 0, 403, 'No active audited support session.');

        $superAdmin = User::whereKey($impersonatorId)
            ->where('role', UserRole::SuperAdmin->value)
            ->where('is_active', true)
            ->firstOrFail();

        AuditLog::record(
            action: 'support.session_ended',
            description: "Super Admin {$superAdmin->email} exited audited support session",
            tenantId: $tenantId > 0 ? $tenantId : null,
            userId: $superAdmin->id,
            entityType: Tenant::class,
            entityId: $tenantId > 0 ? $tenantId : null,
            metadata: [
                'ended_by_user_id' => $request->user()?->id,
            ],
        );

        $request->session()->forget([
            self::SESSION_IMPERSONATOR_ID,
            self::SESSION_IMPERSONATOR_NAME,
            self::SESSION_TENANT_ID,
            self::SESSION_REASON,
            self::SESSION_STARTED_AT,
        ]);

        Auth::login($superAdmin);
        $request->session()->regenerate();

        if ($tenantId > 0 && Tenant::whereKey($tenantId)->exists()) {
            return redirect()
                ->route('admin.businesses.show', ['tenant' => $tenantId])
                ->with('success', 'Returned to Super Admin Console. Support session closed and audited.');
        }

        return redirect()
            ->route('admin.businesses.index')
            ->with('success', 'Returned to Super Admin Console.');
    }
}
