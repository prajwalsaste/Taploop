<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BusinessSetupController extends Controller
{
    public function edit(Request $request): View
    {
        $tenant = $request->user()->tenant;

        return view('merchant.setup', compact('tenant'));
    }

    public function update(Request $request): RedirectResponse
    {
        $tenant = $request->user()->tenant;

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'category' => ['required', 'in:cafe,restaurant,hotel,bakery,ice_cream,salon,retail,other'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'support_email' => ['nullable', 'email', 'max:160'],
            'support_phone' => ['nullable', 'string', 'max:40'],
            'gstin' => ['nullable', 'string', 'max:20', 'regex:/^[0-9A-Za-z]{15}$/'],
            'billing_legal_name' => ['nullable', 'string', 'max:180'],
            'billing_address' => ['nullable', 'string', 'max:255'],
            'billing_state' => ['nullable', 'string', 'max:80'],
            'default_locale' => ['nullable', 'in:en,hi,mr'],
            'cover_image_url' => ['nullable', 'url', 'max:500'],
            'retention_days' => ['nullable', 'integer', 'min:30', 'max:1825'],
        ]);

        if (! empty($validated['gstin'])) {
            $validated['gstin'] = strtoupper($validated['gstin']);
        }

        $validated['onboarding_completed_at'] = $tenant->onboarding_completed_at ?? now();

        $tenant->update($validated);

        AuditLog::record(
            action: 'tenant.setup_updated',
            description: "Updated brand profile & setup for {$tenant->name}",
            tenantId: $tenant->id,
        );

        return redirect()->route('merchant.programs.index')->with('success', 'Business brand & settings saved!');
    }
}
