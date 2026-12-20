<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\HotelRequest;
use App\Models\HotelStay;
use App\Services\TenantCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HotelOperationsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $tenant = $user->tenant;
        $industry = $tenant->industryConfig();
        $branchScope = ($user->isBranchManager() && $user->branch_id) ? $user->branch_id : null;

        $stays = HotelStay::with('branch')
            ->when($branchScope, fn ($q) => $q->where('branch_id', $branchScope))
            ->latest()
            ->paginate(10, ['*'], 'stays_page');
        $requests = HotelRequest::with(['stay', 'assignedStaff'])
            ->when($branchScope, fn ($q) => $q->whereHas('stay', fn ($sq) => $sq->where('branch_id', $branchScope)))
            ->latest()
            ->paginate(12, ['*'], 'requests_page');
        $branches = Branch::where('is_active', true)
            ->when($branchScope, fn ($q) => $q->whereKey($branchScope))
            ->get();

        return view('merchant.hotel.index', compact('tenant', 'industry', 'stays', 'requests', 'branches'));
    }

    public function updateConfig(Request $request): RedirectResponse
    {
        $tenant = $request->user()->tenant;

        $validated = $request->validate([
            'breakfast_timings' => ['required', 'string', 'max:200'],
            'checkin_time' => ['nullable', 'string', 'max:200'],
            'checkout_time' => ['required', 'string', 'max:200'],
            'reception_phone' => ['nullable', 'string', 'max:40'],
            'emergency_contact' => ['nullable', 'string', 'max:120'],
            'facilities_text' => ['nullable', 'string', 'max:1000'],
            'local_recommendations_text' => ['nullable', 'string', 'max:1200'],
        ]);

        $config = $tenant->industryConfig();
        $config['breakfast_timings'] = $validated['breakfast_timings'];
        $config['checkin_time'] = $validated['checkin_time'] ?: ($config['checkin_time'] ?? '2:00 PM');
        $config['checkout_time'] = $validated['checkout_time'];
        $config['reception_phone'] = $validated['reception_phone'] ?? ($config['reception_phone'] ?? '');
        $config['emergency_contact'] = $validated['emergency_contact'] ?: ($config['emergency_contact'] ?? 'Dial 9 / Front Desk 24×7');
        if ($request->has('facilities_text')) {
            $config['facilities'] = array_values(array_filter(array_map('trim', preg_split('/[\r\n]+/', (string) $validated['facilities_text']) ?: [])));
        }
        if ($request->has('local_recommendations_text')) {
            $lines = array_filter(array_map('trim', preg_split('/[\r\n]+/', (string) $validated['local_recommendations_text']) ?: []));
            $recs = [];
            foreach ($lines as $line) {
                if (str_contains($line, ':')) {
                    [$title, $note] = array_map('trim', explode(':', $line, 2));
                    $recs[] = ['name' => $title, 'note' => $note];
                } else {
                    $recs[] = ['name' => $line, 'note' => ''];
                }
            }
            $config['local_recommendations'] = $recs;
        }
        $config['housekeeping_enabled'] = $request->boolean('housekeeping_enabled');
        $config['room_service_enabled'] = $request->boolean('room_service_enabled');
        $config['maintenance_enabled'] = $request->boolean('maintenance_enabled');

        $tenant->update(['industry_config' => $config]);
        app(TenantCacheService::class)->invalidateTenant($tenant->id);

        return back()->with('success', 'Hotel timings & guest service settings updated.');
    }

    public function storeStay(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:30'],
            'guest_name' => ['required', 'string', 'min:2', 'max:160'],
            'guest_phone' => ['nullable', 'string', 'max:40'],
            'branch_id' => ['nullable', 'integer'],
            'nights' => ['required', 'integer', 'min:1', 'max:60'],
        ]);

        if ($user->isBranchManager() && $user->branch_id) {
            if (! empty($validated['branch_id']) && (int) $validated['branch_id'] !== $user->branch_id) {
                abort(403, 'Branch Managers can only check in rooms for their assigned branch.');
            }
            $branchId = $user->branch_id;
        } else {
            $branchId = ! empty($validated['branch_id']) ? Branch::findOrFail($validated['branch_id'])->id : $user->branch_id;
        }

        $stay = HotelStay::create([
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branchId,
            'room_number' => trim($validated['room_number']),
            'guest_name' => $validated['guest_name'],
            'guest_phone' => $validated['guest_phone'] ?? null,
            'check_in_at' => now()->subMinute(),
            'check_out_at' => now()->addDays((int) $validated['nights']),
            'status' => 'active',
        ]);

        AuditLog::record('hotel.stay_checked_in', "Checked in Room {$stay->room_number} ({$stay->guest_name})", $user->tenant_id, $user->id);

        return back()->with('success', "Room {$stay->room_number} checked in. Guest Stay Access Code: {$stay->stay_access_code}");
    }

    public function checkoutStay(Request $request, HotelStay $stay): RedirectResponse
    {
        $user = $request->user();
        abort_unless($stay->tenant_id === $user->tenant_id, 403);
        if ($user->isBranchManager() && $user->branch_id && $stay->branch_id !== $user->branch_id) {
            abort(403, 'Branch Managers can only manage stays in their assigned branch.');
        }
        $stay->update(['status' => 'checked_out', 'check_out_at' => now()]);

        return back()->with('success', "Room {$stay->room_number} checked out. Stay access code deactivated.");
    }

    public function updateRequest(Request $request, HotelRequest $hotelRequest): RedirectResponse
    {
        $user = $request->user();
        abort_unless($hotelRequest->tenant_id === $user->tenant_id, 403);
        if ($user->isBranchManager() && $user->branch_id && $hotelRequest->stay?->branch_id !== $user->branch_id) {
            abort(403, 'Branch Managers can only manage requests in their assigned branch.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:pending,accepted,in_progress,completed,cancelled'],
        ]);

        $hotelRequest->update([
            'status' => $validated['status'],
            'assigned_staff_id' => $request->user()->id,
            'resolved_at' => $validated['status'] === 'completed' ? now() : null,
        ]);

        return back()->with('success', "Room {$hotelRequest->room_number} request marked {$validated['status']}.");
    }
}
