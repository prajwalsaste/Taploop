@extends('layouts.app')

@section('title', 'TapLoop Customer UI Design Review — Concepts 1 to 4')

@section('body')
<div class="min-h-screen bg-[#1B1917] px-4 py-8 text-stone-100 sm:px-8">
    <div class="mx-auto max-w-[1440px]">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-white/10 pb-5">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#C1A580]">Development Design Review · Published Page Unchanged</p>
                <h1 class="font-editorial-playfair mt-1 text-2xl font-semibold text-white sm:text-3xl">
                    TapLoop Customer Experience — Concept 4 Signature + Originals
                </h1>
                <p class="mt-1 text-xs text-stone-400">
                    Unauthenticated previews use <strong>synthetic sample customer data</strong> (zero private member PII or redeemable QR tokens).
                </p>
            </div>

            <form method="GET" class="flex flex-wrap items-center gap-2 text-xs">
                <select name="slug" onchange="this.form.submit()" class="rounded-lg border border-white/15 bg-white/10 px-3 py-2 text-white">
                    @foreach ($tenants as $t)
                        <option value="{{ $t->slug }}" @selected($t->slug === $tenant->slug) class="text-black">{{ $t->name }} ({{ $t->category }})</option>
                    @endforeach
                </select>
                <select name="theme" onchange="this.form.submit()" class="rounded-lg border border-white/15 bg-white/10 px-3 py-2 text-white">
                    <option value="" @selected($activeTheme === '') class="text-black">Signature Theme per Concept</option>
                    @foreach ($themes as $key => $th)
                        <option value="{{ $key }}" @selected($activeTheme === $key) class="text-black">{{ $th['name'] }} — {{ $th['tagline'] }}</option>
                    @endforeach
                </select>
                <select name="screen" onchange="this.form.submit()" class="rounded-lg border border-[#C1A580]/50 bg-[#C1A580]/15 px-3 py-2 font-semibold text-[#F8F5EF]">
                    <option value="home" @selected($activeScreen === 'home') class="text-black">Screen: Customer Home</option>
                    <option value="rewards" @selected($activeScreen === 'rewards') class="text-black">Screen: Digital Loyalty Card</option>
                    <option value="otp" @selected($activeScreen === 'otp') class="text-black">Screen: OTP Registration</option>
                    <option value="menu" @selected($activeScreen === 'menu') class="text-black">Screen: Digital Menu</option>
                    <option value="wifi" @selected($activeScreen === 'wifi') class="text-black">Screen: Guest Wi-Fi</option>
                    <option value="feedback" @selected($activeScreen === 'feedback') class="text-black">Screen: Feedback</option>
                </select>
            </form>
        </div>

        @php
            $cards = [
                [
                    'variant' => 'v4',
                    'badge' => 'RECOMMENDED SIGNATURE',
                    'title' => 'Concept 4: TapLoop Signature Experience',
                    'default_theme' => 'bold_artisan',
                    'desc' => 'Combines Concept 1’s confident branding, prominent logo & large straddling photography with Concept 3’s tactile action rows, readable DM Sans & larger brand social icons.',
                ],
                [
                    'variant' => 'v1',
                    'badge' => 'PRESET 1',
                    'title' => 'Concept 1: Editorial Colorblock',
                    'default_theme' => 'bold_artisan',
                    'desc' => 'Saturated hero with architectural monogram watermark, arched photo straddling the warm cream horizon & rule-lined zine rows.',
                ],
                [
                    'variant' => 'v2',
                    'badge' => 'PRESET 2',
                    'title' => 'Concept 2: Velvet Photography & Crest',
                    'default_theme' => 'boutique_luxury',
                    'desc' => 'Full-bleed photography feathering into deep burgundy velvet, champagne emblem crest & refined serif hospitality ledger.',
                ],
                [
                    'variant' => 'v3',
                    'badge' => 'PRESET 3',
                    'title' => 'Concept 3: Studio Poster Split',
                    'default_theme' => 'contemporary_coffee',
                    'desc' => 'Asymmetric poster hero (stacked display typography + framed product portrait) over a rising ivory deck with high-contrast action icons.',
                ],
            ];
        @endphp

        <div class="mt-8 grid gap-10 lg:grid-cols-2">
            @foreach ($cards as $c)
                @php
                    $chosenTheme = $activeTheme !== '' ? $activeTheme : $c['default_theme'];
                    $frameUrl = route('dev.design_preview.frame', ['variant' => $c['variant'], 'slug' => $tenant->slug, 'theme' => $chosenTheme, 'screen' => $activeScreen, 'all_socials' => 1]);
                @endphp
                <div class="flex flex-col items-center rounded-2xl border {{ $c['variant'] === 'v4' ? 'border-[#C1A580]/60 bg-[#C1A580]/5' : 'border-white/10 bg-white/[0.02]' }} p-6">
                    <div class="mb-4 w-full max-w-[390px] text-left">
                        <span class="inline-block rounded px-2 py-0.5 text-[10px] font-bold tracking-wider {{ $c['variant'] === 'v4' ? 'bg-[#C1A580] text-[#1B1917]' : 'bg-white/10 text-stone-300' }}">{{ $c['badge'] }}</span>
                        <div class="mt-1.5 flex items-center justify-between gap-2">
                            <h2 class="text-base font-bold text-white">{{ $c['title'] }}</h2>
                            <a href="{{ $frameUrl }}" target="_blank" class="shrink-0 text-[11px] font-semibold text-[#C1A580] hover:underline">Fullscreen &rarr;</a>
                        </div>
                        <p class="mt-1 text-xs leading-relaxed text-stone-400">{{ $c['desc'] }}</p>
                    </div>

                    <div class="overflow-hidden rounded-[30px] border-[6px] border-stone-800 shadow-2xl">
                        <iframe src="{{ $frameUrl }}" width="390" height="844" class="block bg-white" title="{{ $c['title'] }}"></iframe>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
