<?php

namespace App\Http\Middleware;

use App\Services\PlanFeatureService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlanFeature
{
    public function __construct(private readonly PlanFeatureService $planFeatures) {}

    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $user = $request->user();
        $tenant = $user?->tenant;

        if (! $tenant || $this->planFeatures->hasFeature($tenant, $feature)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => false,
                'message' => 'This feature requires upgrading your TapLoop subscription plan.',
                'required_feature' => $feature,
            ], 403);
        }

        if ($user->role->canManageTenant()) {
            return redirect()
                ->route('merchant.subscription.index')
                ->with('error', 'Your current plan does not include this module. Upgrade to Growth or Pro to unlock it.');
        }

        return redirect($user->dashboardUrl())->with('error', 'This workspace plan does not include Staff Scanner access.');
    }
}
