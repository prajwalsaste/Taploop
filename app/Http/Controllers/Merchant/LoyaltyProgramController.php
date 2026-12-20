<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LoyaltyProgram;
use App\Models\QrCode;
use App\Services\TenantCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoyaltyProgramController extends Controller
{
    public function index(): View
    {
        $programs = LoyaltyProgram::withCount(['customerCards', 'rewardVouchers'])
            ->latest()
            ->get();

        return view('merchant.programs.index', compact('programs'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'program_type' => ['nullable', 'in:visit_stamps,purchase_stamps,spend_points'],
            'description' => ['nullable', 'string', 'max:600'],
            'reward_title' => ['required', 'string', 'min:2', 'max:160'],
            'reward_conditions' => ['nullable', 'string', 'max:300'],
            'stamps_required' => ['required', 'integer', 'min:3', 'max:20'],
            'min_spend_inr' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'points_per_100_inr' => ['nullable', 'integer', 'min:1', 'max:500'],
            'reward_points_cost' => ['nullable', 'integer', 'min:10', 'max:100000'],
            'card_theme' => ['required', 'in:obsidian,emerald,amber,rose,ocean'],
            'artwork_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'stamp_icon' => ['required', 'in:coffee,sparkles,star,heart,flame,gift'],
            'max_stamps_per_day' => ['required', 'integer', 'min:1', 'max:20'],
            'valid_until' => ['nullable', 'date', 'after:today'],
        ]);

        $minSpendCents = isset($validated['min_spend_inr']) ? (int) round(((float) $validated['min_spend_inr']) * 100) : 0;
        $artworkUrl = $request->hasFile('artwork_file')
            ? $this->storeTenantMedia($request->file('artwork_file'), "tenants/{$user->tenant_id}/loyalty", 'artwork')
            : null;

        $program = LoyaltyProgram::create([
            'tenant_id' => $user->tenant_id,
            'name' => $validated['name'],
            'program_type' => $validated['program_type'] ?? 'visit_stamps',
            'description' => $validated['description'] ?? null,
            'reward_title' => $validated['reward_title'],
            'reward_conditions' => $validated['reward_conditions'] ?? null,
            'stamps_required' => $validated['stamps_required'],
            'min_spend_cents' => $minSpendCents,
            'points_per_100_inr' => $validated['points_per_100_inr'] ?? 10,
            'reward_points_cost' => $validated['reward_points_cost'] ?? ($validated['stamps_required'] * 25),
            'card_theme' => $validated['card_theme'],
            'artwork_url' => $artworkUrl,
            'stamp_icon' => $validated['stamp_icon'],
            'max_stamps_per_day' => $validated['max_stamps_per_day'],
            'valid_until' => $validated['valid_until'] ?? null,
            'version' => 1,
            'is_default' => LoyaltyProgram::count() === 0,
            'is_active' => true,
        ]);

        QrCode::create([
            'tenant_id' => $user->tenant_id,
            'branch_id' => $user->branch_id,
            'loyalty_program_id' => $program->id,
            'label' => $program->name . ' Counter QR',
            'type' => 'enrollment',
            'tag_type' => 'qr',
            'is_active' => true,
        ]);

        AuditLog::record('program.created', "Created loyalty program '{$program->name}' ({$program->program_type})", $user->tenant_id, $user->id, LoyaltyProgram::class, $program->id);
        app(TenantCacheService::class)->invalidateTenant($user->tenant_id);

        return back()->with('success', "Loyalty program '{$program->name}' created with an enrollment QR code!");
    }

    public function update(Request $request, LoyaltyProgram $program): RedirectResponse
    {
        abort_unless($program->tenant_id === $request->user()->tenant_id, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'program_type' => ['nullable', 'in:visit_stamps,purchase_stamps,spend_points'],
            'reward_title' => ['required', 'string', 'min:2', 'max:160'],
            'reward_conditions' => ['nullable', 'string', 'max:300'],
            'stamps_required' => ['required', 'integer', 'min:3', 'max:20'],
            'min_spend_inr' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'card_theme' => ['required', 'in:obsidian,emerald,amber,rose,ocean'],
            'artwork_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'stamp_icon' => ['required', 'in:coffee,sparkles,star,heart,flame,gift'],
            'max_stamps_per_day' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $minSpendCents = isset($validated['min_spend_inr']) ? (int) round(((float) $validated['min_spend_inr']) * 100) : $program->min_spend_cents;
        $rulesChanged = (int) $validated['stamps_required'] !== $program->stamps_required || $validated['reward_title'] !== $program->reward_title;

        $artworkUrl = $this->replaceTenantMedia(
            $request->file('artwork_file'),
            $program->artwork_url,
            "tenants/{$program->tenant_id}/loyalty",
            'artwork',
            $request->boolean('remove_artwork_file'),
            $program->tenant_id,
        );

        $program->update([
            'name' => $validated['name'],
            'program_type' => $validated['program_type'] ?? $program->program_type,
            'reward_title' => $validated['reward_title'],
            'reward_conditions' => $validated['reward_conditions'] ?? $program->reward_conditions,
            'stamps_required' => $validated['stamps_required'],
            'min_spend_cents' => $minSpendCents,
            'card_theme' => $validated['card_theme'],
            'artwork_url' => $artworkUrl,
            'stamp_icon' => $validated['stamp_icon'],
            'max_stamps_per_day' => $validated['max_stamps_per_day'],
            'version' => $rulesChanged ? ($program->version + 1) : $program->version,
        ]);

        AuditLog::record('program.updated', "Updated loyalty program '{$program->name}' (v{$program->version})", $program->tenant_id, $request->user()->id, LoyaltyProgram::class, $program->id);
        app(TenantCacheService::class)->invalidateTenant($program->tenant_id);

        return back()->with('success', "Program '{$program->name}' updated (v{$program->version}). Existing earned cards retain prior progress.");
    }

    public function toggle(Request $request, LoyaltyProgram $program): RedirectResponse
    {
        abort_unless($program->tenant_id === $request->user()->tenant_id, 403);

        $program->update(['is_active' => ! $program->is_active]);
        app(TenantCacheService::class)->invalidateTenant($program->tenant_id);

        return back()->with('success', "Program '{$program->name}' is now " . ($program->is_active ? 'active' : 'paused') . '.');
    }
}
