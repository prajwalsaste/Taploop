<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\LoyaltyProgram;
use App\Models\QrCode;
use App\Models\TagVisit;
use App\Services\QrCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class QrCodeController extends Controller
{
    public function __construct(private readonly QrCodeService $qrCodeService) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $branchScope = ($user->isBranchManager() && $user->branch_id) ? $user->branch_id : null;

        $qrCodes = QrCode::with(['branch', 'loyaltyProgram'])
            ->when($branchScope, fn ($q) => $q->where('branch_id', $branchScope))
            ->latest()
            ->get();
        $branches = Branch::where('is_active', true)
            ->when($branchScope, fn ($q) => $q->whereKey($branchScope))
            ->get();
        $programs = LoyaltyProgram::where('is_active', true)->get();
        $totalVisits = TagVisit::when($branchScope, fn ($q) => $q->where('branch_id', $branchScope))->count();

        $qrImages = [];
        foreach ($qrCodes as $qr) {
            $qrImages[$qr->id] = $this->qrCodeService->svgDataUri($qr->targetUrl());
        }

        return view('merchant.qr-codes.index', compact('qrCodes', 'branches', 'programs', 'qrImages', 'totalVisits'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'label' => ['required', 'string', 'min:2', 'max:160'],
            'location_label' => ['nullable', 'string', 'max:120'],
            'loyalty_program_id' => ['nullable', 'integer'],
            'branch_id' => ['nullable', 'integer'],
            'type' => ['required', 'in:enrollment,branch_checkin,campaign'],
            'tag_type' => ['nullable', 'in:qr,nfc,hybrid'],
            'tag_uid' => ['nullable', 'string', 'max:64', 'unique:qr_codes,tag_uid'],
        ]);

        if ($user->isBranchManager() && $user->branch_id) {
            if (! empty($validated['branch_id']) && (int) $validated['branch_id'] !== $user->branch_id) {
                abort(403, 'Branch Managers can only create tags for their assigned branch.');
            }
            $branch = Branch::whereKey($user->branch_id)->first();
        } else {
            $branch = ! empty($validated['branch_id']) ? Branch::findOrFail($validated['branch_id']) : null;
        }

        $program = ! empty($validated['loyalty_program_id'])
            ? LoyaltyProgram::findOrFail($validated['loyalty_program_id'])
            : LoyaltyProgram::first();

        $qr = QrCode::create([
            'tenant_id' => $user->tenant_id,
            'branch_id' => $branch?->id,
            'loyalty_program_id' => $program?->id,
            'label' => $validated['label'],
            'location_label' => $validated['location_label'] ?? null,
            'type' => $validated['type'],
            'tag_type' => $validated['tag_type'] ?? 'qr',
            'tag_uid' => ! empty($validated['tag_uid']) ? $validated['tag_uid'] : null,
            'inventory_status' => 'assigned',
            'is_active' => true,
        ]);

        AuditLog::record('tag.created', "Generated {$qr->tag_type} tag '{$qr->label}' ({$qr->token})", $user->tenant_id, $user->id, QrCode::class, $qr->id);

        return back()->with('success', "Smart {$qr->tag_type} tag '{$qr->label}' generated.");
    }

    public function poster(Request $request, QrCode $qrCode): View
    {
        $this->authorizeQrAccess($request, $qrCode);
        $qrCode->load(['tenant', 'branch', 'loyaltyProgram']);
        $qrSvgUri = $this->qrCodeService->svgDataUri($qrCode->targetUrl(), $qrCode->tenant->primary_color ?? '#0F172A');

        return view('merchant.qr-codes.poster', compact('qrCode', 'qrSvgUri'));
    }

    public function download(Request $request, QrCode $qrCode): Response
    {
        $this->authorizeQrAccess($request, $qrCode);
        $svg = $this->qrCodeService->rawSvg($qrCode->targetUrl());
        $filename = 'taploop-tag-' . strtolower($qrCode->token) . '.svg';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function toggle(Request $request, QrCode $qrCode): RedirectResponse
    {
        $this->authorizeQrAccess($request, $qrCode);
        $qrCode->update(['is_active' => ! $qrCode->is_active]);

        return back()->with('success', "Tag '{$qrCode->label}' is now " . ($qrCode->is_active ? 'active' : 'disabled') . '.');
    }

    private function authorizeQrAccess(Request $request, QrCode $qrCode): void
    {
        $user = $request->user();
        abort_unless($qrCode->tenant_id === $user->tenant_id, 403);
        if ($user->isBranchManager() && $user->branch_id && $qrCode->branch_id !== $user->branch_id) {
            abort(403, 'Branch Managers can only manage tags in their assigned branch.');
        }
    }
}
