@extends('dev.design-preview.layout')

@section('home')
<div x-show="screen === 'home'" class="dp-rise pb-5">
    {{-- V2 HERO: Immersive Full-Bleed Photography Melting into Saturated Brand Velvet --}}
    <div class="relative h-[218px] w-full overflow-hidden">
        <img src="{{ $heroPhoto }}" alt="{{ $tenant->name }}" class="h-full w-full object-cover">
        <div class="absolute inset-x-0 bottom-0 h-16" style="background: linear-gradient(to top, var(--dp-hero-bg), transparent);"></div>
        <div class="absolute top-3.5 right-4 flex items-center gap-1 rounded-full bg-black/40 px-2.5 py-1 text-[10px] font-semibold text-white backdrop-blur-sm">
            @foreach (['en' => 'EN', 'hi' => 'हिं', 'mr' => 'मर'] as $code => $lbl)
                <a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}" class="px-1 {{ $activeLang === $code ? 'underline' : 'opacity-75' }}">{{ $lbl }}</a>
            @endforeach
        </div>
    </div>

    <header class="relative px-6 pt-1 pb-6 text-center" style="background-color: var(--dp-hero-bg); color: var(--dp-hero-fg);">
        <div class="relative -mt-9 mb-2.5 flex justify-center">
            @if ($tenant->logo_url)
                <img src="{{ $tenant->logo_url }}" alt="{{ $tenant->name }}" class="h-14 w-14 rounded-full border-2 bg-white object-cover shadow-md" style="border-color: var(--dp-accent);">
            @else
                <div class="{{ $fontClass }} flex h-14 w-14 items-center justify-center rounded-full border-2 text-[22px] font-bold shadow-md" style="background-color: var(--dp-hero-bg); border-color: var(--dp-accent); color: var(--dp-hero-fg);">
                    {{ strtoupper(substr($tenant->name, 0, 1)) }}
                </div>
            @endif
        </div>

        <p class="text-[10px] font-semibold uppercase tracking-[0.22em]" style="color: var(--dp-accent);">
            {{ $branch?->name ?? $tenant->categoryLabel() }}
        </p>
        <h1 class="{{ $fontClass }} mt-1 text-[31px] font-semibold leading-none tracking-tight">
            {{ $tenant->name }}
        </h1>
        <p class="mx-auto mt-2 max-w-[290px] text-[13px] leading-snug" style="color: var(--dp-hero-muted);">
            {{ $tenant->tagline ?: 'Refined hospitality crafted for unhurried moments.' }}
        </p>
    </header>

    {{-- Warm White Architectural Menu Ledger --}}
    <nav class="dp-rise-d1 px-5 pt-3">
        <div class="divide-y" style="border-color: var(--dp-border);">
            <button type="button" @click="open('menu')" class="group flex h-[54px] w-full items-center gap-3.5 text-left transition active:opacity-75" style="border-color: var(--dp-border);">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full" style="background-color: var(--dp-surface-alt); color: var(--dp-hero-bg);">
                    <i data-lucide="utensils" class="h-4 w-4"></i>
                </span>
                <span class="flex-1 text-[15px] font-medium">View Menu</span>
                <i data-lucide="chevron-right" class="h-4 w-4 transition-transform group-hover:translate-x-0.5" style="color: var(--dp-muted);"></i>
            </button>

            <button type="button" @click="open('rewards')" class="group flex h-[54px] w-full items-center gap-3.5 text-left transition active:opacity-75" style="border-color: var(--dp-border);">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full" style="background-color: var(--dp-surface-alt); color: var(--dp-hero-bg);">
                    <i data-lucide="award" class="h-4 w-4"></i>
                </span>
                <span class="flex-1 text-[15px] font-medium">Earn Rewards</span>
                <i data-lucide="chevron-right" class="h-4 w-4 transition-transform group-hover:translate-x-0.5" style="color: var(--dp-muted);"></i>
            </button>

            <button type="button" @click="open('wifi')" class="group flex h-[54px] w-full items-center gap-3.5 text-left transition active:opacity-75" style="border-color: var(--dp-border);">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full" style="background-color: var(--dp-surface-alt); color: var(--dp-hero-bg);">
                    <i data-lucide="wifi" class="h-4 w-4"></i>
                </span>
                <span class="flex-1 text-[15px] font-medium">Connect to Wi-Fi</span>
                <i data-lucide="chevron-right" class="h-4 w-4 transition-transform group-hover:translate-x-0.5" style="color: var(--dp-muted);"></i>
            </button>

            <button type="button" @click="open('feedback')" class="group flex h-[54px] w-full items-center gap-3.5 text-left transition active:opacity-75" style="border-color: var(--dp-border);">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full" style="background-color: var(--dp-surface-alt); color: var(--dp-hero-bg);">
                    <i data-lucide="message-square" class="h-4 w-4"></i>
                </span>
                <span class="flex-1 text-[15px] font-medium">Share Feedback</span>
                <i data-lucide="chevron-right" class="h-4 w-4 transition-transform group-hover:translate-x-0.5" style="color: var(--dp-muted);"></i>
            </button>
        </div>

        @include('dev.design-preview.social-bar')
    </nav>
</div>
@endsection
