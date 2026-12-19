@extends('layouts.mobile')

@section('title', 'Privacy & Data Controls — TapLoop Wallet')

@section('mobile_header_action')
    <a href="{{ route('wallet.index') }}" class="rounded-lg border border-stone-200 px-2.5 py-1.5 text-xs font-semibold text-stone-700">← Wallet</a>
@endsection

@section('content')
<div class="space-y-4">
    <div class="rounded-xl border border-stone-200 bg-white p-5">
        <h1 class="text-base font-extrabold text-stone-950">Privacy &amp; Consent Controls</h1>
        <p class="mt-1 text-xs text-stone-500">Manage marketing consent independently of your loyalty cards.</p>

        <form method="POST" action="{{ route('wallet.privacy.consent') }}" class="mt-4 space-y-3">
            @csrf
            <label class="flex items-start gap-2.5 rounded-lg border border-stone-200 bg-[#F7F7F5] p-3 text-xs text-stone-700">
                <input type="checkbox" name="marketing_consent" value="1" @checked($user->marketing_consent) class="mt-0.5 rounded text-emerald-600">
                <span>Receive promotional offers &amp; birthday perks (unchecking withdraws consent without affecting your stamps).</span>
            </label>
            <button type="submit" class="tl-btn-primary w-full text-xs">Save Consent Preference</button>
        </form>
    </div>

    <div class="rounded-xl border border-stone-200 bg-white p-5">
        <h2 class="text-sm font-bold text-stone-950">Download Your Data</h2>
        <p class="mt-1 text-xs text-stone-500">Export your profile, cards, stamps, and voucher history in JSON format.</p>
        <a href="{{ route('wallet.privacy.export') }}" class="tl-btn-secondary mt-3 w-full text-xs">Download Personal Data (JSON)</a>
    </div>

    <div class="rounded-xl border border-stone-200 bg-white p-5">
        <h2 class="text-sm font-bold text-stone-950">Consent History</h2>
        <div class="mt-2 divide-y divide-stone-100 text-xs">
            @forelse ($consentLogs as $log)
                <div class="flex justify-between py-2">
                    <span class="font-semibold capitalize">{{ $log->action }} ({{ $log->source }})</span>
                    <span class="text-stone-400">{{ $log->created_at?->format('M j, Y') }}</span>
                </div>
            @empty
                <p class="py-3 text-stone-500">No consent changes recorded yet.</p>
            @endforelse
        </div>
    </div>

    <div class="rounded-xl border border-rose-200 bg-white p-5">
        <h2 class="text-sm font-bold text-rose-900">Request Account Deletion</h2>
        <form method="POST" action="{{ route('wallet.privacy.delete') }}" class="mt-3 space-y-2.5">
            @csrf
            <input name="reason" type="text" placeholder="Optional reason..." class="tl-input text-xs">
            <x-ui.confirm-button message="Submit an account deletion request?" buttonClass="w-full rounded-lg border border-rose-300 bg-rose-50 py-2 text-xs font-bold text-rose-800 hover:bg-rose-100">
                Submit Deletion Request
            </x-ui.confirm-button>
        </form>
        @if ($privacyRequests->isNotEmpty())
            <p class="mt-2 text-[11px] text-stone-500">Latest request: {{ $privacyRequests->first()->request_type }} ({{ $privacyRequests->first()->status }})</p>
        @endif
    </div>
</div>
@endsection
