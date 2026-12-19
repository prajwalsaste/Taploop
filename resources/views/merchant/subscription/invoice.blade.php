@extends('layouts.app')

@section('title', 'Tax Invoice ' . ($subscription->invoice_number ?? '#' . $subscription->id) . ' — TapLoop')

@section('body')
<div class="min-h-screen bg-[#F7F7F5] px-4 py-8">
    <div class="no-print mx-auto mb-5 flex max-w-3xl items-center justify-between">
        <a href="{{ route('merchant.subscription.index') }}" class="tl-btn-secondary text-xs">
            <i data-lucide="arrow-left" class="h-4 w-4"></i> Back to Billing
        </a>
        <button type="button" onclick="window.print()" class="tl-btn-dark text-xs">
            <i data-lucide="printer" class="h-4 w-4"></i> Print / Save PDF
        </button>
    </div>

    <div class="mx-auto max-w-3xl rounded-xl border border-stone-200 bg-white p-8">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-stone-200 pb-6">
            <div>
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-md bg-emerald-700 text-white">
                        <i data-lucide="stamp" class="h-3.5 w-3.5"></i>
                    </span>
                    <span class="text-lg font-extrabold text-stone-950">TapLoop SaaS</span>
                </div>
                <p class="mt-2 text-xs text-stone-600">{{ config('taploop.gst.supplier_legal_name') }}</p>
                <p class="text-xs text-stone-500">State: {{ config('taploop.gst.supplier_state') }} · GSTIN: {{ config('taploop.gst.supplier_gstin') ?: 'Unregistered / Pilot Mode' }}</p>
            </div>
            <div class="text-right text-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">GST Tax Invoice</p>
                <p class="mt-1 font-mono text-base font-bold text-stone-950">{{ $subscription->invoice_number ?: ('TL-INV-' . $subscription->id) }}</p>
                <p class="mt-1 text-stone-500">Date (IST): {{ $subscription->starts_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A') ?? now('Asia/Kolkata')->format('d M Y') }}</p>
                <p class="text-stone-500">SAC Code: <span class="font-mono font-semibold text-stone-800">{{ $subscription->sac_code ?? '998314' }}</span></p>
            </div>
        </div>

        <div class="mt-6 grid gap-6 sm:grid-cols-2 text-xs">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Billed To</p>
                <p class="mt-1 text-sm font-bold text-stone-950">{{ $tenant->billing_legal_name ?: $tenant->name }}</p>
                <p class="mt-0.5 text-stone-600">{{ $tenant->billing_address ?: 'Workspace Address Not Provided' }}</p>
                <p class="text-stone-600">State: {{ $tenant->billing_state ?: 'Maharashtra' }}</p>
                <p class="mt-1 font-mono text-stone-700">Customer GSTIN: {{ $tenant->gstin ?: 'N/A (B2C / Unregistered)' }}</p>
            </div>
            <div class="rounded-lg bg-[#F7F7F5] p-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Subscription Period</p>
                <p class="mt-1 font-bold text-stone-900">{{ $subscription->plan?->name }} Plan ({{ ucfirst($subscription->billing_cycle) }})</p>
                <p class="mt-0.5 text-stone-600">{{ $subscription->starts_at?->timezone('Asia/Kolkata')->format('d M Y') }} – {{ $subscription->ends_at?->timezone('Asia/Kolkata')->format('d M Y') ?? 'Ongoing' }}</p>
                <p class="mt-1 text-stone-500">Status: <strong class="uppercase text-emerald-700">{{ $subscription->status }}</strong></p>
            </div>
        </div>

        <table class="mt-6 w-full border-collapse text-left text-xs">
            <thead>
                <tr class="border-y border-stone-200 bg-[#F7F7F5] text-[11px] font-bold uppercase text-stone-500">
                    <th class="py-2.5 px-3">Description (SAC {{ $subscription->sac_code ?? '998314' }})</th>
                    <th class="py-2.5 px-3 text-right">Amount (INR)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                <tr>
                    <td class="py-3 px-3 text-stone-900">TapLoop SaaS — {{ $subscription->plan?->name }} Subscription (Taxable Value)</td>
                    <td class="py-3 px-3 text-right font-mono text-stone-900">₹{{ number_format((float) $tax['taxable_amount_inr'], 2) }}</td>
                </tr>
                @if ($tax['cgst_inr'] > 0)
                    <tr>
                        <td class="py-2.5 px-3 text-stone-600">CGST @ 9%</td>
                        <td class="py-2.5 px-3 text-right font-mono text-stone-700">₹{{ number_format((float) $tax['cgst_inr'], 2) }}</td>
                    </tr>
                    <tr>
                        <td class="py-2.5 px-3 text-stone-600">SGST @ 9%</td>
                        <td class="py-2.5 px-3 text-right font-mono text-stone-700">₹{{ number_format((float) $tax['sgst_inr'], 2) }}</td>
                    </tr>
                @elseif ($tax['igst_inr'] > 0)
                    <tr>
                        <td class="py-2.5 px-3 text-stone-600">IGST @ 18%</td>
                        <td class="py-2.5 px-3 text-right font-mono text-stone-700">₹{{ number_format((float) $tax['igst_inr'], 2) }}</td>
                    </tr>
                @endif
                <tr class="border-t-2 border-stone-300 font-bold text-stone-950">
                    <td class="py-3 px-3">Total Invoice Value (INR)</td>
                    <td class="py-3 px-3 text-right font-mono text-sm">₹{{ number_format((float) $tax['total_inr'], 2) }}</td>
                </tr>
            </tbody>
        </table>

        <p class="mt-6 border-t border-stone-100 pt-4 text-[11px] text-stone-500">
            Supply Type: {{ $tax['supply_type'] }} · Gateway Reference: {{ $subscription->gateway_reference ?: 'Local / Trial Provisioning (No Payment Charged)' }}.
        </p>
    </div>
</div>
@endsection

