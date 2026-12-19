<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $theme['hero_bg'] }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>{{ $tenant->name }} — {{ $theme['name'] }} Preview</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,600;12..96,700;12..96,800&family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,600&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,600;0,9..144,700;1,9..144,600&family=JetBrains+Mono:wght@500;600&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .font-dp-fraunces { font-family: 'Fraunces', Georgia, serif; }
        .font-dp-playfair { font-family: 'Playfair Display', Georgia, serif; }
        .font-dp-cormorant { font-family: 'Cormorant Garamond', Georgia, serif; }
        .font-dp-bricolage { font-family: 'Bricolage Grotesque', system-ui, sans-serif; }
        @keyframes dpRise {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .dp-rise { animation: dpRise 0.35s cubic-bezier(0.22, 1, 0.36, 1) both; }
        .dp-rise-d1 { animation: dpRise 0.38s cubic-bezier(0.22, 1, 0.36, 1) 0.06s both; }
        .dp-rise-d2 { animation: dpRise 0.38s cubic-bezier(0.22, 1, 0.36, 1) 0.12s both; }
        @media (prefers-reduced-motion: reduce) {
            .dp-rise, .dp-rise-d1, .dp-rise-d2 { animation: none !important; }
        }
    </style>
</head>
@php
    $fontClass = match($theme['font']) {
        'fraunces' => 'font-dp-fraunces',
        'cormorant' => 'font-dp-cormorant',
        'bricolage' => 'font-dp-bricolage',
        default => 'font-dp-playfair',
    };
@endphp
<body
    class="min-h-full antialiased"
    style="
        --dp-hero-bg: {{ $theme['hero_bg'] }};
        --dp-hero-fg: {{ $theme['hero_fg'] }};
        --dp-hero-muted: {{ $theme['hero_muted'] }};
        --dp-surface: {{ $theme['surface'] }};
        --dp-surface-alt: {{ $theme['surface_alt'] }};
        --dp-ink: {{ $theme['ink'] }};
        --dp-muted: {{ $theme['muted'] }};
        --dp-accent: {{ $theme['accent'] }};
        --dp-border: {{ $theme['border'] }};
        background-color: {{ $theme['surface'] }};
        color: {{ $theme['ink'] }};
    "
>
    <div
        x-data="{
            screen: @js($initialScreen ?? 'home'),
            menuQuery: '',
            activeCat: 'all',
            open(name) {
                this.screen = name;
                window.scrollTo({ top: 0, behavior: 'smooth' });
                this.$nextTick(() => window.refreshLucideIcons && window.refreshLucideIcons());
            },
            back() {
                this.screen = 'home';
                window.scrollTo({ top: 0, behavior: 'smooth' });
                this.$nextTick(() => window.refreshLucideIcons && window.refreshLucideIcons());
            }
        }"
        class="tl-dvh-shell tl-safe-bottom mx-auto w-full max-w-[440px] overflow-x-clip md:border-x md:border-black/10"
        style="background-color: var(--dp-surface); color: var(--dp-ink);"
    >
        @yield('home')
        @include('dev.design-preview.subscreens', ['fontClass' => $fontClass])
    </div>
</body>
</html>
