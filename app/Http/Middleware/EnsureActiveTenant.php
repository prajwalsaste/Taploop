<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->role->isTenantOperator()) {
            $tenant = $user->tenant;
            if (! $tenant || ! $tenant->isActive()) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Your business workspace is currently suspended.'], 403);
                }

                auth()->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'email' => 'This business workspace is currently suspended. Contact TapLoop support.',
                ]);
            }
        }

        return $next($request);
    }
}
