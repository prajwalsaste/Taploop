<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->is_active) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Your account is currently deactivated. Please contact your administrator.',
            ]);
        }

        if (! $user->hasRole(...$roles)) {
            if ($request->expectsJson() || ! $request->isMethodSafe()) {
                abort(403, 'Forbidden for your role.');
            }

            return redirect($user->dashboardUrl())->with('error', 'You do not have permission to access that section.');
        }

        return $next($request);
    }
}
