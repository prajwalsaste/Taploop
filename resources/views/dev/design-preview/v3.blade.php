@extends('dev.design-preview.layout')

@section('home')
<div x-show="screen === 'home'" class="dp-rise pb-5">
    {{-- V3 HERO: Expressive Asymmetrical Studio Poster Split --}}
    <header class="px-5 pt-4 pb-8" style="background-color: var(--dp-hero-bg); color: var(--dp-hero-fg);">
        <div class="flex items-center justify-between text-[10.5px] font-semibold">
            <span class="uppercase tracking-[0.16em] opacity-85">{{ $branch?->name ?? $tenant->categoryLabel() }}</span>
            <div class="flex items-center gap-1 opacity-85">
                @foreach (['en' => 'EN', 'hi' => 'हिं', 'mr' => 'मर'] as $code => $lbl)
                    <a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}" class="rounded px-1.5 py-0.5 {{ $activeLang === $code ? 'bg-black/15 font-bold' : 'opacity-75' }}">{{ $lbl }}</a>
                @endforeach
            </div>
        </div>

        <div class="mt-4 flex items-center gap-4">
            <div class="min-w-0 flex-1">
                @if ($tenant->logo_url)
                    <img src="{{ $tenant->logo_url }}" alt="{{ $tenant->name }}" class="h-11 w-11 rounded-[12px] bg-white object-cover shadow-xs">
                @else
                    <div class="{{ $fontClass }} flex h-11 w-11 items-center justify-center rounded-[12px] bg-black/15 text-[18px] font-bold">
                        {{ strtoupper(substr($tenant->name, 0, 1)) }}
                    </div>
                @endif

                <h1 class="{{ $fontClass }} mt-3 text-[28px] font-bold leading-[1.06] tracking-[-0.02em]">
                    {{ $tenant->name }}
                </h1>
                <p class="mt-2 text-[12.5px] leading-snug" style="color: var(--dp-hero-muted);">
                    {{ $tenant->tagline ?: 'Craft coffee, lively tables & rewards worth returning for.' }}
                </p>
            </div>

            {{-- Framed Studio Portrait Photo --}}
            <div class="dp-rise-d1 h-[184px] w-[136px] shrink-0 overflow-hidden rounded-[18px] border-2 border-white/30 shadow-lg">
                <img src="{{ $heroPhoto }}" alt="{{ $tenant->name }}" class="h-full w-full object-cover">
            </div>
        </div>
    </header>

    {{-- Curved Warm Ivory Sheet Rising Over Poster --}}
    <nav class="dp-rise-d2 relative -mt-4 rounded-t-[24px] px-5 pt-4" style="background-color: var(--dp-surface);">
        <div class="space-y-1">
            <button type="button" @click="open('menu')" class="group flex h-[54px] w-full items-center gap-3.5 border-b px-1 text-left transition active:opacity-75" style="border-color: var(--dp-border);">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full" style="background-color: var(--dp-ink); color: var(--dp-surface);">
                    <i data-lucide="utensils" class="h-4 w-4"></i>
                </span>
                <span class="flex-1 text-[15.5px] font-semibold">View Menu</span>
                <i data-lucide="arrow-right" class="h-4 w-4 transition-transform group-hover:translate-x-1" style="color: var(--dp-muted);"></i>
            </button>

            <button type="button" @click="open('rewards')" class="group flex h-[54px] w-full items-center gap-3.5 border-b px-1 text-left transition active:opacity-75" style="border-color: var(--dp-border);">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full" style="background-color: var(--dp-ink); color: var(--dp-surface);">
                    <i data-lucide="award" class="h-4 w-4"></i>
                </span>
                <span class="flex-1 text-[15.5px] font-semibold">Earn Rewards</span>
                <i data-lucide="arrow-right" class="h-4 w-4 transition-transform group-hover:translate-x-1" style="color: var(--dp-muted);"></i>
            </button>

            <button type="button" @click="open('wifi')" class="group flex h-[54px] w-full items-center gap-3.5 border-b px-1 text-left transition active:opacity-75" style="border-color: var(--dp-border);">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full" style="background-color: var(--dp-ink); color: var(--dp-surface);">
                    <i data-lucide="wifi" class="h-4 w-4"></i>
                </span>
                <span class="flex-1 text-[15.5px] font-semibold">Connect to Wi-Fi</span>
                <i data-lucide="arrow-right" class="h-4 w-4 transition-transform group-hover:translate-x-1" style="color: var(--dp-muted);"></i>
            </button>

            <button type="button" @click="open('feedback')" class="group flex h-[54px] w-full items-center gap-3.5 px-1 text-left transition active:opacity-75">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full" style="background-color: var(--dp-ink); color: var(--dp-surface);">
                    <i data-lucide="message-square" class="h-4 w-4"></i>
                </span>
                <span class="flex-1 text-[15.5px] font-semibold">Share Feedback</span>
                <i data-lucide="arrow-right" class="h-4 w-4 transition-transform group-hover:translate-x-1" style="color: var(--dp-muted);"></i>
            </button>
        </div>

        @include('dev.design-preview.social-bar')
    </nav>
</div>
@endsection
