@extends('layouts.dashboard')

@section('title', 'Subscription Plans — TapLoop Admin')
@section('page_title', 'Subscription Plans & Billing Ledger')
@section('page_subtitle', 'Manage commercial plan pricing, limits, and active business subscriptions.')

@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    @foreach ($plans as $plan)
        <div class="rounded-3xl border border-stone-200/90 bg-white p-6 shadow-2xs">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-extrabold text-stone-950">{{ $plan->name }}</h2>
                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700">{{ $plan->subscriptions_count }} records</span>
            </div>
            <form method="POST" action="{{ route('admin.plans.update', $plan) }}" class="mt-4 space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-[11px] font-bold uppercase text-stone-500">Plan Name</label>
                    <input name="name" type="text" value="{{ $plan->name }}" required class="mt-1 w-full rounded-xl border border-stone-200 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-stone-500">Tagline</label>
                    <input name="tagline" type="text" value="{{ $plan->tagline }}" class="mt-1 w-full rounded-xl border border-stone-200 px-3 py-2 text-xs">
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-stone-500">Monthly (₹)</label>
                        <input name="monthly_price_inr" type="number" value="{{ $plan->monthly_price_inr }}" required class="mt-1 w-full rounded-xl border border-stone-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-stone-500">Yearly (₹)</label>
                        <input name="yearly_price_inr" type="number" value="{{ $plan->yearly_price_inr }}" required class="mt-1 w-full rounded-xl border border-stone-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-stone-500">Max Branches</label>
                        <input name="max_branches" type="number" value="{{ $plan->max_branches }}" required class="mt-1 w-full rounded-xl border border-stone-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-stone-500">Max Staff</label>
                        <input name="max_staff" type="number" value="{{ $plan->max_staff }}" required class="mt-1 w-full rounded-xl border border-stone-200 px-3 py-2 text-sm">
                    </div>
                </div>
                <input type="hidden" name="trial_days" value="{{ $plan->trial_days }}">
                <input type="hidden" name="is_active" value="1">
                <div class="border-t border-stone-100 pt-3 space-y-1.5">
                    <p class="text-[11px] font-bold uppercase text-stone-500">Included Modules</p>
                    @foreach ($plan->featureLabels() as $key => $label)
                        <label class="flex items-center gap-2 text-xs text-stone-700">
                            <input type="checkbox" name="features[{{ $key }}]" value="1" @checked($plan->hasFeature($key)) class="rounded border-stone-300 text-emerald-600">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                <button type="submit" class="w-full rounded-xl bg-stone-950 py-2.5 text-xs font-bold text-white hover:bg-stone-800">Update Plan</button>
            </form>
        </div>
    @endforeach
</div>

<div class="mt-6 rounded-3xl border border-stone-200/90 bg-white shadow-2xs">
    <div class="border-b border-stone-100 px-6 py-4">
        <h2 class="text-base font-bold text-stone-950">Tenant Subscription &amp; Renewal Ledger</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-stone-100 text-left text-sm">
            <thead class="bg-stone-50 text-[11px] font-bold uppercase tracking-wider text-stone-500">
                <tr>
                    <th class="px-5 py-3">Business</th>
                    <th class="px-5 py-3">Plan</th>
                    <th class="px-5 py-3">Cycle</th>
                    <th class="px-5 py-3">Amount (INR)</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Period</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @foreach ($subscriptions as $sub)
                    <tr>
                        <td class="px-5 py-3.5 font-semibold text-stone-900">{{ $sub->tenant?->name }}</td>
                        <td class="px-5 py-3.5 text-xs font-bold text-emerald-700">{{ $sub->plan?->name }}</td>
                        <td class="px-5 py-3.5 text-xs capitalize">{{ $sub->billing_cycle }}</td>
                        <td class="px-5 py-3.5 font-mono text-xs font-bold">₹{{ number_format($sub->amount_inr) }}</td>
                        <td class="px-5 py-3.5 text-xs uppercase font-semibold">{{ $sub->status }}</td>
                        <td class="px-5 py-3.5 text-xs text-stone-500">{{ $sub->starts_at?->format('M j, Y') }} → {{ $sub->ends_at?->format('M j, Y') ?? 'Open' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
