@extends('layouts.app')

@section('title', $qrCode->label . ' Smart Stand — TapLoop')

@section('body')
@php
    $defaultStyle = $qrCode->tenant->isHotel() ? 'hotel' : ($qrCode->type === 'branch_checkin' ? 'table' : 'cafe');
@endphp
<div class="min-h-screen bg-[#F7F7F5] py-8 px-4" x-data="{ standMode: '{{ $defaultStyle }}' }">
    <div class="no-print mx-auto mb-6 flex max-w-2xl flex-wrap items-center justify-between gap-3">
        <a href="{{ $backUrl ?? route('merchant.qr.index') }}" class="tl-btn-secondary text-xs">
            <i data-lucide="arrow-left" class="h-4 w-4"></i> {{ $backLabel ?? 'Back to NFC & QR Tags' }}
        </a>

        <div class="inline-flex rounded-lg border border-stone-200 bg-white p-1 text-xs font-semibold">
            <button type="button" @click="standMode = 'cafe'" :class="standMode === 'cafe' ? 'bg-stone-900 text-white' : 'text-stone-600'" class="rounded-md px-2.5 py-1">Cafe Standee</button>
            <button type="button" @click="standMode = 'table'" :class="standMode === 'table' ? 'bg-stone-900 text-white' : 'text-stone-600'" class="rounded-md px-2.5 py-1">Table Hub</button>
            <button type="button" @click="standMode = 'hotel'" :class="standMode === 'hotel' ? 'bg-stone-900 text-white' : 'text-stone-600'" class="rounded-md px-2.5 py-1">Hotel Plaque</button>
        </div>

        <button type="button" onclick="window.print()" class="tl-btn-dark text-xs">
            <i data-lucide="printer" class="h-4 w-4"></i> Print Stand
        </button>
    </div>

    {{-- Print-Ready TapLoop Tabletop Smart Stand / Hotel Room Plaque --}}
    <div class="mx-auto max-w-md overflow-hidden rounded-2xl border-2 border-stone-900 bg-white">
        <div class="px-7 py-6 text-center text-white" style="background-color: {{ $qrCode->tenant->primary_color ?? '#0F1714' }}">
            <div class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-emerald-300">
                <i data-lucide="radio" class="h-3.5 w-3.5"></i>
                <span>Tap NFC or Scan QR</span>
            </div>
            <h1 class="mt-3 text-2xl font-extrabold tracking-tight">{{ $qrCode->tenant->name }}</h1>
            <p class="mt-1 text-xs text-white/80" x-show="standMode === 'cafe'">Digital menu, guest Wi-Fi, &amp; loyalty stamps in your browser.</p>
            <p class="mt-1 text-xs text-white/80" x-show="standMode === 'table'">Browse our live INR menu, connect to Wi-Fi &amp; share private feedback.</p>
            <p class="mt-1 text-xs text-white/80" x-show="standMode === 'hotel'">In-room concierge guide, dining menu, Wi-Fi &amp; verified guest services.</p>
        </div>

        <div class="p-7 text-center">
            @if ($qrCode->location_label || $qrCode->branch)
                <span class="inline-block rounded-md border border-stone-200 bg-[#F7F7F5] px-3 py-1 text-xs font-bold uppercase tracking-wider text-stone-700">
                    {{ $qrCode->location_label ?: $qrCode->branch?->name }}
                </span>
            @endif

            {{-- NFC Contactless Zone + Fallback QR --}}
            <div class="mx-auto mt-4 inline-block rounded-xl border-2 border-stone-200 bg-white p-3.5">
                <img src="{{ $qrSvgUri }}" alt="TapLoop Smart Stand QR" class="h-56 w-56">
            </div>

            <div class="mt-4 grid grid-cols-3 gap-2 rounded-lg border border-stone-200 bg-[#F7F7F5] p-3 text-[11px] font-semibold text-stone-700">
                <div>1. Tap / Scan</div>
                <div>2. No App Needed</div>
                <div>3. Open Hub</div>
            </div>

            @if ($qrCode->loyaltyProgram && ! $qrCode->tenant->isHotel())
                <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3.5 text-left" x-show="standMode !== 'hotel'">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-800">{{ $qrCode->loyaltyProgram->name }}</p>
                    <p class="mt-0.5 text-sm font-extrabold text-stone-950">Collect {{ $qrCode->loyaltyProgram->stamps_required }} stamps → {{ $qrCode->loyaltyProgram->reward_title }}</p>
                </div>
            @endif

            @if ($qrCode->tenant->wifi_ssid)
                <p class="mt-3 text-xs text-stone-600">
                    Guest Wi-Fi: <strong class="font-mono text-stone-900">{{ $qrCode->tenant->wifi_ssid }}</strong>
                </p>
            @endif

            <div class="mt-5 border-t border-stone-200 pt-3 text-[10px] text-stone-400">
                <p class="font-mono">{{ $qrCode->targetUrl() }}</p>
                <p class="mt-0.5">Tag ID: {{ $qrCode->token }} · Powered by TapLoop</p>
            </div>
        </div>
    </div>

    <div class="no-print mx-auto mt-6 max-w-md rounded-xl border border-stone-200 bg-white p-4 text-xs text-stone-600">
        <p class="font-bold text-stone-900">NFC Chip Setup &amp; Lost Tag Protocol</p>
        <p class="mt-1">Write <code class="font-mono text-emerald-800">{{ $qrCode->targetUrl() }}</code> onto an NTAG213/NTAG215 sticker affixed behind this stand using NFC Tools (requires live <code class="font-mono">https://</code> domain). If lost or damaged, click <strong>Disable</strong> in NFC &amp; QR Tags and print a replacement tag.</p>
    </div>
</div>
@endsection
