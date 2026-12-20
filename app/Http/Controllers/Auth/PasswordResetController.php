<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\TapLoopNotification;
use App\Services\OwnerInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function showForgot(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request, OwnerInvitationService $inviteService): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:191'],
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->where('is_active', true)->first();

        if ($user) {
            $plainToken = Str::random(48);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => hash('sha256', $plainToken), 'created_at' => now()]
            );

            $resetUrl = route('password.reset', ['token' => $plainToken]) . '?email=' . urlencode($user->email);
            $mailReady = $inviteService->isEmailDeliveryConfigured();

            try {
                $user->notify(new TapLoopNotification(
                    category: 'password_reset',
                    title: 'Reset Your TapLoop Password',
                    message: 'Use this secure link within 60 minutes to reset your TapLoop password.',
                    actionUrl: $resetUrl,
                    actionLabel: 'Reset Password',
                    sendEmail: $mailReady,
                ));
            } catch (\Throwable) {
                // Non-blocking fallback when SMTP is not configured
            }

            AuditLog::record(
                action: 'auth.password_reset_requested',
                description: "Password reset link requested for {$user->email}",
                tenantId: $user->tenant_id,
                userId: $user->id,
            );
        }

        return back()->with('status', 'If an active workspace account matches that email address, a password reset link has been sent (or queued cleanly in configured mail settings). If email SMTP is not configured yet, contact your TapLoop Super Admin to issue a new owner activation link.');
    }

    public function showReset(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:191'],
            'password' => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()],
        ]);

        $email = strtolower(trim($validated['email']));
        $row = DB::table('password_reset_tokens')->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $row || ! hash_equals((string) $row->token, hash('sha256', $validated['token']))) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'This password reset link is invalid or has already been used.']);
        }

        if ($row->created_at && now()->diffInMinutes(\Carbon\Carbon::parse($row->created_at)) > 60) {
            DB::table('password_reset_tokens')->whereRaw('LOWER(email) = ?', [$email])->delete();

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'This password reset link has expired (60-minute limit). Request a new one.']);
        }

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user) {
            return back()->withErrors(['email' => 'Account not found.']);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
            'email_verified_at' => $user->email_verified_at ?? now(),
        ]);

        DB::table('password_reset_tokens')->whereRaw('LOWER(email) = ?', [$email])->delete();

        AuditLog::record(
            action: 'auth.password_reset_completed',
            description: "Password reset completed for {$user->email}",
            tenantId: $user->tenant_id,
            userId: $user->id,
        );

        return redirect()->route('login')->with('success', 'Your password has been updated. Sign in with your new credentials.');
    }
}
