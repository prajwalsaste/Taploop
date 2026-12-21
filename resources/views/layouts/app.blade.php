<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="@yield('theme_color', '#292420')">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('pwa/apple-touch-icon.png') }}">
    @yield('pwa_head')
    @if (config('taploop.integrations.apple_app_clips.enabled') && config('taploop.integrations.apple_app_clips.bundle_id') && request()->routeIs('public.business', 'public.tag', 'join.show'))
        @php
            $clipParts = array_filter([
                config('taploop.integrations.apple_app_clips.ios_app_id') ? 'app-id=' . config('taploop.integrations.apple_app_clips.ios_app_id') : null,
                'app-clip-bundle-id=' . config('taploop.integrations.apple_app_clips.bundle_id'),
                (config('taploop.integrations.apple_app_clips.display_card', true)) ? 'app-clip-display=card' : null,
            ]);
        @endphp
        <meta name="apple-itunes-app" content="{{ implode(', ', $clipParts) }}">
    @endif
    <title>@yield('title', 'TapLoop — NFC & QR Digital Customer Experience')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,600&family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="@yield('body_class', 'min-h-full bg-[#F8F5EF] text-[#292420]') antialiased selection:bg-[#B66A4B]/20 selection:text-[#292420]">
    {{-- Global Toast Notification Center --}}
    <div
        x-data="{
            toasts: [],
            push(message, type = 'success') {
                const id = Date.now() + Math.random();
                this.toasts.push({ id, message, type });
                setTimeout(() => { this.toasts = this.toasts.filter(t => t.id !== id); }, 5000);
            }
        }"
        x-init="
            @if (session('success')) push(@js(session('success')), 'success'); @endif
            @if (session('error')) push(@js(session('error')), 'error'); @endif
        "
        @taploop-toast.window="push($event.detail.message, $event.detail.type || 'success')"
        class="no-print tl-toast-safe fixed z-50 flex w-[calc(100%-2rem)] max-w-sm flex-col gap-2"
    >
        <template x-for="toast in toasts" :key="toast.id">
            <div
                x-transition
                :class="toast.type === 'error' ? 'border-rose-200 bg-white/95 text-rose-900' : 'border-emerald-200 bg-white/95 text-stone-800'"
                class="flex items-start gap-3 rounded-2xl border p-4 shadow-xl shadow-stone-900/10 backdrop-blur"
            >
                <span :class="toast.type === 'error' ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600'"
                      class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-xl text-xs font-bold">
                    <span x-text="toast.type === 'error' ? '!' : '✓'"></span>
                </span>
                <p class="flex-1 text-sm font-medium" x-text="toast.message"></p>
                <button type="button" @click="toasts = toasts.filter(t => t.id !== toast.id)" class="text-stone-400 hover:text-stone-600" aria-label="Dismiss">✕</button>
            </div>
        </template>
    </div>

    @yield('body')
    @stack('scripts')
</body>
</html>
