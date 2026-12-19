<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\RazorpayWebhookEvent;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Services\PlanFeatureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RazorpayWebhookController extends Controller
{
    public function handle(Request $request, PlanFeatureService $planService): JsonResponse
    {
        $enabled = (bool) config('taploop.integrations.razorpay.enabled');
        $secret = (string) config('taploop.integrations.razorpay.webhook_secret', '');

        if (! $enabled || $secret === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Razorpay webhook receiver is disabled until credentials are configured.',
            ], 503);
        }

        $signature = (string) $request->header('X-Razorpay-Signature', '');
        $rawBody = $request->getContent();
        $expected = hash_hmac('sha256', $rawBody, $secret);

        if ($signature === '' || ! hash_equals($expected, $signature)) {
            return response()->json(['ok' => false, 'message' => 'Invalid webhook signature.'], 401);
        }

        $payload = $request->json()->all();
        $eventId = (string) ($request->header('X-Razorpay-Event-Id') ?: ($payload['payload']['payment']['entity']['id'] ?? '') ?: sha1($rawBody));
        $eventType = (string) ($payload['event'] ?? 'unknown');

        // Idempotent deduplication
        if (RazorpayWebhookEvent::where('event_id', $eventId)->exists()) {
            return response()->json(['ok' => true, 'status' => 'duplicate_ignored']);
        }

        $notes = $payload['payload']['subscription']['entity']['notes']
            ?? $payload['payload']['payment']['entity']['notes']
            ?? [];
        $tenantId = isset($notes['tenant_id']) ? (int) $notes['tenant_id'] : null;
        $planSlug = (string) ($notes['plan_slug'] ?? '');
        $cycle = in_array($notes['billing_cycle'] ?? '', ['monthly', 'yearly'], true) ? $notes['billing_cycle'] : 'monthly';

        $tenant = $tenantId ? Tenant::find($tenantId) : null;
        $plan = $planSlug !== '' ? SubscriptionPlan::where('slug', $planSlug)->first() : null;

        if ($eventType === 'subscription.activated' && $tenant && $plan) {
            $planService->provisionPlan(
                $tenant,
                $plan,
                $cycle,
                'active',
                "Activated via verified Razorpay webhook ({$eventId})",
                'razorpay',
                $eventId
            );
            AuditLog::record('billing.razorpay_activated', "Razorpay webhook activated {$plan->name} for {$tenant->name}", $tenant->id);
        }

        RazorpayWebhookEvent::create([
            'event_id' => $eventId,
            'event_type' => $eventType,
            'tenant_id' => $tenant?->id,
            'payload' => $payload,
            'status' => 'processed',
            'processed_at' => now(),
        ]);

        return response()->json(['ok' => true, 'status' => 'processed']);
    }
}
