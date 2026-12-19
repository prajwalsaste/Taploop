@extends('layouts.mobile')

@section('title', $card->tenant->name . ' Card — TapLoop Wallet')

@section('mobile_header_action')
    <a href="{{ route('public.business', $card->tenant->slug) }}" class="inline-flex items-center gap-1 rounded-[10px] border border-[#E8E1D8] bg-[#F8F5EF] px-2.5 py-1.5 text-[12px] font-medium text-[#292420] hover:bg-[#FFFDF9]">
        Home
    </a>
    <a href="{{ route('wallet.index') }}" class="inline-flex items-center gap-1 rounded-[10px] border border-[#E8E1D8] bg-[#FFFDF9] px-2.5 py-1.5 text-[12px] font-medium text-[#292420] hover:bg-[#F8F5EF]">
        <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i> Cards
    </a>
@endsection

@section('content')
@php
    $program = $card->program;
    $cfg = $card->tenant->experienceConfig();
    $palette = $card->tenant->derivePalette($cfg);
    $typo = $cfg['typography'] ?? 'playfair';
    $titleClass = match($typo) {
        'cormorant' => 'font-editorial-cormorant',
        'dm_sans' => 'font-editorial-dm_sans',
        default => 'font-editorial-playfair',
    };
    $availableVouchers = $card->vouchers->where('status', 'available');
    $redeemedVouchers = $card->vouchers->where('status', 'redeemed');
    $brandColor = $palette['primary'];
    $brandText = $palette['primary_fg'];
    $vouchersJson = $availableVouchers->map(fn ($v) => [
        'id' => $v->id,
        'voucher_code' => $v->voucher_code,
        'reward_title' => $v->reward_title,
        'qr_uri' => $voucherQrUris[$v->id] ?? null,
    ])->values();
    $txJson = $card->transactions->map(fn ($tx) => [
        'id' => $tx->id,
        'note' => $tx->note ?: ucwords(str_replace('_', ' ', $tx->type)),
        'branch' => $tx->branch?->name ?? $card->tenant->name,
        'stamps_delta' => $tx->stamps_delta,
        'time_human' => $tx->created_at->diffForHumans(),
    ])->values();
@endphp

<div
    x-data="{
        currentStamps: @js($card->current_stamps),
        stampsRequired: @js($card->effectiveStampsRequired()),
        stampsRemaining: @js($card->stampsRemaining()),
        availableVouchers: @js($vouchersJson),
        transactions: @js($txJson),
        newStampPulse: false,
        updatedLabel: 'Live',
        pollTimer: null,
        init() {
            this.pollTimer = setInterval(() => {
                if (!document.hidden) this.syncCard();
            }, 8000);
        },
        async syncCard() {
            try {
                const res = await fetch(@js(route('wallet.cards.live', $card)), { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                if (!data.ok) return;
                if (data.current_stamps > this.currentStamps || data.available_vouchers.length > this.availableVouchers.length) {
                    this.newStampPulse = true;
                    setTimeout(() => { this.newStampPulse = false; }, 1200);
                    window.dispatchEvent(new CustomEvent('taploop-toast', {
                        detail: { message: 'Loyalty card updated (' + data.current_stamps + '/' + data.stamps_required + ')', type: 'success' }
                    }));
                }
                this.currentStamps = data.current_stamps;
                this.stampsRequired = data.stamps_required;
                this.stampsRemaining = data.stamps_remaining;
                this.availableVouchers = data.available_vouchers;
                this.transactions = data.transactions;
                this.updatedLabel = 'Synced ' + data.updated_at;
            } catch (e) {}
        }
    }"
    @visibilitychange.window="if (!document.hidden) syncCard()"
    class="space-y-4"
>
    {{-- Boutique Collectible Membership Card --}}
    <div
        class="relative overflow-hidden rounded-[18px] p-5 shadow-md"
        :class="{ 'tl-reward-glow': availableVouchers.length > 0 }"
        style="background-color: {{ $brandColor }}; color: {{ $brandText }};"
    >
        <div class="pointer-events-none absolute inset-2.5 rounded-[12px] border border-[#C1A580]/35"></div>

        <div class="relative flex items-start justify-between gap-2">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] opacity-75">{{ $card->tenant->name }}</p>
                <h1 class="{{ $titleClass }} mt-0.5 text-[22px] font-semibold tracking-tight">{{ $program->name }}</h1>
                <p class="mt-1 text-[12px] opacity-85">Member: <span class="font-semibold">{{ $card->customer?->name ?? auth()->user()->name }}</span></p>
            </div>
            <div class="rounded-[10px] border border-[#C1A580]/40 bg-white/10 px-2.5 py-1 text-right">
                <span class="block font-mono text-[13px] font-bold" x-text="currentStamps + ' / ' + stampsRequired">
                    {{ $card->current_stamps }} / {{ $card->effectiveStampsRequired() }}
                </span>
                <span class="block text-[9px] uppercase tracking-widest opacity-75">Stamps</span>
            </div>
        </div>

        {{-- Live Synchronized Stamp Matrix --}}
        <div class="relative mt-5 grid grid-cols-4 gap-2">
            <template x-for="slot in Array.from({ length: stampsRequired }, (_, k) => k + 1)" :key="slot">
                <div
                    :class="[
                        slot <= currentStamps ? 'border-[#C1A580]/80 bg-white/20' : 'border-white/15 bg-white/5 opacity-40',
                        (newStampPulse && slot === currentStamps) ? 'tl-stamp-pop' : ''
                    ]"
                    class="flex h-11 items-center justify-center rounded-[10px] border transition"
                >
                    <span x-show="slot <= currentStamps" class="text-[14px] font-bold">&#10003;</span>
                    <span x-show="slot > currentStamps" class="h-1.5 w-1.5 rounded-full bg-current"></span>
                </div>
            </template>
        </div>

        <div class="relative mt-4 flex items-center justify-between gap-3 border-t border-white/15 pt-3 text-[12px]">
            <div>
                <p class="font-semibold">{{ $program->reward_title }}</p>
                <p class="text-[11px] opacity-80" x-text="stampsRemaining > 0 ? ('Collect ' + stampsRemaining + ' more ' + (stampsRemaining === 1 ? 'stamp' : 'stamps') + ' to unlock.') : 'Ready to redeem!'"></p>
            </div>
            <span class="shrink-0 whitespace-nowrap font-mono text-[11px] opacity-85">{{ $card->card_code }}</span>
        </div>
    </div>

    {{-- Customer Scannable QR Pass --}}
    <div class="rounded-[16px] border border-[#E8E1D8] bg-[#FFFDF9] p-5 text-center">
        <div class="flex items-center justify-between text-[11px] font-semibold text-[#786E65]">
            <span class="uppercase tracking-[0.09em]">Present at Counter</span>
            <span class="font-mono text-[#B66A4B]" x-text="updatedLabel">Live</span>
        </div>
        <div class="mx-auto mt-3 inline-block rounded-[12px] border border-[#E8E1D8] bg-white p-3">
            <img src="{{ $cardQrUri }}" alt="Loyalty Card QR" class="h-44 w-44">
        </div>
        <p class="mt-3 font-mono text-[14px] font-bold tracking-wider text-[#292420]">{{ $card->card_code }}</p>
        <p class="mt-0.5 font-mono text-[11px] text-[#786E65]">{{ $card->qr_token }}</p>
    </div>

    {{-- Unlocked Reward Vouchers --}}
    <div class="rounded-[16px] border border-[#E8E1D8] bg-[#FFFDF9] p-5">
        <div class="flex items-center justify-between">
            <h2 class="{{ $titleClass }} text-[16px] font-semibold text-[#292420]">Reward Vouchers</h2>
            <span class="rounded-[8px] bg-[#C1A580]/20 px-2.5 py-0.5 text-[11px] font-semibold text-[#292420]" x-text="availableVouchers.length + ' ready'"></span>
        </div>

        <div class="mt-3 space-y-2.5">
            <template x-for="voucher in availableVouchers" :key="voucher.id">
                <div class="flex items-center justify-between gap-3 rounded-[12px] border border-[#C1A580]/55 bg-[#F8F5EF] p-3.5">
                    <div>
                        <span class="inline-block text-[10px] font-bold uppercase tracking-[0.1em] text-[#B66A4B]">Ready to Redeem</span>
                        <p class="mt-1 text-[14px] font-semibold text-[#292420]" x-text="voucher.reward_title"></p>
                        <p class="font-mono text-[12px] text-[#786E65]" x-text="voucher.voucher_code"></p>
                    </div>
                    <template x-if="voucher.qr_uri">
                        <img :src="voucher.qr_uri" alt="Voucher QR" class="h-20 w-20 rounded-[8px] border border-[#E8E1D8] bg-white p-1">
                    </template>
                </div>
            </template>

            <p x-show="availableVouchers.length === 0" class="text-[12px] text-[#786E65]">
                No unclaimed reward vouchers yet. Keep tapping at the counter.
            </p>

            @foreach ($redeemedVouchers as $used)
                <div class="flex items-center justify-between rounded-[11px] border border-[#E8E1D8] bg-[#F8F5EF]/60 px-3.5 py-2.5 text-[12px] text-[#786E65]">
                    <div>
                        <p class="font-medium text-[#292420]">{{ $used->reward_title }}</p>
                        <p class="font-mono text-[11px]">{{ $used->voucher_code }} &middot; Redeemed {{ $used->redeemed_at?->format('M j, Y') }}</p>
                    </div>
                    <span class="rounded-[6px] border border-[#E8E1D8] bg-[#FFFDF9] px-2 py-0.5 text-[10px] font-semibold uppercase">Used</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Activity Timeline --}}
    <div class="rounded-[16px] border border-[#E8E1D8] bg-[#FFFDF9] p-5">
        <h2 class="{{ $titleClass }} text-[16px] font-semibold text-[#292420]">Recent Visits</h2>
        <div class="mt-2 divide-y divide-[#E8E1D8]/75">
            <template x-for="tx in transactions" :key="tx.id">
                <div class="flex items-center justify-between py-2.5 text-[12px]">
                    <div>
                        <p class="font-medium text-[#292420]" x-text="tx.note"></p>
                        <p class="text-[#786E65]" x-text="tx.branch + ' · ' + tx.time_human"></p>
                    </div>
                    <span class="font-mono font-bold" :class="tx.stamps_delta > 0 ? 'text-[#292420]' : 'text-[#B66A4B]'" x-text="tx.stamps_delta > 0 ? ('+' + tx.stamps_delta) : 'Reward'"></span>
                </div>
            </template>
            <p x-show="transactions.length === 0" class="py-4 text-center text-[12px] text-[#786E65]">
                No stamps recorded yet.
            </p>
        </div>
    </div>
</div>
@endsection
