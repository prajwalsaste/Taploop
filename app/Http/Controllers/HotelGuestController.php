<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\HotelRequest;
use App\Models\HotelStay;
use App\Models\Tenant;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HotelGuestController extends Controller
{
    public function verifyStay(Request $request, string $slug): RedirectResponse
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        abort_unless($tenant->isActive() && $tenant->isHotel(), 404);

        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:30'],
            'stay_access_code' => ['required', 'string', 'max:24'],
        ]);

        if (app()->isProduction() && in_array(strtoupper(trim($validated['stay_access_code'])), config('taploop.demo_stay_codes', ['STAY-304K']), true)) {
            return back()->with('error', 'Stay verification failed. Please enter the code issued at check-in.');
        }

        $stay = HotelStay::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('room_number', trim($validated['room_number']))
            ->where('stay_access_code', strtoupper(trim($validated['stay_access_code'])))
            ->where('status', 'active')
            ->first();

        if (! $stay || ! $stay->isActiveStay()) {
            return back()->with('error', 'Stay verification failed. Check your Room Number and active Stay Access Code from Reception.');
        }

        $request->session()->put("hotel_stay.{$tenant->id}", $stay->stay_token);

        return back()->with('success', "Welcome, {$stay->guest_name}! Room {$stay->room_number} service requests are unlocked for your stay.");
    }

    public function clearStay(Request $request, string $slug): RedirectResponse
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        $request->session()->forget("hotel_stay.{$tenant->id}");

        return back()->with('success', 'Room stay session cleared.');
    }

    public function submitRequest(Request $request, string $slug): RedirectResponse
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        abort_unless($tenant->isActive() && $tenant->isHotel(), 404);

        $stayToken = (string) $request->session()->get("hotel_stay.{$tenant->id}", '');
        if ($stayToken === '') {
            return back()->with('error', 'Please verify your active stay with your Room Number and Stay Access Code before submitting a request.');
        }

        $stay = HotelStay::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('stay_token', $stayToken)
            ->where('status', 'active')
            ->first();

        if (! $stay || ! $stay->isActiveStay()) {
            $request->session()->forget("hotel_stay.{$tenant->id}");

            return back()->with('error', 'Your stay session is no longer active. Please re-verify with Reception.');
        }

        if ($request->filled('room_number') && trim((string) $request->input('room_number')) !== $stay->room_number) {
            abort(403, 'You cannot submit service requests for another room.');
        }

        $validated = $request->validate([
            'request_type' => ['required', 'in:housekeeping,room_service,maintenance'],
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);

        $hotelRequest = HotelRequest::create([
            'tenant_id' => $tenant->id,
            'hotel_stay_id' => $stay->id,
            'room_number' => $stay->room_number,
            'request_type' => $validated['request_type'],
            'title' => $validated['title'],
            'details' => $validated['details'] ?? null,
            'status' => 'pending',
        ]);

        AuditLog::record(
            action: 'hotel.request_submitted',
            description: "Room {$stay->room_number} submitted {$hotelRequest->request_type}: {$hotelRequest->title}",
            tenantId: $tenant->id,
            entityType: HotelRequest::class,
            entityId: $hotelRequest->id,
        );

        app(NotificationService::class)->notifyHotelRequestSubmitted($tenant, $hotelRequest);

        return back()->with('success', "Request received for Room {$stay->room_number}. Our hospitality team has been notified.");
    }
}
