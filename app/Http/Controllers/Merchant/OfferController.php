<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BusinessOffer;
use App\Services\TenantCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OfferController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'description' => ['nullable', 'string', 'max:300'],
            'badge_text' => ['nullable', 'string', 'max:40'],
            'valid_until' => ['nullable', 'date'],
        ]);

        BusinessOffer::create([
            'tenant_id' => $request->user()->tenant_id,
            ...$validated,
            'is_active' => true,
        ]);
        app(TenantCacheService::class)->invalidateTenant($request->user()->tenant_id);

        return back()->with('success', 'Offer added to your customer page.');
    }

    public function toggle(Request $request, BusinessOffer $offer): RedirectResponse
    {
        abort_unless($offer->tenant_id === $request->user()->tenant_id, 403);
        $offer->update(['is_active' => ! $offer->is_active]);
        app(TenantCacheService::class)->invalidateTenant($request->user()->tenant_id);

        return back()->with('success', 'Offer status updated.');
    }

    public function destroy(Request $request, BusinessOffer $offer): RedirectResponse
    {
        abort_unless($offer->tenant_id === $request->user()->tenant_id, 403);
        $offer->delete();
        app(TenantCacheService::class)->invalidateTenant($request->user()->tenant_id);

        return back()->with('success', 'Offer deleted.');
    }
}
