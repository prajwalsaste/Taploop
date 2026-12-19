@extends('dev.design-preview.layout')

@section('home')
<div x-show="screen === 'home'" class="dp-rise min-h-screen pb-5" style="background-color: var(--dp-surface);">
    <div>
        {{-- CONCEPT 4 HERO: Concept 1's Confident Full-Width Branding + Prominent Logo + Large Straddling Photography --}}
        <header class="relative overflow-hidden px-5 pt-5 pb-24" style="background-color: var(--dp-hero-bg); color: var(--dp-hero-fg);">
            {{-- Subtle architectural monogram watermark --}}
            <span class="{{ $fontClass }} pointer-events-none absolute -top-8 -right-4 select-none text-[176px] font-bold leading-none opacity-[0.07]">
                {{ strtoupper(substr($tenant->name, 0, 1)) }}
            </span>

            {{-- Prominent Business Logo Lockup + Compact Language Switch --}}
            <div class="relative flex items-start justify-between gap-3">
                <div class="flex items-center gap-3.5">
                    @if ($tenant->logo_url)
                        <img src="{{ $tenant->logo_url }}" alt="{{ $tenant->name }}" class="h-14 w-14 shrink-0 rounded-[16px] border-2 border-white/35 bg-white object-cover shadow-md">
                    @else
                        <div class="{{ $fontClass }} flex h-14 w-14 shrink-0 items-center justify-center rounded-[16px] border-2 border-white/30 bg-black/15 text-[24px] font-bold shadow-sm">
                            {{ strtoupper(substr($tenant->name, 0, 1)) }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <p class="truncate text-[10px] font-bold uppercase tracking-[0.18em] opacity-85">
                            {{ $branch?->name ?? $tenant->categoryLabel() }}
                        </p>
                        <h1 class="{{ $fontClass }} truncate text-[28px] font-bold leading-[1.08] tracking-[-0.02em]">
                            {{ $tenant->name }}
                        </h1>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-0.5 rounded-full bg-black/15 p-0.5 text-[10px] font-semibold">
                    @foreach (['en' => 'EN', 'hi' => 'हिं', 'mr' => 'मर'] as $code => $lbl)
                        <a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}" class="rounded-full px-1.5 py-0.5 transition {{ $activeLang === $code ? 'bg-white/25 text-white' : 'opacity-75 hover:opacity-100' }}">{{ $lbl }}</a>
                    @endforeach
                </div>
            </div>

            <p class="relative mt-3.5 max-w-[330px] text-[13.5px] leading-snug" style="color: var(--dp-hero-muted);">
                {{ $tenant->tagline ?: 'Small-batch hospitality, digital rewards & warm spaces.' }}
            </p>
        </header>

        {{-- Large Expressive Editorial Photography Straddling Brand Hero & Warm Cream Surface --}}
        <div class="dp-rise-d1 relative mx-4 -mt-18 h-[242px] overflow-hidden rounded-t-[28px] rounded-b-[16px] border-[4px] shadow-md" style="border-color: var(--dp-surface); background-color: var(--dp-surface-alt);">
            <img src="{{ $heroPhoto }}" alt="{{ $tenant->name }}" class="h-full w-full object-cover">
        </div>

        {{-- CONCEPT 3 ACTION ROWS: Clean Modern Tactile List with Readable DM Sans & Consistent Icons --}}
        <nav class="dp-rise-d2 px-5 pt-4">
            <div class="divide-y" style="border-color: var(--dp-border);">
                <button type="button" @click="open('menu')" class="group flex h-[60px] w-full items-center gap-3.5 text-left transition active:scale-[0.985]" style="border-color: var(--dp-border);">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full shadow-2xs transition group-hover:scale-105" style="background-color: var(--dp-ink); color: var(--dp-surface);">
                        <i data-lucide="utensils" class="h-[18px] w-[18px]"></i>
                    </span>
                    <span class="flex-1 text-[16px] font-semibold tracking-[-0.01em]" style="color: var(--dp-ink);">View Menu</span>
                    <i data-lucide="arrow-right" class="h-[18px] w-[18px] shrink-0 transition-transform group-hover:translate-x-1" style="color: var(--dp-muted);"></i>
                </button>

                <button type="button" @click="open('rewards')" class="group flex h-[60px] w-full items-center gap-3.5 text-left transition active:scale-[0.985]" style="border-color: var(--dp-border);">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full shadow-2xs transition group-hover:scale-105" style="background-color: var(--dp-ink); color: var(--dp-surface);">
                        <i data-lucide="award" class="h-[18px] w-[18px]"></i>
                    </span>
                    <span class="flex-1 text-[16px] font-semibold tracking-[-0.01em]" style="color: var(--dp-ink);">Earn Rewards</span>
                    <i data-lucide="arrow-right" class="h-[18px] w-[18px] shrink-0 transition-transform group-hover:translate-x-1" style="color: var(--dp-muted);"></i>
                </button>

                <button type="button" @click="open('wifi')" class="group flex h-[60px] w-full items-center gap-3.5 text-left transition active:scale-[0.985]" style="border-color: var(--dp-border);">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full shadow-2xs transition group-hover:scale-105" style="background-color: var(--dp-ink); color: var(--dp-surface);">
                        <i data-lucide="wifi" class="h-[18px] w-[18px]"></i>
                    </span>
                    <span class="flex-1 text-[16px] font-semibold tracking-[-0.01em]" style="color: var(--dp-ink);">Connect to Wi-Fi</span>
                    <i data-lucide="arrow-right" class="h-[18px] w-[18px] shrink-0 transition-transform group-hover:translate-x-1" style="color: var(--dp-muted);"></i>
                </button>

                <button type="button" @click="open('feedback')" class="group flex h-[60px] w-full items-center gap-3.5 text-left transition active:scale-[0.985]" style="border-color: var(--dp-border);">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full shadow-2xs transition group-hover:scale-105" style="background-color: var(--dp-ink); color: var(--dp-surface);">
                        <i data-lucide="message-square" class="h-[18px] w-[18px]"></i>
                    </span>
                    <span class="flex-1 text-[16px] font-semibold tracking-[-0.01em]" style="color: var(--dp-ink);">Share Feedback</span>
                    <i data-lucide="arrow-right" class="h-[18px] w-[18px] shrink-0 transition-transform group-hover:translate-x-1" style="color: var(--dp-muted);"></i>
                </button>
            </div>
        </nav>
    </div>

    {{-- Grounded Footer: Google Review + Larger Authentic Social Icons + Minimal TapLoop Attribution --}}
    <footer class="mt-1 px-5">
        @include('dev.design-preview.social-bar')
    </footer>
</div>
@endsection
