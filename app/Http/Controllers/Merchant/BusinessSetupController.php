<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
            'category' => ['required', Rule::in(array_keys(Tenant::categories()))],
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
            'retention_days' => ['nullable', 'integer', 'min:30', 'max:1825'],
            'logo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'cover_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'hotel_gallery_files' => ['nullable', 'array', 'max:10'],
            'hotel_gallery_files.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        if (! empty($validated['gstin'])) {
            $validated['gstin'] = strtoupper($validated['gstin']);
        }

        $logoUrl = $this->replaceTenantMedia(
            $request->file('logo_file'),
            $tenant->logo_url,
            "tenants/{$tenant->id}/branding",
            'logo',
            $request->boolean('remove_logo_file'),
            $tenant->id,
        );

        $coverUrl = $this->replaceTenantMedia(
            $request->file('cover_file'),
            $tenant->cover_image_url,
            "tenants/{$tenant->id}/branding",
            'cover',
            $request->boolean('remove_cover_file'),
            $tenant->id,
        );

        $gallery = collect($tenant->hotel_gallery ?? []);
        if ($request->has('retain_gallery') || $request->hasFile('hotel_gallery_files')) {
            $retained = collect((array) $request->input('retain_gallery', []))->filter()->values();
            $removed = $gallery->diff($retained);
            $newPhotos = collect($request->file('hotel_gallery_files', []))
                ->map(fn ($file) => $this->storeTenantMedia($file, "tenants/{$tenant->id}/gallery", 'gallery'));
            $gallery = $retained->merge($newPhotos)->take(12)->values();

            foreach ($removed as $oldUrl) {
                app(\App\Services\MediaImageService::class)->deleteIfOwnedLocal((string) $oldUrl, $tenant->id);
            }
        }

        unset($validated['logo_file'], $validated['cover_file'], $validated['hotel_gallery_files']);
        $validated['logo_url'] = $logoUrl;
        $validated['cover_image_url'] = $coverUrl;
        $validated['hotel_gallery'] = $gallery->all();
        $validated['onboarding_completed_at'] = $tenant->onboarding_completed_at ?? now();

        $tenant->update($validated);
        app(\App\Services\TenantCacheService::class)->invalidateTenant($tenant->id);

        AuditLog::record(
            action: 'tenant.setup_updated',
            description: "Updated brand profile & setup for {$tenant->name}",
            tenantId: $tenant->id,
        );

        return redirect()->route('merchant.programs.index')->with('success', 'Business brand & settings saved!');
    }
}
