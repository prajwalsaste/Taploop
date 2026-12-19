<?php

use App\Http\Controllers\HealthCheckController;
use App\Http\Middleware\EnsureActiveTenant;
use App\Http\Middleware\EnsurePlanFeature;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\ResolveTenantContext;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware([SecurityHeaders::class])
                ->get('/health', HealthCheckController::class)
                ->name('health');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->appendToGroup('web', ResolveTenantContext::class);
        $middleware->appendToGroup('web', SetLocale::class);
        $middleware->appendToGroup('web', SecurityHeaders::class);

        $middleware->validateCsrfTokens(except: [
            'webhooks/razorpay',
        ]);

        $middleware->alias([
            'role' => EnsureRole::class,
            'active.tenant' => EnsureActiveTenant::class,
            'plan.feature' => EnsurePlanFeature::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash([
            'current_password',
            'password',
            'password_confirmation',
            'stay_access_code',
            'code',
            'razorpay_signature',
        ]);
    })->create();
