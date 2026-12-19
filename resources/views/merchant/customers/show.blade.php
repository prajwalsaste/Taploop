@extends('layouts.dashboard')

@section('title', $card->customer?->name . ' — Customer Profile')
@section('page_title', $card->customer?->name ?? 'Member Profile')
@section('page_subtitle', $card->card_code . ' · ' . $card->program?->name)

@section('header_actions')
    <a href="{{ route('merchant.customers.index') }}" class="rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-semibold text-stone-700">← Back to CRM</a>
    <a href="{{ route('staff.scanner', ['code' => $card->card_code]) }}" class="rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white">Open in Scanner</a>
@endsection

@section('content')
<div class="grid gap-6 lg:grid-cols-12">
    <div class="space-y-4 lg:col-span-4">
        <div class="rounded-3xl border border-stone-200/90 bg-white p-6 shadow-2xs">
            <h2 class="text-sm font-bold uppercase tracking-wider text-stone-500">Member Details</h2>
            <dl class="mt-4 space-y-2.5 text-sm">
                <div class="flex justify-between"><dt class="text-stone-500">Phone</dt><dd class="font-semibold">{{ $card->customer?->phone ?: '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Email</dt><dd class="font-semibold">{{ $card->customer?->email }}</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Birthday</dt><dd class="font-semibold">{{ $card->customer?->birthday?->format('M j, Y') ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Marketing Consent</dt><dd class="font-semibold">{{ $card->customer?->marketing_consent ? 'Opted In' : 'No' }}</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Joined Branch</dt><dd class="font-semibold">{{ $card->branch?->name ?? 'Direct' }}</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Current Stamps</dt><dd class="font-mono font-bold text-emerald-700">{{ $card->current_stamps }} / {{ $card->program?->stamps_required }}</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Lifetime Stamps</dt><dd class="font-mono font-bold">{{ $card->lifetime_stamps }}</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Rewards Redeemed</dt><dd class="font-mono font-bold">{{ $card->rewards_redeemed }} / {{ $card->rewards_earned }}</dd></div>
            </dl>
        </div>

        <div class="rounded-3xl border border-stone-200/90 bg-white p-6 shadow-2xs">
            <h2 class="text-sm font-bold uppercase tracking-wider text-stone-500">Reward Vouchers</h2>
            <div class="mt-3 space-y-2.5">
                @forelse ($card->vouchers as $v)
                    <div class="rounded-2xl border border-stone-200 bg-stone-50 p-3 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-bold text-stone-900">{{ $v->voucher_code }}</span>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $v->status === 'available' ? 'bg-amber-100 text-amber-800' : 'bg-stone-200 text-stone-600' }}">{{ $v->status }}</span>
                        </div>
                        <p class="mt-1 font-semibold text-stone-700">{{ $v->reward_title }}</p>
                        @if ($v->redeemed_at)
                            <p class="mt-0.5 text-stone-500">Redeemed {{ $v->redeemed_at->format('M j, Y g:i A') }} by {{ $v->redeemedBy?->name }}</p>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-stone-500">No vouchers issued yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="rounded-3xl border border-stone-200/90 bg-white p-6 shadow-2xs lg:col-span-8">
        <h2 class="text-base font-bold text-stone-950">Verified Visit, Stamp &amp; Redemption History</h2>
        <div class="mt-4 divide-y divide-stone-100">
            @forelse ($card->transactions as $tx)
                <div class="flex flex-col gap-1 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $tx->type === 'reward_redeemed' ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-700' }}">
                            {{ $tx->type === 'stamp_earned' ? '+' . $tx->stamps_delta . ' Stamp' : ucwords(str_replace('_', ' ', $tx->type)) }}
                        </span>
                        <p class="mt-1 text-sm text-stone-800">{{ $tx->note }}</p>
                        <p class="text-xs text-stone-400">
                            {{ $tx->branch?->name ?? 'Main' }} · Staff: {{ $tx->staff?->name ?? 'System' }}
                            {{ $tx->purchase_reference ? ' · Ref: ' . $tx->purchase_reference : '' }}
                            {{ $tx->purchase_amount_inr ? ' · ₹' . number_format((float)$tx->purchase_amount_inr, 2) : '' }}
                        </p>
                    </div>
                    <span class="text-xs text-stone-400">{{ $tx->created_at->format('M j, Y g:i A') }}</span>
                </div>
            @empty
                <p class="py-8 text-center text-sm text-stone-500">No transactions yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
