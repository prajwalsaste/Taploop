@extends('layouts.dashboard')

@section('title', 'Subscription & Integrations — TapLoop')
@section('page_title', 'Subscription Plan & Future Integrations')
@section('page_subtitle', 'Manage your plan tier, inspect renewal history, and review external integration readiness.')

@section('content')
<div class="tl-card mb-6 border-emerald-200 p-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <span class="rounded bg-emerald-100 px-2.5 py-1 text-[11px] font-bold uppercase text-emerald-800">
                Current Plan: {{ $currentPlan?->name ?? ucfirst($tenant->plan) }}
            </span>
            <h2 class="mt-2 text-lg font-extrabold text-stone-950">
                Status: {{ ucfirst($activeSub?->status ?? $tenant->status) }}
                @if ($activeSub?->ends_at)
                    <span class="text-sm font-medium text-stone-500">· Valid until {{ $activeSub->ends_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</span>
                @endif
            </h2>
            <p class="mt-1 text-xs text-stone-500">Payment gateway is currently disabled until Razorpay credentials are configured; no real card charges occur locally.</p>
        </div>
        <a href="{{ route('merchant.setup') }}" class="tl-btn-secondary text-xs">Edit GSTIN &amp; Billing Details</a>
    </div>
</div>

{{-- Plan Switcher --}}
<div class="grid gap-5 lg:grid-cols-3" x-data="{ cycle: 'monthly' }">
    <div class="lg:col-span-3 flex items-center justify-between">
        <h3 class="text-base font-bold text-stone-950">Available Plans</h3>
        <div class="inline-flex rounded-xl border border-stone-200 bg-white p-1 text-xs font-bold">
            <button type="button" @click="cycle = 'monthly'" :class="cycle === 'monthly' ? 'bg-stone-950 text-white' : 'text-stone-600'" class="rounded-lg px-3 py-1.5">Monthly</button>
            <button type="button" @click="cycle = 'yearly'" :class="cycle === 'yearly' ? 'bg-stone-950 text-white' : 'text-stone-600'" class="rounded-lg px-3 py-1.5">Yearly</button>
        </div>
    </div>

    @foreach ($plans as $plan)
        @php $isCurrent = $currentPlan && $currentPlan->id === $plan->id; @endphp
        <div class="flex flex-col justify-between rounded-3xl border p-6 {{ $isCurrent ? 'border-2 border-emerald-600 bg-white shadow-md' : 'border-stone-200 bg-white' }}">
            <div>
                <div class="flex items-center justify-between">
                    <h4 class="text-lg font-extrabold text-stone-950">{{ $plan->name }}</h4>
                    @if ($isCurrent)
                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">Active</span>
                    @endif
                </div>
                <p class="mt-1 text-xs text-stone-500">{{ $plan->tagline }}</p>
                <p class="mt-4 text-3xl font-extrabold text-stone-950" x-text="cycle === 'monthly' ? '₹{{ number_format($plan->monthly_price_inr) }}/mo' : '₹{{ number_format($plan->yearly_price_inr) }}/yr'"></p>

                <ul class="mt-5 space-y-2 text-xs">
                    @foreach ($plan->featureLabels() as $key => $label)
                        <li class="flex items-center gap-2 {{ $plan->hasFeature($key) ? 'text-stone-800' : 'text-stone-400 line-through' }}">
                            <i data-lucide="{{ $plan->hasFeature($key) ? 'check' : 'x' }}" class="h-3.5 w-3.5 {{ $plan->hasFeature($key) ? 'text-emerald-600' : 'text-stone-400' }}"></i>
                            <span>{{ $label }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <form method="POST" action="{{ route('merchant.subscription.activate') }}" class="mt-6 flex gap-2">
                @csrf
                <input type="hidden" name="plan_slug" value="{{ $plan->slug }}">
                <input type="hidden" name="billing_cycle" :value="cycle">
                <button type="submit" name="mode" value="activate" class="flex-1 rounded-xl py-2.5 text-xs font-bold {{ $isCurrent ? 'bg-stone-100 text-stone-800' : 'bg-emerald-600 text-white hover:bg-emerald-700' }}">
                    {{ $isCurrent ? 'Renew Plan' : 'Switch to ' . $plan->name }}
                </button>
                @if (!$isCurrent)
                    <button type="submit" name="mode" value="trial" class="rounded-xl border border-stone-200 px-3 py-2.5 text-xs font-semibold text-stone-700 hover:bg-stone-50">Trial</button>
                @endif
            </form>
        </div>
    @endforeach
</div>

{{-- Future Integrations Architecture --}}
<div class="mt-8 rounded-3xl border border-stone-200/90 bg-white p-6 shadow-2xs">
    <h3 class="text-base font-bold text-stone-950">Future Integration Architecture</h3>
    <p class="mt-1 text-xs text-stone-500">Prepared interfaces for native wallets, WhatsApp, Razorpay, and POS connectors. No external credentials are active yet.</p>
    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($integrationList as $int)
            <div class="rounded-2xl border border-stone-200 bg-stone-50/70 p-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-stone-500">{{ $int['category'] }}</span>
                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $int['configured'] ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                        {{ $int['configured'] ? 'Ready' : 'Future Setup' }}
                    </span>
                </div>
                <h4 class="mt-2 text-sm font-bold text-stone-950">{{ $int['name'] }}</h4>
                <p class="mt-1 text-xs text-stone-600">{{ $int['description'] }}</p>
            </div>
        @endforeach
    </div>
</div>

{{-- Renewal History --}}
<div class="tl-card mt-6 p-6">
    <h3 class="text-base font-bold text-stone-950">Subscription, GST Invoices &amp; Renewal History</h3>
    <div class="mt-3 divide-y divide-stone-100 text-xs">
        @foreach ($history as $item)
            <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                <div>
                    <span class="font-bold text-stone-900">{{ $item->plan?->name }} ({{ ucfirst($item->billing_cycle) }})</span>
                    <span class="ml-2 text-stone-500">{{ $item->notes }}</span>
                </div>
                <div class="flex items-center gap-3 font-mono">
                    <span>₹{{ number_format($item->amount_inr) }} · <span class="uppercase font-bold">{{ $item->status }}</span></span>
                    <a href="{{ route('merchant.subscription.invoice', $item) }}" target="_blank" class="rounded border border-stone-200 px-2.5 py-1 font-sans text-[11px] font-semibold text-emerald-700 hover:bg-emerald-50">
                        GST Invoice
                    </a>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
