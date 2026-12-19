<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ConsentLog;
use App\Models\CustomerCard;
use App\Models\PrivacyRequest;
use App\Models\RewardVoucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivacyController extends Controller
{
    public function policy(): View
    {
        return view('public.privacy');
    }

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $consentLogs = ConsentLog::where('user_id', $user->id)->latest('created_at')->limit(15)->get();
        $privacyRequests = PrivacyRequest::where('user_id', $user->id)->latest()->get();

        return view('wallet.privacy', compact('user', 'consentLogs', 'privacyRequests'));
    }

    public function updateConsent(Request $request): RedirectResponse
    {
        $user = $request->user();
        $grant = $request->boolean('marketing_consent');

        $user->update([
            'marketing_consent' => $grant,
            'marketing_consent_at' => now(),
        ]);

        ConsentLog::create([
            'user_id' => $user->id,
            'channel' => 'marketing',
            'action' => $grant ? 'granted' : 'withdrawn',
            'source' => 'wallet_privacy_center',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', $grant ? 'Marketing consent granted.' : 'Marketing consent withdrawn. You will still keep your loyalty cards.');
    }

    public function exportData(Request $request): StreamedResponse
    {
        $user = $request->user();
        $cards = CustomerCard::withoutGlobalScope('tenant')
            ->with(['tenant:id,name,slug', 'program:id,name,reward_title', 'transactions' => fn ($q) => $q->withoutGlobalScope('tenant')])
            ->where('user_id', $user->id)
            ->get();

        $vouchers = RewardVoucher::withoutGlobalScope('tenant')
            ->where('user_id', $user->id)
            ->get(['voucher_code', 'reward_title', 'status', 'issued_at', 'redeemed_at']);

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'birthday' => $user->birthday?->format('Y-m-d'),
                'marketing_consent' => $user->marketing_consent,
            ],
            'loyalty_cards' => $cards->map(fn ($c) => [
                'card_code' => $c->card_code,
                'business' => $c->tenant?->name,
                'program' => $c->program?->name,
                'current_stamps' => $c->current_stamps,
                'lifetime_stamps' => $c->lifetime_stamps,
                'points_balance' => $c->points_balance,
                'transactions' => $c->transactions->map(fn ($t) => [
                    'type' => $t->type,
                    'stamps_delta' => $t->stamps_delta,
                    'points_delta' => $t->points_delta,
                    'note' => $t->note,
                    'created_at' => $t->created_at?->toIso8601String(),
                ]),
            ]),
            'reward_vouchers' => $vouchers,
        ];

        PrivacyRequest::create([
            'user_id' => $user->id,
            'request_type' => 'export',
            'status' => 'completed',
            'processed_at' => now(),
        ]);

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }, 'taploop-my-data-' . now()->format('Ymd') . '.json', ['Content-Type' => 'application/json']);
    }

    public function requestDeletion(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        PrivacyRequest::create([
            'user_id' => $user->id,
            'request_type' => 'deletion',
            'status' => 'pending',
            'notes' => $validated['reason'] ?? 'User requested account deletion from Wallet Privacy Center',
        ]);

        AuditLog::record('privacy.deletion_requested', "Customer {$user->email} requested account deletion", null, $user->id);

        return back()->with('success', 'Your account deletion request has been logged for verification and processing.');
    }
}
