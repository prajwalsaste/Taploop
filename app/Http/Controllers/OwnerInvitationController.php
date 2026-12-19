<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\OwnerInvitation;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class OwnerInvitationController extends Controller
{
    public function show(string $token): View
    {
        $invitation = OwnerInvitation::with(['tenant', 'user'])
            ->where('token_hash', hash('sha256', $token))
            ->first();

        $state = $this->resolveInvitationState($invitation);

        return view('auth.owner-invite', [
            'invitation' => $invitation,
            'token' => $token,
            'state' => $state,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()],
        ]);

        $tokenHash = hash('sha256', $token);

        $user = DB::transaction(function () use ($tokenHash, $validated): ?User {
            $invitation = OwnerInvitation::where('token_hash', $tokenHash)
                ->lockForUpdate()
                ->first();

            if (! $invitation || ! $invitation->isPending()) {
                return null;
            }

            $user = User::whereKey($invitation->user_id)->lockForUpdate()->first();
            $tenant = Tenant::whereKey($invitation->tenant_id)->first();

            if (! $user || ! $tenant || $tenant->isArchived() || $user->tenant_id !== $tenant->id || $user->role !== UserRole::BusinessOwner) {
                return null;
            }

            $user->update([
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?: $user->phone,
                'password' => Hash::make($validated['password']),
                'is_active' => true,
                'email_verified_at' => $user->email_verified_at ?? now(),
                'last_login_at' => now(),
            ]);

            $invitation->update([
                'accepted_at' => now(),
            ]);

            AuditLog::record(
                action: 'owner_invitation.accepted',
                description: "Business owner {$user->email} activated account for '{$tenant->name}' via secure invitation",
                tenantId: $tenant->id,
                userId: $user->id,
                entityType: OwnerInvitation::class,
                entityId: $invitation->id,
            );

            return $user;
        });

        if (! $user) {
            return redirect()
                ->route('owner_invite.show', ['token' => $token])
                ->withErrors(['token' => 'This activation link is invalid, already used, or has expired. Ask TapLoop Super Admin for a fresh invitation.']);
        }

        if (! $user->tenant || ! $user->tenant->isActive()) {
            return redirect()->route('login')->with('success', 'Your owner password has been set. Your workspace is awaiting activation by TapLoop Support.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('merchant.setup')
            ->with('success', 'Workspace activated! Complete or review your business experience setup.');
    }

    private function resolveInvitationState(?OwnerInvitation $invitation): string
    {
        if (! $invitation || ! $invitation->tenant || ! $invitation->user) {
            return 'invalid';
        }

        if ($invitation->tenant->isArchived()) {
            return 'archived';
        }

        if ($invitation->accepted_at !== null) {
            return 'accepted';
        }

        if ($invitation->revoked_at !== null) {
            return 'revoked';
        }

        if ($invitation->expires_at === null || $invitation->expires_at->isPast()) {
            return 'expired';
        }

        return 'valid';
    }
}
