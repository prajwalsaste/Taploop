<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BusinessOffer;
use App\Models\LoyaltyProgram;
use App\Models\MenuCategory;
use App\Services\TenantCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ExperienceBuilderController extends Controller
{
    public function edit(Request $request): View
    {
        $tenant = $request->user()->tenant;
        $config = $tenant->experienceConfig(preferDraft: true);
        $hasDraft = is_array($tenant->draft_experience_config);
        $hasPrevious = is_array($tenant->previous_published_config);

        $program = LoyaltyProgram::where('is_active', true)->first();
        $categories = MenuCategory::with(['items' => fn ($q) => $q->where('is_available', true)])
            ->where('is_active', true)
            ->get();
        $offers = BusinessOffer::where('is_active', true)->get();

        return view('merchant.experience.edit', compact(
            'tenant',
            'config',
            'hasDraft',
            'hasPrevious',
            'program',
            'categories',
            'offers'
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $tenant = $request->user()->tenant;

        $validated = $request->validate([
            'action' => ['nullable', 'in:save_draft,publish'],
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'welcome_message' => ['nullable', 'string', 'max:255'],
            'button_style' => ['nullable', 'in:solid,outline,pill'],
            'theme_preset' => ['nullable', 'in:artisan_coffee,modern_bistro,boutique_hotel,contemporary_luxe'],
            'typography' => ['nullable', 'in:playfair,cormorant,dm_sans'],
            'description' => ['nullable', 'string', 'max:2000'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'google_review_url' => ['nullable', 'url', 'max:500'],
            'wifi_ssid' => ['nullable', 'string', 'max:100'],
            'wifi_password' => ['nullable', 'string', 'max:100'],
            'wifi_security' => ['nullable', 'in:WPA2,WPA3,Open'],
            'wifi_note' => ['nullable', 'string', 'max:255'],
            'instagram' => ['nullable', 'url', 'max:300'],
            'facebook' => ['nullable', 'url', 'max:300'],
            'youtube' => ['nullable', 'url', 'max:300'],
            'whatsapp' => ['nullable', 'string', 'max:300'],
            'website' => ['nullable', 'url', 'max:300'],
            'custom_link_label_1' => ['nullable', 'string', 'max:60'],
            'custom_link_url_1' => ['nullable', 'url', 'max:300'],
            'custom_link_label_2' => ['nullable', 'string', 'max:60'],
            'custom_link_url_2' => ['nullable', 'url', 'max:300'],
            'logo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'cover_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'cover_image_url' => ['nullable', 'url', 'max:500'],
            'section_order' => ['nullable', 'string', 'max:255'],
        ]);

        $logoUrl = $tenant->logo_url;
        if ($request->hasFile('logo_file')) {
            $path = $request->file('logo_file')->store("tenants/{$tenant->id}/branding", 'public');
            $logoUrl = Storage::url($path);
        }

        $coverUrl = $validated['cover_image_url'] ?? $tenant->cover_image_url;
        if ($request->hasFile('cover_file')) {
            $path = $request->file('cover_file')->store("tenants/{$tenant->id}/branding", 'public');
            $coverUrl = Storage::url($path);
        }

        $allowedSections = ['hotel_services', 'loyalty', 'offers', 'menu', 'wifi', 'reviews', 'feedback', 'socials'];
        $rawOrder = array_filter(array_map('trim', explode(',', (string) ($validated['section_order'] ?? ''))));
        $sectionOrder = array_values(array_intersect($rawOrder, $allowedSections));
        foreach ($allowedSections as $key) {
            if (! in_array($key, $sectionOrder, true)) {
                $sectionOrder[] = $key;
            }
        }

        $customLinks = [];
        foreach ([1, 2] as $i) {
            $lbl = trim((string) ($validated["custom_link_label_{$i}"] ?? ''));
            $url = trim((string) ($validated["custom_link_url_{$i}"] ?? ''));
            if ($lbl !== '' && $url !== '') {
                $customLinks[] = ['label' => $lbl, 'url' => $url];
            }
        }

        $snapshot = [
            'theme_preset' => $validated['theme_preset'] ?? 'artisan_coffee',
            'typography' => $validated['typography'] ?? 'playfair',
            'welcome_message' => $validated['welcome_message'] ?? $validated['tagline'] ?? null,
            'button_style' => $validated['button_style'] ?? 'solid',
            'custom_links' => $customLinks,
            'show_cover' => $request->boolean('show_cover'),
            'show_loyalty' => $request->boolean('show_loyalty'),
            'show_offers' => $request->boolean('show_offers'),
            'show_menu' => $request->boolean('show_menu'),
            'show_hotel_services' => $request->boolean('show_hotel_services'),
            'show_wifi' => $request->boolean('show_wifi'),
            'show_google_review' => $request->boolean('show_google_review'),
            'show_feedback' => $request->boolean('show_feedback'),
            'show_socials' => $request->boolean('show_socials'),
            'section_order' => $sectionOrder,
        ];

        $action = $validated['action'] ?? 'publish';

        $updatePayload = [
            'name' => $validated['name'],
            'tagline' => $validated['tagline'] ?? null,
            'description' => $validated['description'] ?? null,
            'primary_color' => $validated['primary_color'],
            'accent_color' => $validated['accent_color'],
            'logo_url' => $logoUrl,
            'cover_image_url' => $coverUrl,
            'google_review_url' => $validated['google_review_url'] ?? null,
            'wifi_ssid' => $validated['wifi_ssid'] ?? null,
            'wifi_password' => $validated['wifi_password'] ?? null,
            'wifi_security' => $validated['wifi_security'] ?? 'WPA2',
            'wifi_note' => $validated['wifi_note'] ?? null,
            'social_links' => array_filter([
                'instagram' => $validated['instagram'] ?? null,
                'facebook' => $validated['facebook'] ?? null,
                'youtube' => $validated['youtube'] ?? null,
                'whatsapp' => $validated['whatsapp'] ?? null,
                'website' => $validated['website'] ?? null,
            ]),
            'draft_experience_config' => $snapshot,
            'onboarding_completed_at' => $tenant->onboarding_completed_at ?? now(),
        ];

        if ($action === 'publish') {
            if (is_array($tenant->experience_config)) {
                $updatePayload['previous_published_config'] = $tenant->experience_config;
            }
            $updatePayload['experience_config'] = $snapshot;
            $updatePayload['draft_experience_config'] = null;
            $updatePayload['is_published'] = true;
            $updatePayload['published_at'] = now();
        }

        $tenant->update($updatePayload);
        app(TenantCacheService::class)->invalidateTenant($tenant->id);

        AuditLog::record(
            $action === 'publish' ? 'experience.published' : 'experience.draft_saved',
            ($action === 'publish' ? 'Published' : 'Saved draft') . " customer experience for {$tenant->name}",
            $tenant->id
        );

        return back()->with('success', $action === 'publish'
            ? 'Customer experience published live!'
            : 'Draft saved! Click "Preview Draft" to inspect before publishing.');
    }

    public function restorePrevious(Request $request): RedirectResponse
    {
        $tenant = $request->user()->tenant;

        if (! is_array($tenant->previous_published_config)) {
            return back()->with('error', 'No previous published configuration is available to restore.');
        }

        $current = $tenant->experience_config;
        $tenant->update([
            'experience_config' => $tenant->previous_published_config,
            'previous_published_config' => $current,
            'draft_experience_config' => null,
            'is_published' => true,
            'published_at' => now(),
        ]);
        app(TenantCacheService::class)->invalidateTenant($tenant->id);

        AuditLog::record('experience.restored', "Restored previous published configuration for {$tenant->name}", $tenant->id);

        return back()->with('success', 'Previous published configuration restored live.');
    }

    public function togglePublish(Request $request): RedirectResponse
    {
        $tenant = $request->user()->tenant;
        $next = ! $tenant->is_published;
        $tenant->update([
            'is_published' => $next,
            'published_at' => $next ? ($tenant->published_at ?? now()) : $tenant->published_at,
        ]);
        app(TenantCacheService::class)->invalidateTenant($tenant->id);

        return back()->with('success', $next ? 'Public customer page is now PUBLISHED.' : 'Public customer page is now UNPUBLISHED.');
    }
}
