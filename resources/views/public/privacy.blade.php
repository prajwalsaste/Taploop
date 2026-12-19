@extends('layouts.app')

@section('title', 'Privacy Policy & Data Governance — TapLoop')

@section('body')
<div class="min-h-screen bg-[#F7F7F5] py-12 px-4 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-3xl rounded-xl border border-stone-200 bg-white p-8">
        <a href="{{ route('landing') }}" class="text-xs font-semibold text-emerald-700 hover:underline">← Back to TapLoop</a>
        <h1 class="mt-4 text-2xl font-extrabold text-stone-950">TapLoop Privacy &amp; Data Protection Policy (Launch Draft)</h1>
        <p class="mt-1 text-xs text-stone-500">Draft policy for legal review prior to public commercial launch.</p>

        <div class="mt-6 space-y-5 text-sm leading-relaxed text-stone-700">
            <div>
                <h2 class="font-bold text-stone-950">1. Data Minimization</h2>
                <p class="mt-1">TapLoop collects only the customer details required for digital loyalty cards and stay verification (name, mobile number or email, and optional birthday). Viewing digital menus or copying guest Wi-Fi information requires no personal registration.</p>
            </div>
            <div>
                <h2 class="font-bold text-stone-950">2. Separate Marketing Consent</h2>
                <p class="mt-1">Promotional marketing consent is always optional and separated from loyalty membership enrollment. Every consent grant or withdrawal is recorded with a timestamp in <code>consent_logs</code>.</p>
            </div>
            <div>
                <h2 class="font-bold text-stone-950">3. Customer Rights: Export &amp; Account Deletion</h2>
                <p class="mt-1">Authenticated customers can export their complete loyalty &amp; transaction history as JSON, withdraw marketing consent, or submit an account deletion request at any time from their Wallet Privacy Center.</p>
            </div>
            <div>
                <h2 class="font-bold text-stone-950">4. Multi-Tenant Isolation &amp; Retention</h2>
                <p class="mt-1">Merchant data is strictly isolated per business workspace (`tenant_id`). Businesses configure data retention periods in Brand Setup.</p>
            </div>
        </div>
    </div>
</div>
@endsection
