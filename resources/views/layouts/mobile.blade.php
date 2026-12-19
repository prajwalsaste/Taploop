@extends('layouts.app')

@section('theme_color', '#292420')
@section('body_class', 'min-h-full bg-[#F8F5EF] text-[#292420] tl-pwa-mobile tl-mobile-keyboard-target')

@section('pwa_head')
    <meta name="taploop-pwa" content="1">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="TapLoop Wallet">
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
@endsection

@section('body')
@php
    $user = auth()->user();
@endphp

<div class="tl-dvh-shell bg-[#EDE7DD]/55 pb-20 md:py-8">
    <div class="tl-dvh-shell mx-auto w-full max-w-[440px] overflow-x-clip bg-[#F8F5EF] md:min-h-[calc(100dvh-4rem)] md:rounded-[22px] md:border md:border-[#E8E1D8] md:shadow-sm">
        {{-- Sticky Mobile Header (Safe-Area Aware) --}}
        <header class="tl-sticky-header sticky z-30 flex items-center justify-between gap-2 border-b border-[#E8E1D8] bg-[#FFFDF9]/95 px-3.5 backdrop-blur">
            <a href="{{ route('wallet.index') }}" class="flex min-w-0 items-center gap-2">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[10px] bg-[#292420] text-[#FFFDF9]">
                    <svg viewBox="0 0 24 24" class="h-4 w-4 fill-none stroke-current" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3a9 9 0 1 0 9 9"/>
                        <path d="M15 3h6v6"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <span class="font-editorial-playfair block truncate text-[14px] font-semibold tracking-tight text-[#292420]">TapLoop Wallet</span>
                    <span class="block truncate text-[10.5px] text-[#786E65]">{{ $user->name }}</span>
                </div>
            </a>

            <div class="flex shrink-0 items-center gap-1.5">
                <div
                    x-data="{
                        open: false,
                        unread: {{ $user->unreadNotifications()->count() }},
                        items: [],
                        async toggle() {
                            this.open = !this.open;
                            if (!this.open) return;
                            const res = await fetch(@js(route('notifications.index')), { headers: { 'Accept': 'application/json' } });
                            const data = await res.json();
                            if (data.ok) { this.items = data.items; this.unread = data.unread_count; }
                        },
                        async markRead() {
                            await fetch(@js(route('notifications.read_all')), {
                                method: 'POST',
                                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) }
                            });
                            this.unread = 0;
                        }
                    }"
                    @click.outside="open = false"
                    class="relative"
                >
                    <button type="button" @click="toggle()" class="relative flex h-8 w-8 items-center justify-center rounded-[9px] border border-[#E8E1D8] bg-[#FFFDF9] text-[#786E65] hover:text-[#292420]" aria-label="Notifications">
                        <i data-lucide="bell" class="h-3.5 w-3.5"></i>
                        <span x-show="unread > 0" x-cloak class="absolute -top-1 -right-1 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-[#B66A4B] px-1 text-[9px] font-bold text-white" x-text="unread"></span>
                    </button>
                    <div x-show="open" x-cloak class="absolute right-0 mt-2 w-72 overflow-hidden rounded-[14px] border border-[#E8E1D8] bg-[#FFFDF9] shadow-xl z-50">
                        <div class="flex items-center justify-between border-b border-[#E8E1D8] px-3 py-2 text-[11px] font-semibold text-[#292420]">
                            <span>Updates</span>
                            <button type="button" x-show="unread > 0" @click="markRead()" class="text-[#B66A4B] hover:underline">Mark read</button>
                        </div>
                        <div class="max-h-60 overflow-y-auto divide-y divide-[#E8E1D8]/75 text-[12px]">
                            <p x-show="items.length === 0" class="p-4 text-center text-[#786E65]">No notifications yet.</p>
                            <template x-for="n in items" :key="n.id">
                                <div class="p-3">
                                    <p class="font-semibold text-[#292420]" x-text="n.title"></p>
                                    <p class="mt-0.5 text-[11px] text-[#786E65]" x-text="n.message"></p>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
                @yield('mobile_header_action')
                <button
                    type="button"
                    x-show="$store.pwa.shouldShowInstallPrompt()"
                    x-cloak
                    @click="$store.pwa.promptInstall()"
                    class="flex h-8 w-8 items-center justify-center rounded-[9px] border border-[#E8E1D8] bg-[#FFFDF9] text-[#292420] transition hover:bg-[#F8F5EF]"
                    title="Add to Home Screen"
                    aria-label="Add to Home Screen"
                >
                    <i data-lucide="plus-square" class="h-3.5 w-3.5"></i>
                </button>
                <button
                    type="button"
                    x-show="$store.pwa.fullscreenSupported"
                    x-cloak
                    @click="$store.pwa.toggleFullscreen()"
                    class="flex h-8 w-8 items-center justify-center rounded-[9px] border border-[#E8E1D8] bg-[#FFFDF9] text-[#786E65] transition hover:text-[#292420]"
                    :title="$store.pwa.isFullscreen ? 'Exit Fullscreen' : 'Enter Fullscreen'"
                    :aria-label="$store.pwa.isFullscreen ? 'Exit Fullscreen' : 'Enter Fullscreen'"
                >
                    <span x-show="!$store.pwa.isFullscreen"><i data-lucide="maximize-2" class="h-3.5 w-3.5"></i></span>
                    <span x-show="$store.pwa.isFullscreen" x-cloak><i data-lucide="minimize-2" class="h-3.5 w-3.5"></i></span>
                </button>
                <form method="POST" action="{{ route('logout') }}" onsubmit="window.clearTapLoopPwaCache && window.clearTapLoopPwaCache()">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-[10px] border border-[#E8E1D8] bg-[#FFFDF9] px-2.5 py-1.5 text-[12px] font-medium text-[#786E65] transition hover:text-[#292420]">
                        <i data-lucide="log-out" class="h-3.5 w-3.5"></i>
                        <span>Out</span>
                    </button>
                </form>
            </div>
        </header>

        <main class="p-4 pb-[calc(1rem+env(safe-area-inset-bottom,0px))]">
            @yield('content')
        </main>
    </div>

    {{-- Bottom Mobile Nav (Keyboard & Safe-Area Aware) --}}
    <nav
        x-show="!$store.pwa.keyboardOpen"
        class="tl-safe-bottom fixed bottom-0 inset-x-0 z-40 border-t border-[#E8E1D8] bg-[#FFFDF9]/95 backdrop-blur md:hidden"
    >
        <div class="mx-auto flex max-w-[440px] items-center justify-around pt-2">
            <a href="{{ route('wallet.index') }}" class="flex flex-col items-center gap-0.5 px-4 py-1 text-[11px] font-medium {{ request()->routeIs('wallet.index') ? 'text-[#B66A4B]' : 'text-[#786E65]' }}">
                <i data-lucide="wallet" class="h-5 w-5"></i>
                <span>My Cards</span>
            </a>
            <a href="{{ route('wallet.privacy') }}" class="flex flex-col items-center gap-0.5 px-4 py-1 text-[11px] font-medium {{ request()->routeIs('wallet.privacy') ? 'text-[#B66A4B]' : 'text-[#786E65]' }}">
                <i data-lucide="shield-check" class="h-5 w-5"></i>
                <span>Privacy</span>
            </a>
            <a href="{{ route('landing') }}" class="flex flex-col items-center gap-0.5 px-4 py-1 text-[11px] font-medium text-[#786E65]">
                <i data-lucide="compass" class="h-5 w-5"></i>
                <span>Explore</span>
            </a>
        </div>
    </nav>

    {{-- Honest iOS Safari A2HS Sheet --}}
    <div
        x-show="$store.pwa.iosInstallSheetOpen"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-label="Add to Home Screen"
        class="fixed inset-0 z-50 flex items-end justify-center bg-[#292420]/45 p-4 backdrop-blur-[2px]"
        @click.self="$store.pwa.iosInstallSheetOpen = false"
    >
        <div class="tl-sheet-enter tl-safe-bottom w-full max-w-[400px] rounded-[20px] border border-[#E8E1D8] bg-[#F8F5EF] p-5 shadow-2xl">
            <div class="flex items-center justify-between">
                <h3 class="font-editorial-playfair text-[18px] font-semibold text-[#292420]">Add TapLoop to Home Screen</h3>
                <button type="button" @click="$store.pwa.iosInstallSheetOpen = false" class="flex h-8 w-8 items-center justify-center rounded-full border border-[#E8E1D8] bg-[#FFFDF9] text-[#292420]" aria-label="Close">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
            <p class="mt-2 text-[13px] leading-relaxed text-[#786E65]">
                Open your loyalty cards full-screen anytime from your iPhone Home Screen:
            </p>
            <ol class="mt-3 space-y-2 rounded-[14px] border border-[#E8E1D8] bg-[#FFFDF9] p-3.5 text-[12.5px] text-[#292420]">
                <li>1. Tap Safari's <strong>Share</strong> icon in the toolbar.</li>
                <li>2. Scroll down and tap <strong>Add to Home Screen</strong>.</li>
                <li>3. Tap <strong>Add</strong> to launch TapLoop in standalone mode.</li>
            </ol>
        </div>
    </div>
</div>
@endsection
