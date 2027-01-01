@extends('layouts.mobile')

@section('title', 'My Loyalty Wallet — TapLoop')

@section('mobile_header_action')
    <a href="{{ route('wallet.privacy') }}" class="rounded-[10px] border border-[#E8E1D8] bg-[#FFFDF9] px-2.5 py-1.5 text-[12px] font-medium text-[#292420] hover:bg-[#F8F5EF]">
        Privacy
    </a>
@endsection

@section('content')
<div class="space-y-5">
    {{-- Wallet Summary Banner --}}
    <div class="relative overflow-hidden rounded-[18px] bg-[#292420] p-5 text-[#FFFDF9] shadow-sm">
        <div class="pointer-events-none absolute inset-2.5 rounded-[12px] border border-[#C1A580]/30"></div>
        <p class="relative text-[10px] font-bold uppercase tracking-[0.16em] text-[#C1A580]">Hospitality Pass</p>
        <h1 class="font-editorial-playfair relative mt-1 text-[23px] font-semibold tracking-tight">{{ $cards->count() }} Active {{ Str::plural('Membership', $cards->count()) }}</h1>
        <div class="relative mt-4 grid grid-cols-2 gap-3">
            <div class="rounded-[11px] bg-white/10 p-3">
                <p class="text-[11px] text-[#FFFDF9]/75">Ready Rewards</p>
                <p class="mt-0.5 tabular-nums text-[22px] font-bold text-[#C1A580]">{{ $availableVouchers->count() }}</p>
            </div>
            <div class="rounded-[11px] bg-white/10 p-3">
                <p class="text-[11px] text-[#FFFDF9]/75">Lifetime Stamps</p>
                <p class="mt-0.5 tabular-nums text-[22px] font-bold text-[#FFFDF9]">{{ $cards->sum('lifetime_stamps') }}</p>
            </div>
        </div>
    </div>

    {{-- My Loyalty Cards --}}
    <div>
        <h2 class="text-[11px] font-semibold uppercase tracking-[0.09em] text-[#786E65]">My Membership Cards</h2>
        <div class="mt-3 space-y-3">
            @forelse ($cards as $card)
                @php
                    $prog = $card->program;
                    $cfg = $card->tenant->experienceConfig();
                    $cardBg = $card->tenant->primary_color ?: '#292420';
                    $cardFg = \App\Models\Tenant::contrastTextColor($cardBg);
                @endphp
                <a href="{{ route('wallet.cards.show', $card) }}" class="relative block overflow-hidden rounded-[16px] p-5 shadow-sm transition hover:opacity-95" style="background-color: {{ $cardBg }}; color: {{ $cardFg }};">
                    <div class="pointer-events-none absolute inset-2 rounded-[11px] border border-[#C1A580]/30"></div>
                    <div class="relative flex items-start justify-between gap-2">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.14em] opacity-75">{{ $card->tenant->name }}</p>
                            <h3 class="font-editorial-playfair mt-0.5 text-[19px] font-semibold">{{ $prog->name }}</h3>
                        </div>
                        <span class="rounded-[8px] border border-[#C1A580]/35 bg-white/10 px-2.5 py-1 font-mono text-[12px] font-bold">
                            {{ $card->current_stamps }}/{{ $prog->stamps_required }}
                        </span>
                    </div>

                    <div class="relative mt-4 h-1.5 w-full overflow-hidden rounded-full bg-white/20">
                        <div class="h-full rounded-full bg-[#C1A580]" style="width: {{ $card->progressPercent() }}%"></div>
                    </div>

                    <div class="relative mt-3 flex items-center justify-between text-[12px]">
                        <span class="opacity-85">{{ $card->stampsRemaining() }} more to {{ $prog->reward_title }}</span>
                        @if ($card->availableVouchers->count() > 0)
                            <span class="rounded-[6px] bg-[#C1A580] px-2 py-0.5 text-[10.5px] font-bold text-[#292420]">
                                {{ $card->availableVouchers->count() }} Reward
                            </span>
                        @endif
                    </div>
                </a>
            @empty
                <div class="rounded-[14px] border border-dashed border-[#E8E1D8] bg-[#FFFDF9] p-8 text-center">
                    <p class="text-[14px] font-semibold text-[#292420]">No loyalty cards yet</p>
                    <p class="mt-1 text-[12px] text-[#786E65]">Join a business below or scan a store QR standee to start collecting stamps.</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Discover Participating Businesses --}}
    @if ($discoverPrograms->isNotEmpty())
        <div>
            <h2 class="text-[11px] font-semibold uppercase tracking-[0.09em] text-[#786E65]">Discover Participating Places</h2>
            <div class="mt-3 space-y-2.5">
                @foreach ($discoverPrograms as $program)
                    <div class="flex items-center justify-between gap-3 rounded-[14px] border border-[#E8E1D8] bg-[#FFFDF9] p-4">
                        <div class="min-w-0">
                            <p class="truncate text-[14px] font-semibold text-[#292420]">{{ $program->tenant->name }}</p>
                            <p class="truncate text-[12px] text-[#786E65]">{{ $program->stamps_required }} stamps &rarr; {{ $program->reward_title }}</p>
                        </div>
                        <form method="POST" action="{{ route('wallet.programs.enroll', $program) }}">
                            @csrf
                            <button type="submit" class="tl-btn-primary shrink-0 px-3.5 py-2 text-[12px]">
                                Join
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Secure Migration for Existing Phone-Only Loyalty Passes --}}
    <div x-data="{ openMigrate: {{ $errors->has('phone') || $errors->has('card_code') ? 'true' : 'false' }} }" class="rounded-[16px] border border-[#E8E1D8] bg-[#FFFDF9] p-4">
        <button type="button" @click="openMigrate = !openMigrate" class="flex w-full items-center justify-between text-left">
            <div>
                <p class="text-[13px] font-semibold text-[#292420]">Have an older mobile-number loyalty pass?</p>
                <p class="text-[11.5px] text-[#786E65]">Link your previous stamps &amp; rewards by verifying both your mobile number and card code.</p>
            </div>
            <i data-lucide="chevron-down" class="h-4 w-4 shrink-0 text-[#786E65] transition" :class="openMigrate ? 'rotate-180' : ''"></i>
        </button>

        <form x-show="openMigrate" x-cloak method="POST" action="{{ route('wallet.migrate_mobile') }}" class="mt-3.5 space-y-3 border-t border-[#E8E1D8] pt-3.5">
            @csrf
            @if ($errors->has('phone') || $errors->has('card_code'))
                <p class="text-[12px] font-medium text-rose-700">{{ $errors->first('card_code') ?: $errors->first('phone') }}</p>
            @endif
            <div class="grid gap-2.5 sm:grid-cols-2">
                <div>
                    <label class="tl-label">Previous Mobile Number</label>
                    <input type="tel" name="phone" required value="{{ old('phone') }}" placeholder="+91 98765 43210" class="tl-input mt-1 text-[12.5px]">
                </div>
                <div>
                    <label class="tl-label">Loyalty Card Code</label>
                    <input type="text" name="card_code" required value="{{ old('card_code') }}" placeholder="TL-XXXX-XXXX" class="tl-input mt-1 font-mono text-[12.5px] uppercase">
                </div>
            </div>
            <button type="submit" class="tl-btn-primary w-full py-2.5 text-[12.5px]">
                Verify &amp; Recover Mobile Pass
            </button>
        </form>
    </div>
</div>
@endsection
