@extends('dev.design-preview.layout')

@section('home')
<div x-show="screen === 'home'" class="dp-rise pb-5">
    {{-- V1 HERO: Editorial Colorblock with Arched Horizon Photography --}}
    <header class="relative overflow-hidden px-5 pt-4 pb-24" style="background-color: var(--dp-hero-bg); color: var(--dp-hero-fg);">
        {{-- Architectural monogram watermark --}}
        <span class="{{ $fontClass }} pointer-events-none absolute -top-6 -right-4 select-none text-[160px] font-bold leading-none opacity-[0.07]">
            {{ strtoupper(substr($tenant->name, 0, 1)) }}
        </span>

        <div class="relative flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                @if ($tenant->logo_url)
                    <img src="{{ $tenant->logo_url }}" alt="{{ $tenant->name }}" class="h-10 w-10 rounded-[10px] border border-white/25 bg-white object-cover">
                @else
                    <div class="{{ $fontClass }} flex h-10 w-10 items-center justify-center rounded-[10px] border border-current/25 text-[18px] font-bold">
                        {{ strtoupper(substr($tenant->name, 0, 1)) }}
                    </div>
                @endif
                <span class="text-[10.5px] font-semibold uppercase tracking-[0.18em] opacity-85">
                    {{ $branch?->name ?? $tenant->categoryLabel() }}
                </span>
            </div>

            <div class="flex items-center gap-1 text-[10.5px] font-semibold opacity-85">
                @foreach (['en' => 'EN', 'hi' => 'हिं', 'mr' => 'मर'] as $code => $lbl)
                    <a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}" class="rounded px-1.5 py-0.5 {{ $activeLang === $code ? 'bg-black/20 underline' : 'opacity-75' }}">{{ $lbl }}</a>
                @endforeach
            </div>
        </div>

        <div class="relative mt-4">
            <h1 class="{{ $fontClass }} text-[32px] font-bold leading-[1.06] tracking-[-0.02em]">
                {{ $tenant->name }}
            </h1>
            <p class="mt-2 max-w-[300px] text-[13.5px] leading-snug" style="color: var(--dp-hero-muted);">
                {{ $tenant->tagline ?: 'Crafted hospitality, curated flavors and member privileges.' }}
            </p>
        </div>
    </header>

    {{-- Arched Editorial Photograph Straddling Hero & Warm Cream Surface --}}
    <div class="dp-rise-d1 relative mx-5 -mt-18 h-[176px] overflow-hidden rounded-t-[100px] rounded-b-[14px] border-[4px] shadow-md" style="border-color: var(--dp-surface); background-color: var(--dp-surface-alt);">
        <img src="{{ $heroPhoto }}" alt="{{ $tenant->name }}" class="h-full w-full object-cover">
    </div>

    {{-- Direct Warm Cream Editorial Action Rows (No white card clutter) --}}
    <nav class="dp-rise-d2 px-5 pt-3">
        <div class="divide-y border-t" style="border-color: var(--dp-border);">
            <button type="button" @click="open('menu')" class="group flex h-[54px] w-full items-center gap-3.5 text-left transition active:opacity-70" style="border-color: var(--dp-border);">
                <i data-lucide="utensils" class="h-[18px] w-[18px] shrink-0" style="color: var(--dp-hero-bg);"></i>
                <span class="{{ $fontClass }} flex-1 text-[17px] font-semibold">View Menu</span>
                <i data-lucide="arrow-right" class="h-4 w-4 transition-transform group-hover:translate-x-1" style="color: var(--dp-muted);"></i>
            </button>

            <button type="button" @click="open('rewards')" class="group flex h-[54px] w-full items-center gap-3.5 text-left transition active:opacity-70" style="border-color: var(--dp-border);">
                <i data-lucide="award" class="h-[18px] w-[18px] shrink-0" style="color: var(--dp-hero-bg);"></i>
                <span class="{{ $fontClass }} flex-1 text-[17px] font-semibold">Earn Rewards</span>
                <i data-lucide="arrow-right" class="h-4 w-4 transition-transform group-hover:translate-x-1" style="color: var(--dp-muted);"></i>
            </button>

            <button type="button" @click="open('wifi')" class="group flex h-[54px] w-full items-center gap-3.5 text-left transition active:opacity-70" style="border-color: var(--dp-border);">
                <i data-lucide="wifi" class="h-[18px] w-[18px] shrink-0" style="color: var(--dp-hero-bg);"></i>
                <span class="{{ $fontClass }} flex-1 text-[17px] font-semibold">Connect to Wi-Fi</span>
                <i data-lucide="arrow-right" class="h-4 w-4 transition-transform group-hover:translate-x-1" style="color: var(--dp-muted);"></i>
            </button>

            <button type="button" @click="open('feedback')" class="group flex h-[54px] w-full items-center gap-3.5 text-left transition active:opacity-70" style="border-color: var(--dp-border);">
                <i data-lucide="message-square" class="h-[18px] w-[18px] shrink-0" style="color: var(--dp-hero-bg);"></i>
                <span class="{{ $fontClass }} flex-1 text-[17px] font-semibold">Share Feedback</span>
                <i data-lucide="arrow-right" class="h-4 w-4 transition-transform group-hover:translate-x-1" style="color: var(--dp-muted);"></i>
            </button>
        </div>

        @include('dev.design-preview.social-bar')
    </nav>
</div>
@endsection
