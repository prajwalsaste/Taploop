<?php

namespace App\Http\Controllers;

use App\Models\ContactRequest;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        $showcaseTenants = Tenant::query()
            ->whereNull('archived_at')
            ->where('status', 'active')
            ->where('is_approved', true)
            ->where('is_published', true)
            ->with(['loyaltyPrograms' => fn ($q) => $q->withoutGlobalScope('tenant')->where('is_active', true)->limit(1)])
            ->orderBy('id')
            ->limit(3)
            ->get();

        $plans = SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get();

        return view('landing', compact('showcaseTenants', 'plans'));
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:contact,demo'],
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'email' => ['required', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:40'],
            'business_name' => ['nullable', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'max:60'],
            'message' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        ContactRequest::create([
            ...$validated,
            'status' => 'new',
        ]);

        $msg = $validated['type'] === 'demo'
            ? 'Demo request received! A TapLoop specialist will reach out shortly.'
            : 'Thank you for contacting TapLoop. Your message has been recorded.';

        return back()->with('success', $msg);
    }
}
