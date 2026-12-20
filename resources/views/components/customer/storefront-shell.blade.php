@props([
    'tenant',
    'branch' => null,
    'tag' => null,
    'config' => [],
    'industryConfig' => [],
    'program' => null,
    'categories' => collect(),
    'offers' => collect(),
    'branches' => collect(),
    'customerCard' => null,
    'cardQrUri' => null,
    'voucherQrUris' => [],
    'verifiedStay' => null,
    'joinToken' => null,
    'isDraftPreview' => false,
    'isPreview' => false,
    'activeLang' => 'en',
])
@php
    $palette = $tenant->derivePalette($config);
    $primaryHex = $palette['primary'];
    $accentHex = $palette['accent'];
    $primaryTextHex = $palette['primary_fg'];
    $canvasHex = $palette['canvas'];
    $surfaceHex = $palette['surface'];
    $borderHex = $palette['border'];
    $typography = $config['typography'] ?? 'playfair';
    $themePreset = \App\Models\Tenant::resolveThemeKey($config['theme_preset'] ?? 'boutique_luxury');
    $themePresetsMap = collect(\App\Models\Tenant::themePresets())->map(fn ($p) => [
        'canvas' => $p['canvas'],
        'surface' => $p['surface'],
        'border' => $p['border'],
        'primary_color' => $p['primary_color'],
        'accent_color' => $p['accent_color'],
    ])->all();
    $isHotel = $tenant->isHotel();
    $socials = collect($tenant->socialLinksList())->pluck('url', 'platform')->all();
    $hotelGallery = is_array($tenant->hotel_gallery ?? null) ? array_values(array_filter($tenant->hotel_gallery)) : [];

    $initialShowCover = (bool) ($config['show_cover'] ?? true);
    $initialShowHotel = (bool) ($config['show_hotel_services'] ?? $isHotel);
    $initialShowLoyalty = (bool) ($config['show_loyalty'] ?? true);
    $initialShowMenu = (bool) ($config['show_menu'] ?? true);
    $initialShowWifi = (bool) ($config['show_wifi'] ?? true);
    $initialShowGoogle = (bool) ($config['show_google_review'] ?? true);
    $initialShowFeedback = (bool) ($config['show_feedback'] ?? true);
    $initialShowSocials = (bool) ($config['show_socials'] ?? true);
    $initialShowOffers = (bool) ($config['show_offers'] ?? true);

    $locationLabel = $tag?->location_label ?: $branch?->name;
    $shortDesc = $config['welcome_message'] ?? $tenant->tagline ?? $tenant->description;
    $feedbackSubmitted = session('success') && str_contains(strtolower((string) session('success')), 'feedback');
    $hotelActionFlash = ($verifiedStay !== null && (session('success') || $errors->any())) || $errors->has('room_number') || $errors->has('stay_access_code');
    $authErrorFlash = $errors->has('phone') || $errors->has('code') || $errors->has('name') || $errors->has('email');

    $defaultScreen = 'home';
    if (! $isPreview) {
        $reqScreen = request()->query('screen');
        if (in_array($reqScreen, ['rewards', 'menu', 'wifi', 'feedback', 'hotel'], true)) {
            $defaultScreen = $reqScreen;
        } elseif ($hotelActionFlash && $isHotel) {
            $defaultScreen = 'hotel';
        } elseif ($authErrorFlash) {
            $defaultScreen = 'rewards';
        } elseif ($feedbackSubmitted) {
            $defaultScreen = 'feedback';
        }
    }

    $customerName = auth()->check() ? auth()->user()->name : 'Guest Member';
@endphp

<div
    x-data="{
        isPreview: @js((bool) $isPreview),
        slug: @js($tenant->slug),
        screen: @js($defaultScreen),
        navDir: 'forward',
        launchVisible: false,
        menuTracked: false,
        menuQuery: '',
        activeCategory: 'all',
        activeItem: null,
        selectedVariationIdx: 0,
        activeGalleryPhoto: null,
        themePresetsMap: @js($themePresetsMap),
        themeKey() {
            const raw = (this.isPreview && typeof themePreset !== 'undefined') ? themePreset : @js($themePreset);
            const legacy = { artisan_coffee: 'espresso_artisan', modern_bistro: 'contemporary_cafe', boutique_hotel: 'hotel_signature', contemporary_luxe: 'boutique_luxury' };
            return legacy[raw] || (this.themePresetsMap[raw] ? raw : 'boutique_luxury');
        },
        activeCanvas() {
            return (this.themePresetsMap[this.themeKey()] || {}).canvas || @js($canvasHex);
        },
        activeSurface() {
            return (this.themePresetsMap[this.themeKey()] || {}).surface || @js($surfaceHex);
        },
        activeBorder() {
            return (this.themePresetsMap[this.themeKey()] || {}).border || @js($borderHex);
        },
        openMenuItem(item) {
            this.selectedVariationIdx = 0;
            this.activeItem = item;
            if (item && item.id) {
                this.trackItemClick(item.id);
            }
            this.$nextTick(() => window.refreshLucideIcons && window.refreshLucideIcons());
        },
        contrastText(hex) {
            const c = String(hex || '#292420').replace('#', '');
            if (c.length !== 6) return '#FFFDF9';
            const r = parseInt(c.slice(0, 2), 16) / 255;
            const g = parseInt(c.slice(2, 4), 16) / 255;
            const b = parseInt(c.slice(4, 6), 16) / 255;
            const lum = 0.2126 * r + 0.7152 * g + 0.0722 * b;
            return lum > 0.62 ? '#292420' : '#FFFDF9';
        },
        normalizeSocial(type, val) {
            const v = String(val || '').trim();
            if (!v) return '';
            if (type === 'whatsapp' && !v.startsWith('http://') && !v.startsWith('https://')) {
                const digits = v.replace(/\D+/g, '');
                return digits ? 'https://wa.me/' + digits : '';
            }
            return v;
        },
        titleFontClass() {
            const t = (this.isPreview && typeof typography !== 'undefined') ? typography : @js($typography);
            if (t === 'cormorant') return 'font-editorial-cormorant';
            if (t === 'dm_sans') return 'font-editorial-dm_sans';
            return 'font-editorial-playfair';
        },
        init() {
            if (!this.isPreview) {
                const hash = window.location.hash.replace('#', '');
                if (['rewards', 'menu', 'wifi', 'feedback', 'hotel'].includes(hash)) {
                    this.screen = hash;
                }
                if (this.screen === 'home') {
                    const isAppMode = window.matchMedia('(display-mode: standalone)').matches ||
                        window.navigator.standalone === true ||
                        new URLSearchParams(window.location.search).get('source') === 'pwa';
                    try {
                        if (isAppMode) {
                            sessionStorage.setItem('taploop_launch_' + this.slug, '1');
                        } else {
                            const seen = sessionStorage.getItem('taploop_launch_' + this.slug);
                            if (!seen) this.launchVisible = true;
                        }
                    } catch (e) {}
                }
            }
            this.$nextTick(() => window.refreshLucideIcons && window.refreshLucideIcons());
        },
        dismissLaunch() {
            this.launchVisible = false;
            if (!this.isPreview) {
                try { sessionStorage.setItem('taploop_launch_' + this.slug, '1'); } catch (e) {}
            } else if (typeof previewTab !== 'undefined') {
                previewTab = 'home';
            }
        },
        openScreen(name) {
            this.launchVisible = false;
            this.navDir = 'forward';
            this.screen = name;
            if (!this.isPreview) {
                try {
                    sessionStorage.setItem('taploop_launch_' + this.slug, '1');
                    history.pushState({ tlScreen: name }, '', '#' + name);
                } catch (e) {}
                if (name === 'menu' && !this.menuTracked) {
                    this.menuTracked = true;
                    fetch(@js(route('public.menu_event', $tenant->slug)), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) },
                        body: JSON.stringify({ event_type: 'menu_view' })
                    }).catch(() => {});
                }
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
            this.$nextTick(() => window.refreshLucideIcons && window.refreshLucideIcons());
        },
        goHome() {
            this.navDir = 'back';
            if (!this.isPreview && window.history.state && window.history.state.tlScreen) {
                window.history.back();
                return;
            }
            this.screen = 'home';
            if (!this.isPreview) {
                try {
                    history.replaceState({ tlScreen: 'home' }, '', window.location.pathname + window.location.search);
                } catch (e) {}
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },
        handlePopState(e) {
            if (this.isPreview) return;
            const next = e.state && e.state.tlScreen ? e.state.tlScreen : 'home';
            this.navDir = next === 'home' ? 'back' : 'forward';
            this.screen = next;
            this.$nextTick(() => window.refreshLucideIcons && window.refreshLucideIcons());
        },
        trackItemClick(itemId) {
            if (this.isPreview) return;
            fetch(@js(route('public.menu_event', $tenant->slug)), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) },
                body: JSON.stringify({ event_type: 'item_click', menu_item_id: itemId })
            }).catch(() => {});
        }
    }"
    @popstate.window="handlePopState($event)"
    @if ($isPreview)
        x-effect="if (typeof previewTab !== 'undefined') { launchVisible = (previewTab === 'launch'); if (previewTab !== 'launch') screen = previewTab; }"
    @endif
    :data-theme="themeKey()"
    data-theme="{{ $themePreset }}"
    :style="{
        backgroundColor: activeCanvas(),
        '--tl-sf-canvas': activeCanvas(),
        '--tl-sf-surface': activeSurface(),
        '--tl-sf-border': activeBorder()
    }"
    class="relative {{ $isPreview ? 'min-h-full' : 'tl-dvh-shell' }} text-[#292420]"
>
    @if ($isDraftPreview)
        <div class="tl-safe-top bg-[#C1A580] px-4 py-1.5 text-center text-[11px] font-bold tracking-wide text-[#292420]">
            DRAFT PREVIEW — Not yet published to customers
        </div>
    @endif

    {{-- ================================================================
         SCREEN 1: EDITORIAL OPENING EXPERIENCE (Warm Split Welcome Card)
         ================================================================ --}}
    <div
        x-show="launchVisible"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-label="{{ $tenant->name }} Welcome"
        class="{{ $isPreview ? 'absolute inset-0 z-30' : 'fixed inset-0 z-50 pt-[max(1rem,env(safe-area-inset-top))] pb-[max(1rem,env(safe-area-inset-bottom))]' }} flex items-center justify-center bg-[#292420]/35 px-4 backdrop-blur-[3px]"
    >
        <div class="tl-sheet-enter relative max-h-[92dvh] w-full max-w-[390px] overflow-y-auto overflow-x-hidden rounded-[22px] border border-[#E8E1D8] bg-[#F8F5EF] shadow-2xl">
            <button
                type="button"
                @click="dismissLaunch()"
                class="absolute top-3.5 right-3.5 z-10 flex h-8 w-8 items-center justify-center rounded-full bg-[#FFFDF9]/90 text-[#292420] shadow-xs backdrop-blur transition hover:bg-white"
                aria-label="Close welcome screen"
            >
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>

            {{-- Editorial Top Photograph --}}
            <div class="relative h-[220px] w-full overflow-hidden bg-[#292420]">
                @if ($tenant->cover_image_url)
                    <img src="{{ $tenant->cover_image_url }}" alt="{{ $tenant->name }}" class="h-full w-full object-cover">
                    <div class="absolute inset-x-0 bottom-0 h-14 bg-gradient-to-t from-[#292420]/30 to-transparent"></div>
                @else
                    <div
                        class="h-full w-full"
                        :style="{ backgroundColor: isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex) }"
                    ></div>
                @endif
            </div>

            {{-- Logo Crest on Warm Ivory Horizon --}}
            <div class="relative px-6 pb-7 text-center">
                <div class="-mt-8 flex justify-center">
                    @if ($tenant->logo_url)
                        <img src="{{ $tenant->logo_url }}" alt="{{ $tenant->name }}" class="h-16 w-16 rounded-[16px] border-[3px] border-[#F8F5EF] bg-[#FFFDF9] object-cover shadow-sm">
                    @else
                        <div
                            class="flex h-16 w-16 items-center justify-center rounded-[16px] border-[3px] border-[#F8F5EF] text-[22px] font-bold shadow-sm"
                            :style="{
                                backgroundColor: isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex),
                                color: isPreview && typeof primaryColor !== 'undefined' ? contrastText(primaryColor) : @js($primaryTextHex)
                            }"
                        >
                            {{ strtoupper(substr($tenant->name, 0, 1)) }}
                        </div>
                    @endif
                </div>

                <p class="mt-3 text-[10.5px] font-semibold uppercase tracking-[0.18em] text-[#786E65]">
                    {{ $tenant->categoryLabel() }}
                </p>
                <h2
                    class="mt-1.5 text-[27px] font-semibold leading-tight tracking-[-0.015em] text-[#292420]"
                    :class="titleFontClass()"
                    x-text="isPreview && typeof name !== 'undefined' ? name : @js($tenant->name)"
                >{{ $tenant->name }}</h2>

                <p class="mx-auto mt-2.5 max-w-[280px] text-[13.5px] leading-relaxed text-[#786E65]">
                    @if ($isHotel)
                        Explore guest services, in-room dining, Wi-Fi and concierge assistance.
                    @else
                        Discover our curated menu, loyalty card, guest Wi-Fi and hospitality care.
                    @endif
                </p>

                <div class="mt-6 space-y-2">
                    <button
                        type="button"
                        @click="dismissLaunch()"
                        :style="{
                            backgroundColor: isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex),
                            color: isPreview && typeof primaryColor !== 'undefined' ? contrastText(primaryColor) : @js($primaryTextHex)
                        }"
                        class="flex h-12 w-full items-center justify-center gap-2 rounded-[13px] text-[14px] font-semibold shadow-xs transition active:scale-[0.985]"
                    >
                        <span>Open Experience</span>
                        <i data-lucide="arrow-right" class="h-4 w-4"></i>
                    </button>
                    <button
                        type="button"
                        @click="dismissLaunch()"
                        class="inline-block py-1.5 text-[12px] font-medium text-[#786E65] transition hover:text-[#292420]"
                    >
                        Skip for now
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ================================================================
         SCREEN 2: EDITORIAL CUSTOMER HOME (Full-Viewport 100dvh Layout)
         ================================================================ --}}
    <div
        x-show="screen === 'home'"
        :class="navDir === 'back' ? 'tl-screen-back' : 'tl-screen-enter'"
        class="{{ $isPreview ? 'pb-7' : 'tl-dvh-shell tl-safe-bottom flex flex-col justify-between' }}"
    >
        <div>
        {{-- Edge-to-Edge Business Cover Photograph (Theme-composed header) --}}
        @if ($tenant->cover_image_url)
            <div
                x-show="isPreview && typeof showCover !== 'undefined' ? showCover : @js($initialShowCover)"
                style="height: clamp(134px, calc(20dvh + env(safe-area-inset-top, 0px)), 178px);"
                :class="{
                    'rounded-b-[24px] mx-0 shadow-xs': themeKey() === 'contemporary_cafe',
                    'border-b-[3px]': themeKey() === 'hotel_signature'
                }"
                :style="themeKey() === 'hotel_signature' ? { borderColor: isPreview && typeof accentColor !== 'undefined' ? accentColor : @js($accentHex) } : {}"
                class="relative w-full overflow-hidden bg-[#E8E1D8]"
            >
                <img
                    src="{{ $tenant->cover_image_url }}"
                    alt="{{ $tenant->name }}"
                    class="h-full w-full object-cover"
                >
                <div
                    x-show="themeKey() === 'espresso_artisan' || themeKey() === 'hotel_signature'"
                    class="pointer-events-none absolute inset-x-0 bottom-0 h-12 bg-gradient-to-t from-black/30 to-transparent"
                ></div>
            </div>
        @else
            <div
                x-show="isPreview && typeof showCover !== 'undefined' ? showCover : @js($initialShowCover)"
                style="height: calc(108px + env(safe-area-inset-top, 0px));"
                :class="{ 'rounded-b-[24px]': themeKey() === 'contemporary_cafe' }"
                class="w-full"
                :style="{ backgroundColor: isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex) }"
            ></div>
        @endif

        {{-- Architectural Logo Crest + Editorial Business Identity --}}
        <div class="relative z-10 px-5">
            <div class="flex items-end justify-between gap-3" :class="(isPreview && typeof showCover !== 'undefined' ? showCover : @js($initialShowCover)) ? '-mt-7' : 'tl-safe-top pt-5'">
                @if ($tenant->logo_url)
                    <img
                        src="{{ $tenant->logo_url }}"
                        alt="{{ $tenant->name }} logo"
                        :class="themeKey() === 'espresso_artisan' ? 'rounded-full ring-2 ring-[#C58A43]/40' : 'rounded-[14px]'"
                        :style="{ borderColor: activeCanvas() }"
                        class="h-[56px] w-[56px] shrink-0 border-[3px] bg-[#FFFDF9] object-cover shadow-xs"
                    >
                @else
                    <div
                        class="flex h-[56px] w-[56px] shrink-0 items-center justify-center border-[3px] text-[20px] font-semibold shadow-xs"
                        :class="[titleFontClass(), themeKey() === 'espresso_artisan' ? 'rounded-full' : 'rounded-[14px]']"
                        :style="{
                            borderColor: activeCanvas(),
                            backgroundColor: isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex),
                            color: isPreview && typeof primaryColor !== 'undefined' ? contrastText(primaryColor) : @js($primaryTextHex)
                        }"
                    >
                        {{ strtoupper(substr($tenant->name, 0, 1)) }}
                    </div>
                @endif

                @if (! $isPreview)
                    <div class="mb-0.5 inline-flex shrink-0 items-center rounded-[9px] border border-[#E8E1D8] bg-[#FFFDF9] p-0.5">
                        @foreach (['en' => 'EN', 'hi' => 'हिं', 'mr' => 'मर'] as $code => $lbl)
                            <a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}"
                               class="rounded-[7px] px-2 py-0.5 text-[10px] font-semibold transition {{ $activeLang === $code ? 'bg-[#17221D] text-white' : 'text-[#66736D] hover:text-[#17221D]' }}">
                                {{ $lbl }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="mt-3" :class="themeKey() === 'hotel_signature' ? 'border-l-2 pl-3' : ''" :style="themeKey() === 'hotel_signature' ? { borderColor: isPreview && typeof accentColor !== 'undefined' ? accentColor : @js($accentHex) } : {}">
                <h1
                    class="text-[24px] font-semibold leading-[1.16] tracking-[-0.015em] text-[#292420]"
                    :class="titleFontClass()"
                    x-text="isPreview && typeof name !== 'undefined' ? name : @js($tenant->name)"
                >{{ $tenant->name }}</h1>
                <p class="mt-1 text-[12px] font-medium text-[#786E65]">
                    @if ($locationLabel)
                        {{ $locationLabel }} &middot; {{ $tenant->categoryLabel() }}
                    @else
                        {{ $tenant->categoryLabel() }}
                    @endif
                </p>

                @if ($shortDesc || $isPreview)
                    <p
                        x-show="(isPreview && typeof welcomeMessage !== 'undefined') ? Boolean(welcomeMessage) : @js((bool) $shortDesc)"
                        x-text="isPreview && typeof welcomeMessage !== 'undefined' ? welcomeMessage : @js($shortDesc ?? '')"
                        class="mt-2 line-clamp-2 text-[13.5px] leading-relaxed text-[#786E65]"
                    >{{ $shortDesc }}</p>
                @endif
            </div>

            {{-- Cohesive Tactile 4-Row Action Ledger --}}
            <div class="mt-3.5 overflow-hidden rounded-[16px] border border-[#E8E1D8] bg-[#FFFDF9] divide-y divide-[#E8E1D8]/80">
                @if ($isHotel)
                    <button
                        type="button"
                        x-show="isPreview && typeof showHotelServices !== 'undefined' ? showHotelServices : @js($initialShowHotel)"
                        @click="openScreen('hotel')"
                        class="flex h-[54px] w-full items-center gap-3.5 px-4 text-left transition hover:bg-[#F8F5EF]/70 active:scale-[0.992]"
                    >
                        <span
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px]"
                            :style="{
                                backgroundColor: (isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex)) + '12',
                                color: isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex)
                            }"
                        >
                            <i data-lucide="concierge-bell" class="h-[18px] w-[18px]"></i>
                        </span>
                        <span class="flex-1 text-[15px] font-medium text-[#292420]">Hotel Services</span>
                        <i data-lucide="chevron-right" class="h-4 w-4 shrink-0 text-[#786E65]/75"></i>
                    </button>

                    <button
                        type="button"
                        x-show="isPreview && typeof showMenu !== 'undefined' ? showMenu : @js($initialShowMenu)"
                        @click="openScreen('menu')"
                        class="flex h-[54px] w-full items-center gap-3.5 px-4 text-left transition hover:bg-[#F8F5EF]/70 active:scale-[0.992]"
                    >
                        <span
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px]"
                            :style="{
                                backgroundColor: (isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex)) + '12',
                                color: isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex)
                            }"
                        >
                            <i data-lucide="utensils" class="h-[18px] w-[18px]"></i>
                        </span>
                        <span class="flex-1 text-[15px] font-medium text-[#292420]">Room Service &amp; Dining</span>
                        <i data-lucide="chevron-right" class="h-4 w-4 shrink-0 text-[#786E65]/75"></i>
                    </button>
                @else
                    <button
                        type="button"
                        x-show="isPreview && typeof showLoyalty !== 'undefined' ? showLoyalty : @js($initialShowLoyalty && ($program !== null || $isDraftPreview))"
                        @click="openScreen('rewards')"
                        class="flex h-[54px] w-full items-center gap-3.5 px-4 text-left transition hover:bg-[#F8F5EF]/70 active:scale-[0.992]"
                    >
                        <span
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px]"
                            :style="{
                                backgroundColor: (isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex)) + '12',
                                color: isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex)
                            }"
                        >
                            <i data-lucide="award" class="h-[18px] w-[18px]"></i>
                        </span>
                        <span class="flex-1 text-[15px] font-medium text-[#292420]">Earn Rewards</span>
                        <i data-lucide="chevron-right" class="h-4 w-4 shrink-0 text-[#786E65]/75"></i>
                    </button>

                    <button
                        type="button"
                        x-show="isPreview && typeof showMenu !== 'undefined' ? showMenu : @js($initialShowMenu && ($categories->isNotEmpty() || $isDraftPreview))"
                        @click="openScreen('menu')"
                        class="flex h-[54px] w-full items-center gap-3.5 px-4 text-left transition hover:bg-[#F8F5EF]/70 active:scale-[0.992]"
                    >
                        <span
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px]"
                            :style="{
                                backgroundColor: (isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex)) + '12',
                                color: isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex)
                            }"
                        >
                            <i data-lucide="utensils" class="h-[18px] w-[18px]"></i>
                        </span>
                        <span class="flex-1 text-[15px] font-medium text-[#292420]">View Menu</span>
                        <i data-lucide="chevron-right" class="h-4 w-4 shrink-0 text-[#786E65]/75"></i>
                    </button>
                @endif

                <button
                    type="button"
                    x-show="isPreview && typeof showWifi !== 'undefined' ? (showWifi && Boolean(wifiSsid)) : @js($initialShowWifi && !empty($tenant->wifi_ssid))"
                    @click="openScreen('wifi')"
                    class="flex h-[54px] w-full items-center gap-3.5 px-4 text-left transition hover:bg-[#F8F5EF]/70 active:scale-[0.992]"
                >
                    <span
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px]"
                        :style="{
                            backgroundColor: (isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex)) + '12',
                            color: isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex)
                        }"
                    >
                        <i data-lucide="wifi" class="h-[18px] w-[18px]"></i>
                    </span>
                    <span class="flex-1 text-[15px] font-medium text-[#292420]">Guest Wi-Fi</span>
                    <i data-lucide="chevron-right" class="h-4 w-4 shrink-0 text-[#786E65]/75"></i>
                </button>

                <button
                    type="button"
                    x-show="isPreview && typeof showFeedback !== 'undefined' ? showFeedback : @js($initialShowFeedback)"
                    @click="openScreen('feedback')"
                    class="flex h-[54px] w-full items-center gap-3.5 px-4 text-left transition hover:bg-[#F8F5EF]/70 active:scale-[0.992]"
                >
                    <span
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px]"
                        :style="{
                            backgroundColor: (isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex)) + '12',
                            color: isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex)
                        }"
                    >
                        <i data-lucide="message-square" class="h-[18px] w-[18px]"></i>
                    </span>
                    <span class="flex-1 text-[15px] font-medium text-[#292420]">{{ $isHotel ? 'Guest Feedback' : 'Share Feedback' }}</span>
                    <i data-lucide="chevron-right" class="h-4 w-4 shrink-0 text-[#786E65]/75"></i>
                </button>
            </div>

            {{-- Compact Independent Google Review Action --}}
            <a
                x-show="isPreview && typeof showGoogleReview !== 'undefined' ? (showGoogleReview && Boolean(googleReviewUrl)) : @js($initialShowGoogle && !empty($tenant->google_review_url))"
                :href="isPreview && typeof googleReviewUrl !== 'undefined' ? (googleReviewUrl || '#') : @js($tenant->google_review_url ?? '#')"
                target="_blank"
                rel="noopener noreferrer"
                class="mt-2.5 flex h-[48px] items-center justify-between rounded-[14px] border border-[#E8E1D8] bg-[#FFFDF9] px-4 transition hover:bg-[#F8F5EF]/70 active:scale-[0.992]"
            >
                <span class="flex items-center gap-3">
                    <svg viewBox="0 0 24 24" class="h-[17px] w-[17px] shrink-0" aria-hidden="true">
                        <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                        <path fill="#34A853" d="M12 24c3.3 0 6.08-1.09 8.11-2.96l-3.88-3.05c-1.09.73-2.5 1.16-4.23 1.16-3.25 0-6.01-2.19-7-5.14H1.01v3.14C3.03 21.17 7.21 24 12 24Z"/>
                        <path fill="#FBBC05" d="M5 14.01c-.25-.73-.39-1.52-.39-2.33s.14-1.6.39-2.33V6.21H1.01C.37 7.49 0 8.95 0 11.68s.37 4.19 1.01 5.47l3.99-3.14Z"/>
                        <path fill="#EA4335" d="M12 4.75c1.79 0 3.4.61 4.67 1.82l3.49-3.49C18.07 1.19 15.29 0 12 0 7.21 0 3.03 2.83 1.01 6.21l3.99 3.14c.99-2.95 3.75-4.6 7-4.6Z"/>
                    </svg>
                    <span class="text-[14px] font-medium text-[#292420]">Review us on Google</span>
                </span>
                <i data-lucide="arrow-up-right" class="h-4 w-4 shrink-0 text-[#786E65]"></i>
            </a>

            {{-- Social Brand Links (Configured platforms only) --}}
            <div
                x-show="isPreview && typeof showSocials !== 'undefined' ? (showSocials && (Boolean(socialInstagram) || Boolean(socialFacebook) || Boolean(socialYoutube) || Boolean(socialWhatsapp) || Boolean(socialWebsite))) : @js($initialShowSocials && !empty($socials))"
                class="mt-4 flex flex-wrap items-center justify-center gap-2.5"
            >
                <a
                    x-show="isPreview && typeof socialInstagram !== 'undefined' ? Boolean(socialInstagram) : @js(isset($socials['instagram']))"
                    :href="isPreview && typeof socialInstagram !== 'undefined' ? socialInstagram : @js($socials['instagram'] ?? '#')"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Instagram"
                    class="flex h-10 w-10 items-center justify-center rounded-[11px] border border-[#E8E1D8] bg-[#FFFDF9] text-[#292420] transition hover:border-[#C1A580]"
                >
                    <svg viewBox="0 0 24 24" class="h-[17px] w-[17px]" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="20" height="20" x="2" y="2" rx="5" ry="5"/>
                        <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/>
                        <line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/>
                    </svg>
                </a>

                <a
                    x-show="isPreview && typeof socialFacebook !== 'undefined' ? Boolean(socialFacebook) : @js(isset($socials['facebook']))"
                    :href="isPreview && typeof socialFacebook !== 'undefined' ? socialFacebook : @js($socials['facebook'] ?? '#')"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Facebook"
                    class="flex h-10 w-10 items-center justify-center rounded-[11px] border border-[#E8E1D8] bg-[#FFFDF9] text-[#1877F2] transition hover:border-[#C1A580]"
                >
                    <svg viewBox="0 0 24 24" class="h-[17px] w-[17px] fill-current" aria-hidden="true">
                        <path d="M22.675 0H1.325C.593 0 0 .593 0 1.325v21.351C0 23.407.593 24 1.325 24H12.82v-9.294H9.692v-3.622h3.128V8.413c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.463.099 2.795.143v3.24l-1.918.001c-1.504 0-1.795.715-1.795 1.763v2.313h3.587l-.467 3.622h-3.12V24h6.116c.73 0 1.323-.593 1.323-1.325V1.325C24 .593 23.407 0 22.675 0z"/>
                    </svg>
                </a>

                <a
                    x-show="isPreview && typeof socialYoutube !== 'undefined' ? Boolean(socialYoutube) : @js(isset($socials['youtube']))"
                    :href="isPreview && typeof socialYoutube !== 'undefined' ? socialYoutube : @js($socials['youtube'] ?? '#')"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="YouTube"
                    class="flex h-10 w-10 items-center justify-center rounded-[11px] border border-[#E8E1D8] bg-[#FFFDF9] text-[#FF0000] transition hover:border-[#C1A580]"
                >
                    <svg viewBox="0 0 24 24" class="h-[17px] w-[17px] fill-current" aria-hidden="true">
                        <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
                    </svg>
                </a>

                <a
                    x-show="isPreview && typeof socialWhatsapp !== 'undefined' ? Boolean(normalizeSocial('whatsapp', socialWhatsapp)) : @js(isset($socials['whatsapp']))"
                    :href="isPreview && typeof socialWhatsapp !== 'undefined' ? normalizeSocial('whatsapp', socialWhatsapp) : @js($socials['whatsapp'] ?? '#')"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="WhatsApp"
                    class="flex h-10 w-10 items-center justify-center rounded-[11px] border border-[#E8E1D8] bg-[#FFFDF9] text-[#25D366] transition hover:border-[#C1A580]"
                >
                    <svg viewBox="0 0 24 24" class="h-[17px] w-[17px] fill-current" aria-hidden="true">
                        <path d="M12.031 0C5.397 0 .006 5.392.006 12.025c0 2.12.554 4.19 1.606 6.013L0 24l6.103-1.6a11.98 11.98 0 0 0 5.928 1.518h.005c6.633 0 12.024-5.392 12.024-12.025C24.06 5.392 18.664 0 12.031 0zm6.988 17.07c-.296.834-1.719 1.594-2.387 1.691-.623.091-1.414.13-2.28-.143-.525-.167-1.198-.39-2.062-.763-3.627-1.565-5.995-5.21-6.176-5.451-.18-.241-1.474-1.96-1.474-3.739 0-1.778.932-2.653 1.263-3.014.331-.362.723-.452.964-.452.241 0 .482.002.693.013.222.011.52-.084.814.622.296.716 1.008 2.463 1.097 2.644.089.18.149.391.03.631-.12.241-.18.391-.361.602-.18.21-.38.47-.542.631-.181.181-.37.377-.159.739.21.362.936 1.545 2.011 2.502 1.382 1.23 2.548 1.613 2.91 1.793.362.181.573.151.784-.09.211-.242.904-1.055 1.145-1.417.24-.361.482-.301.813-.181.331.12 2.106.993 2.467 1.174.362.181.603.271.693.422.09.151.09.874-.206 1.708z"/>
                    </svg>
                </a>

                <a
                    x-show="isPreview && typeof socialWebsite !== 'undefined' ? Boolean(socialWebsite) : @js(isset($socials['website']))"
                    :href="isPreview && typeof socialWebsite !== 'undefined' ? socialWebsite : @js($socials['website'] ?? '#')"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Website"
                    class="flex h-10 w-10 items-center justify-center rounded-[11px] border border-[#E8E1D8] bg-[#FFFDF9] text-[#292420] transition hover:border-[#C1A580]"
                >
                    <i data-lucide="globe" class="h-[17px] w-[17px]"></i>
                </a>
            </div>

            @if (!empty($config['custom_links']) && ($config['show_socials'] ?? true))
                <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
                    @foreach ($config['custom_links'] as $cl)
                        <a href="{{ $cl['url'] }}" target="_blank" rel="noopener noreferrer" class="rounded-[10px] border border-[#E8E1D8] bg-[#FFFDF9] px-3 py-1.5 text-[12px] font-medium text-[#292420] transition hover:border-[#C1A580]">
                            {{ $cl['label'] }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
        </div>

        <div class="mt-3 px-5">
            @if (! $isPreview)
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <div
                        x-show="$store.pwa.shouldShowInstallPrompt()"
                        x-cloak
                        class="inline-flex items-center overflow-hidden rounded-[999px] border border-[#E8E1D8] bg-[#FFFDF9] text-[11px] font-medium text-[#292420]"
                    >
                        <button
                            type="button"
                            @click="$store.pwa.promptInstall()"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 transition hover:bg-[#F8F5EF]"
                        >
                            <i data-lucide="plus-square" class="h-3.5 w-3.5 text-[#B66A4B]"></i>
                            <span>Add to Home Screen</span>
                        </button>
                        <button
                            type="button"
                            @click="$store.pwa.dismissInstallPrompt()"
                            aria-label="Dismiss install hint"
                            class="border-l border-[#E8E1D8] px-2 py-1.5 text-[#786E65] hover:text-[#292420]"
                        >
                            <i data-lucide="x" class="h-3 w-3"></i>
                        </button>
                    </div>

                    <button
                        type="button"
                        x-show="$store.pwa.fullscreenSupported"
                        x-cloak
                        @click="$store.pwa.toggleFullscreen()"
                        class="inline-flex items-center gap-1.5 rounded-[999px] border border-[#E8E1D8] bg-[#FFFDF9] px-3 py-1.5 text-[11px] font-medium text-[#786E65] transition hover:text-[#292420]"
                        :aria-label="$store.pwa.isFullscreen ? 'Exit Fullscreen' : 'Enter Fullscreen'"
                    >
                        <span x-show="!$store.pwa.isFullscreen"><i data-lucide="maximize-2" class="h-3 w-3"></i></span>
                        <span x-show="$store.pwa.isFullscreen" x-cloak><i data-lucide="minimize-2" class="h-3 w-3"></i></span>
                        <span x-text="$store.pwa.isFullscreen ? 'Exit Fullscreen' : 'Fullscreen'">Fullscreen</span>
                    </button>
                </div>
            @endif
            <p class="mt-2.5 text-center text-[11px] tracking-wide text-[#786E65]/80">
                Powered by TapLoop
            </p>
        </div>
    </div>

    {{-- ================================================================
         SCREEN 3A: COLLECTIBLE LOYALTY MEMBERSHIP CARD & REWARDS
         ================================================================ --}}
    <div
        x-show="screen === 'rewards'"
        x-cloak
        :class="navDir === 'back' ? 'tl-screen-back' : 'tl-screen-enter'"
        class="{{ $isPreview ? 'min-h-[540px] pb-8' : 'tl-safe-screen' }}"
    >
        <div class="tl-sticky-header sticky z-20 flex items-center justify-between border-b border-[#E8E1D8] bg-[#F8F5EF]/95 px-3 backdrop-blur">
            <button type="button" @click="goHome()" class="flex h-9 items-center gap-1.5 rounded-[10px] px-2 text-[13px] font-medium text-[#292420] transition hover:bg-[#FFFDF9]">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                <span>Back</span>
            </button>
            <span class="text-[16px] font-semibold text-[#292420]" :class="titleFontClass()">{{ __('taploop.rewards') }}</span>
            <div class="flex w-14 justify-end">
                @if (! $isPreview)
                    <button type="button" x-show="$store.pwa.fullscreenSupported" x-cloak @click="$store.pwa.toggleFullscreen()" class="flex h-8 w-8 items-center justify-center rounded-[9px] text-[#786E65] hover:bg-[#FFFDF9] hover:text-[#292420]" :aria-label="$store.pwa.isFullscreen ? 'Exit Fullscreen' : 'Enter Fullscreen'">
                        <span x-show="!$store.pwa.isFullscreen"><i data-lucide="maximize-2" class="h-3.5 w-3.5"></i></span>
                        <span x-show="$store.pwa.isFullscreen" x-cloak><i data-lucide="minimize-2" class="h-3.5 w-3.5"></i></span>
                    </button>
                @endif
            </div>
        </div>

        <div class="space-y-4 p-4">
            @if (($config['show_offers'] ?? true) && $offers->isNotEmpty())
                <div class="rounded-[14px] border border-[#C1A580]/45 bg-[#FFFDF9] p-4">
                    <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#B66A4B]">
                        {{ $offers->first()->badge_text ?: 'House Privilege' }}
                    </p>
                    <p class="mt-1 text-[14px] font-semibold text-[#292420]">{{ $offers->first()->title }}</p>
                    @if ($offers->first()->description)
                        <p class="mt-0.5 text-[12px] text-[#786E65]">{{ $offers->first()->description }}</p>
                    @endif
                </div>
            @endif

            @if ($program)
                @if ($customerCard)
                    @php
                        $initialVouchersJson = $customerCard->availableVouchers->map(fn ($v) => [
                            'id' => $v->id,
                            'voucher_code' => $v->voucher_code,
                            'reward_title' => $v->reward_title,
                            'qr_uri' => $voucherQrUris[$v->id] ?? null,
                        ])->values();
                        $initialTxJson = $customerCard->transactions->take(5)->map(fn ($tx) => [
                            'id' => $tx->id,
                            'note' => $tx->note ?: ucwords(str_replace('_', ' ', $tx->type)),
                            'stamps_delta' => $tx->stamps_delta,
                            'time_label' => $tx->created_at->format('d M, h:i A'),
                        ])->values();
                    @endphp
                    <div
                        x-data="{
                            liveStamps: @js($customerCard->current_stamps),
                            liveRequired: @js($customerCard->effectiveStampsRequired()),
                            liveRemaining: @js($customerCard->stampsRemaining()),
                            liveVouchers: @js($initialVouchersJson),
                            liveTxs: @js($initialTxJson),
                            newStampPulse: false,
                            pollTimer: null,
                            init() {
                                if (!@js((bool) $isPreview)) {
                                    this.pollTimer = setInterval(() => {
                                        if (!document.hidden && this.screen === 'rewards') {
                                            this.refreshLive();
                                        }
                                    }, 8000);
                                }
                            },
                            async refreshLive() {
                                try {
                                    const res = await fetch(@js(route('public.loyalty.live', $tenant->slug)), { headers: { 'Accept': 'application/json' } });
                                    if (!res.ok) return;
                                    const data = await res.json();
                                    if (!data.authenticated || !data.card) return;
                                    const gained = data.card.current_stamps > this.liveStamps || data.card.available_vouchers.length > this.liveVouchers.length;
                                    if (gained) {
                                        this.newStampPulse = true;
                                        setTimeout(() => { this.newStampPulse = false; }, 1200);
                                        window.dispatchEvent(new CustomEvent('taploop-toast', {
                                            detail: { message: 'Membership updated: ' + data.card.current_stamps + '/' + data.card.stamps_required, type: 'success' }
                                        }));
                                    }
                                    this.liveStamps = data.card.current_stamps;
                                    this.liveRequired = data.card.stamps_required;
                                    this.liveRemaining = data.card.stamps_remaining;
                                    this.liveVouchers = data.card.available_vouchers;
                                    this.liveTxs = data.card.transactions;
                                    this.$nextTick(() => window.refreshLucideIcons && window.refreshLucideIcons());
                                } catch (e) {}
                            }
                        }"
                        @visibilitychange.window="if (!document.hidden && screen === 'rewards') refreshLive()"
                        class="space-y-4"
                    >
                        {{-- Boutique Collectible Membership Card --}}
                        <div
                            class="relative overflow-hidden rounded-[18px] p-5 shadow-md"
                            :class="{ 'tl-reward-glow': liveVouchers.length > 0 }"
                            :style="{
                                backgroundColor: isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex),
                                color: isPreview && typeof primaryColor !== 'undefined' ? contrastText(primaryColor) : @js($primaryTextHex)
                            }"
                        >
                            {{-- Subtle Inner Champagne Frame --}}
                            <div class="pointer-events-none absolute inset-2.5 rounded-[12px] border border-[#C1A580]/30"></div>

                            <div class="relative flex items-start justify-between gap-2">
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-[0.16em] opacity-75">{{ $tenant->name }}</p>
                                    <h2 class="mt-0.5 text-[21px] font-semibold tracking-tight" :class="titleFontClass()">{{ $program->name }}</h2>
                                    <p class="mt-1 text-[12px] opacity-85">Member: <span class="font-semibold">{{ $customerName }}</span></p>
                                </div>
                                <div class="rounded-[10px] border border-[#C1A580]/40 bg-white/10 px-2.5 py-1 text-right">
                                    <span class="block font-mono text-[13px] font-bold" x-text="liveStamps + '/' + liveRequired"></span>
                                    <span class="block text-[9px] uppercase tracking-widest opacity-75">Stamps</span>
                                </div>
                            </div>

                            <div class="relative mt-4 grid grid-cols-4 gap-2">
                                <template x-for="slot in Array.from({ length: liveRequired }, (_, k) => k + 1)" :key="slot">
                                    <div
                                        :class="[
                                            slot <= liveStamps ? 'border-[#C1A580]/80 bg-white/20' : 'border-white/15 bg-white/5 opacity-40',
                                            (newStampPulse && slot === liveStamps) ? 'tl-stamp-pop' : ''
                                        ]"
                                        class="flex h-10 items-center justify-center rounded-[10px] border transition"
                                    >
                                        <span x-show="slot <= liveStamps" class="text-[13px] font-bold">&#10003;</span>
                                        <span x-show="slot > liveStamps" class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                    </div>
                                </template>
                            </div>

                            <div class="relative mt-4 flex items-center justify-between border-t border-white/15 pt-3 text-[12px]">
                                <div>
                                    <p class="font-medium">{{ $program->reward_title }}</p>
                                    <p class="text-[11px] opacity-80" x-text="liveRemaining === 0 ? 'Reward unlocked!' : liveRemaining + ' more stamp(s) to unlock'"></p>
                                </div>
                                <span class="shrink-0 whitespace-nowrap font-mono text-[11px] opacity-85">{{ $customerCard->card_code }}</span>
                            </div>
                        </div>

                        {{-- Tasteful Reward Celebration --}}
                        <div x-show="liveVouchers.length > 0" class="rounded-[14px] border border-[#C1A580]/60 bg-[#FFFDF9] p-4">
                            <div class="flex items-center justify-between">
                                <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#B66A4B]">Reward Ready to Redeem</p>
                                <span class="font-mono text-[11px] font-bold text-[#292420]" x-text="liveVouchers.length + ' voucher'"></span>
                            </div>
                            <div class="mt-2.5 space-y-2.5">
                                <template x-for="voucher in liveVouchers" :key="voucher.id">
                                    <div class="flex items-center justify-between gap-3 rounded-[11px] border border-[#E8E1D8] bg-[#F8F5EF] p-3">
                                        <div>
                                            <p class="text-[13.5px] font-semibold text-[#292420]" x-text="voucher.reward_title"></p>
                                            <p class="font-mono text-[11px] text-[#786E65]" x-text="voucher.voucher_code"></p>
                                        </div>
                                        <template x-if="voucher.qr_uri">
                                            <img :src="voucher.qr_uri" :alt="voucher.voucher_code" class="h-14 w-14 rounded-[8px] border border-[#E8E1D8] bg-white p-1">
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>

                        @if ($cardQrUri)
                            <div class="rounded-[16px] border border-[#E8E1D8] bg-[#FFFDF9] p-5 text-center">
                                <p class="text-[12px] font-medium text-[#786E65]">Present QR at the counter to collect your stamp</p>
                                <div class="mx-auto mt-3 inline-block rounded-[12px] border border-[#E8E1D8] bg-white p-3">
                                    <img src="{{ $cardQrUri }}" alt="Member QR {{ $customerCard->card_code }}" class="h-36 w-36">
                                </div>
                                <p class="mt-2.5 font-mono text-[13px] font-bold tracking-wider text-[#292420]">{{ $customerCard->card_code }}</p>
                                <a href="{{ route('wallet.cards.show', $customerCard) }}" class="mt-2.5 inline-flex items-center gap-1.5 text-[12px] font-semibold text-[#B66A4B] hover:underline">
                                    <span>Open Full Wallet Card</span>
                                    <i data-lucide="arrow-up-right" class="h-3.5 w-3.5"></i>
                                </a>
                            </div>
                        @endif

                        <div x-show="liveTxs.length > 0" class="rounded-[16px] border border-[#E8E1D8] bg-[#FFFDF9] p-4">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.09em] text-[#786E65]">Recent Visits</p>
                            <div class="mt-2 divide-y divide-[#E8E1D8]/75 text-[12px]">
                                <template x-for="tx in liveTxs" :key="tx.id">
                                    <div class="flex items-center justify-between py-2.5">
                                        <div>
                                            <p class="font-medium text-[#292420]" x-text="tx.note"></p>
                                            <p class="text-[11px] text-[#786E65]" x-text="tx.time_label"></p>
                                        </div>
                                        <span class="font-mono font-bold" :class="tx.stamps_delta >= 0 ? 'text-[#292420]' : 'text-[#B66A4B]'" x-text="tx.stamps_delta > 0 ? '+' + tx.stamps_delta : tx.stamps_delta"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                @else
                    {{-- Unauthenticated Membership Invitation Card --}}
                    <div
                        class="relative overflow-hidden rounded-[18px] p-5 shadow-sm"
                        :style="{
                            backgroundColor: isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex),
                            color: isPreview && typeof primaryColor !== 'undefined' ? contrastText(primaryColor) : @js($primaryTextHex)
                        }"
                    >
                        <div class="pointer-events-none absolute inset-2.5 rounded-[12px] border border-[#C1A580]/30"></div>
                        <p class="relative text-[10px] font-bold uppercase tracking-[0.16em] opacity-75">{{ $program->programTypeLabel() }}</p>
                        <h2 class="relative mt-1 text-[22px] font-semibold tracking-tight" :class="titleFontClass()">{{ $program->name }}</h2>
                        <p class="relative mt-1.5 text-[13px] opacity-85">
                            Collect <strong>{{ $program->stamps_required }}</strong> stamps &rarr; <strong>{{ $program->reward_title }}</strong>
                        </p>
                    </div>

                    @if (! $isPreview)
                        <x-customer.otp-flow
                            :join-token="$program->enrollment_qr_token"
                            :tenant-slug="$tenant->slug"
                            :tenant-name="$tenant->name"
                            :show-recovery="false"
                        />

                        @if ($joinToken)
                            <div class="pt-1 text-center">
                                <a href="{{ route('join.show', $joinToken) }}" class="text-[12px] font-semibold text-[#B66A4B] hover:underline">
                                    {{ __('taploop.join_rewards') }} with Email &rarr;
                                </a>
                            </div>
                        @endif
                    @else
                        <div class="rounded-[14px] border border-[#E8E1D8] bg-[#FFFDF9] p-4 text-[12px] text-[#786E65]">
                            <p class="font-semibold text-[#292420]">Mobile OTP Membership Flow</p>
                            <p class="mt-1">Guests verify their mobile number once to unlock their collectible digital stamp card.</p>
                        </div>
                    @endif
                @endif
            @else
                <div class="rounded-[14px] border border-[#E8E1D8] bg-[#FFFDF9] p-6 text-center text-[13px] text-[#786E65]">
                    No active loyalty program configured yet.
                </div>
            @endif
        </div>
    </div>

    {{-- ================================================================
         SCREEN 3B: EDITORIAL DIGITAL MENU SCREEN
         ================================================================ --}}
    <div
        x-show="screen === 'menu'"
        x-cloak
        :class="navDir === 'back' ? 'tl-screen-back' : 'tl-screen-enter'"
        class="{{ $isPreview ? 'min-h-[540px] pb-8' : 'tl-safe-screen' }}"
    >
        <div class="tl-sticky-header sticky z-20 flex items-center justify-between border-b border-[#E8E1D8] bg-[#F8F5EF]/95 px-3 backdrop-blur">
            <button type="button" @click="goHome()" class="flex h-9 items-center gap-1.5 rounded-[10px] px-2 text-[13px] font-medium text-[#292420] transition hover:bg-[#FFFDF9]">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                <span>Back</span>
            </button>
            <span class="text-[17px] font-semibold text-[#292420]" :class="titleFontClass()">{{ $isHotel ? 'Room Service & Dining' : __('taploop.menu') }}</span>
            <span class="text-[11px] font-medium text-[#786E65]">{{ __('taploop.prices_inr') }}</span>
        </div>

        <div class="space-y-4 p-4">
            @if ($categories->isNotEmpty())
                <div class="relative">
                    <i data-lucide="search" class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-[#786E65]"></i>
                    <input type="search" x-model="menuQuery" placeholder="{{ __('taploop.search_menu') }}" class="tl-input pl-10 text-[13px]">
                </div>

                <div class="flex gap-1.5 overflow-x-auto pb-1 text-[12px] font-medium">
                    <button
                        type="button"
                        @click="activeCategory = 'all'"
                        :style="activeCategory === 'all' ? { backgroundColor: isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex), color: isPreview && typeof primaryColor !== 'undefined' ? contrastText(primaryColor) : @js($primaryTextHex), borderColor: 'transparent' } : {}"
                        :class="activeCategory === 'all' ? '' : 'bg-[#FFFDF9] text-[#786E65] border-[#E8E1D8]'"
                        class="shrink-0 rounded-[10px] border px-3.5 py-1.5 transition"
                    >{{ __('taploop.all') }}</button>
                    @foreach ($categories as $cat)
                        <button
                            type="button"
                            @click="activeCategory = '{{ $cat->id }}'"
                            :style="activeCategory === '{{ $cat->id }}' ? { backgroundColor: isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex), color: isPreview && typeof primaryColor !== 'undefined' ? contrastText(primaryColor) : @js($primaryTextHex), borderColor: 'transparent' } : {}"
                            :class="activeCategory === '{{ $cat->id }}' ? '' : 'bg-[#FFFDF9] text-[#786E65] border-[#E8E1D8]'"
                            class="shrink-0 rounded-[10px] border px-3.5 py-1.5 transition"
                        >{{ $cat->name }}</button>
                    @endforeach
                </div>

                <div class="space-y-6">
                    @foreach ($categories as $cat)
                        <div x-show="activeCategory === 'all' || activeCategory === '{{ $cat->id }}'" class="space-y-2.5">
                            <div class="flex items-center gap-3">
                                @if ($cat->image_url)
                                    <img src="{{ $cat->image_url }}" alt="{{ $cat->name }}" class="h-9 w-9 shrink-0 rounded-[9px] border border-[#E8E1D8] object-cover">
                                @endif
                                <h3 class="text-[17px] font-semibold text-[#292420]" :class="titleFontClass()">{{ $cat->name }}</h3>
                                <span class="h-px flex-1 bg-[#E8E1D8]"></span>
                            </div>

                            <div class="overflow-hidden rounded-[16px] border border-[#E8E1D8] bg-[#FFFDF9] divide-y divide-[#E8E1D8]/75">
                                @foreach ($cat->items as $item)
                                    @php
                                        $variationsList = collect($item->variations ?? [])->map(fn ($v) => [
                                            'name' => $v['label'] ?? $v['name'] ?? '',
                                            'price_inr' => (float) ($v['price_inr'] ?? 0),
                                        ])->filter(fn ($v) => $v['name'] !== '')->values()->all();
                                        $itemPayload = [
                                            'id' => $item->id,
                                            'name' => $item->name,
                                            'description' => $item->description,
                                            'price_inr' => (float) $item->price_inr,
                                            'diet_type' => $item->diet_type,
                                            'image_url' => $item->image_url,
                                            'variations' => $variationsList,
                                            'category' => $cat->name,
                                        ];
                                    @endphp
                                    <button
                                        type="button"
                                        @click='openMenuItem(@json($itemPayload))'
                                        x-show="!menuQuery.trim() || @js(strtolower($item->name . ' ' . ($item->description ?? ''))).includes(menuQuery.trim().toLowerCase())"
                                        class="flex w-full cursor-pointer items-center gap-3.5 px-4 py-3.5 text-left transition hover:bg-[#F8F5EF]/60"
                                    >
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-2">
                                                <span class="flex h-3 w-3 shrink-0 items-center justify-center rounded-[3px] border {{ $item->diet_type === 'non_veg' ? 'border-rose-700' : 'border-[#3A6B4C]' }}" title="{{ $item->diet_type }}">
                                                    <span class="h-1.5 w-1.5 rounded-full {{ $item->diet_type === 'non_veg' ? 'bg-rose-700' : 'bg-[#3A6B4C]' }}"></span>
                                                </span>
                                                <p class="truncate text-[14.5px] font-semibold text-[#292420]">{{ $item->name }}</p>
                                            </div>
                                            @if ($item->description)
                                                <p class="mt-1 line-clamp-2 text-[12px] leading-relaxed text-[#786E65]">{{ $item->description }}</p>
                                            @endif
                                            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                                <span class="font-mono text-[13px] font-semibold text-[#292420]">₹{{ number_format((float) $item->price_inr, 0) }}</span>
                                                @if (!empty($variationsList))
                                                    <span class="rounded-md border border-[#E8E1D8] bg-[#F8F5EF] px-1.5 py-0.5 text-[10px] font-semibold text-[#786E65]">
                                                        {{ count($variationsList) }} {{ Str::plural('option', count($variationsList)) }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                        @if ($item->image_url)
                                            <img src="{{ $item->image_url }}" alt="{{ $item->name }}" class="h-[62px] w-[62px] shrink-0 rounded-[12px] border border-[#E8E1D8] bg-[#F8F5EF] object-cover">
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="rounded-[14px] border border-[#E8E1D8] bg-[#FFFDF9] p-6 text-center text-[13px] text-[#786E65]">
                    Digital menu is being curated.
                </div>
            @endif
        </div>

        {{-- Menu Item Detail Drawer / Sheet --}}
        <div
            x-show="activeItem"
            x-cloak
            role="dialog"
            aria-modal="true"
            @click.self="activeItem = null"
            class="fixed inset-0 z-50 flex items-end justify-center bg-[#292420]/45 p-3 backdrop-blur-[2px] sm:items-center"
        >
            <div class="tl-sheet-enter w-full max-w-[400px] overflow-hidden rounded-[22px] border border-[#E8E1D8] bg-[#FFFDF9] shadow-2xl">
                <template x-if="activeItem">
                    <div>
                        <div class="relative bg-[#F8F5EF]" x-show="activeItem.image_url">
                            <img :src="activeItem.image_url" :alt="activeItem.name" class="h-52 w-full object-cover">
                            <button type="button" @click="activeItem = null" class="absolute top-3 right-3 flex h-8 w-8 items-center justify-center rounded-full bg-white/95 text-[#292420] shadow" aria-label="Close item details">✕</button>
                        </div>
                        <div class="p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="rounded border px-1.5 py-0.5 text-[10px] font-bold uppercase" :class="activeItem.diet_type === 'non_veg' ? 'border-rose-300 bg-rose-50 text-rose-800' : 'border-emerald-300 bg-emerald-50 text-emerald-800'" x-text="activeItem.diet_type === 'non_veg' ? 'Non-Veg' : (activeItem.diet_type === 'egg' ? 'Egg' : 'Veg')"></span>
                                        <span class="text-[11px] font-medium text-[#786E65]" x-text="activeItem.category"></span>
                                    </div>
                                    <h3 class="mt-1.5 text-[20px] font-semibold text-[#292420]" :class="titleFontClass()" x-text="activeItem.name"></h3>
                                </div>
                                <button type="button" x-show="!activeItem.image_url" @click="activeItem = null" class="flex h-8 w-8 items-center justify-center rounded-full border border-[#E8E1D8] bg-[#F8F5EF] text-[#292420]" aria-label="Close item details">✕</button>
                            </div>
                            <p x-show="activeItem.description" class="mt-2 text-[13px] leading-relaxed text-[#786E65]" x-text="activeItem.description"></p>

                            <div class="mt-4" x-show="activeItem.variations && activeItem.variations.length > 0">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#786E65]">Portions &amp; Variations</p>
                                <div class="mt-2 space-y-1.5">
                                    <template x-for="(v, idx) in activeItem.variations" :key="idx">
                                        <button type="button" @click="selectedVariationIdx = idx" class="flex w-full items-center justify-between rounded-[11px] border px-3.5 py-2.5 text-left text-[13px] transition" :class="selectedVariationIdx === idx ? 'border-[#123C32] bg-[#F4F8F6] font-semibold text-[#17221D]' : 'border-[#E8E1D8] bg-white text-[#292420]'">
                                            <span x-text="v.name"></span>
                                            <span class="font-mono font-bold" x-text="'₹' + Number(v.price_inr).toLocaleString('en-IN')"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <div class="mt-4 flex items-center justify-between border-t border-[#E8E1D8] pt-3.5">
                                <div>
                                    <span class="text-[11px] uppercase tracking-wider text-[#786E65]">Menu Price</span>
                                    <p class="font-mono text-[18px] font-bold text-[#17221D]" x-text="'₹' + Number((activeItem.variations && activeItem.variations[selectedVariationIdx]) ? activeItem.variations[selectedVariationIdx].price_inr : activeItem.price_inr).toLocaleString('en-IN')"></p>
                                </div>
                                <button type="button" @click="activeItem = null" class="tl-btn-primary px-5 py-2 text-[12px]">Back to Menu</button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- ================================================================
         SCREEN 3C: GUEST WI-FI SCREEN
         ================================================================ --}}
    <div
        x-show="screen === 'wifi'"
        x-cloak
        :class="navDir === 'back' ? 'tl-screen-back' : 'tl-screen-enter'"
        class="{{ $isPreview ? 'min-h-[540px] pb-8' : 'tl-safe-screen' }}"
    >
        <div class="tl-sticky-header sticky z-20 flex items-center justify-between border-b border-[#E8E1D8] bg-[#F8F5EF]/95 px-3 backdrop-blur">
            <button type="button" @click="goHome()" class="flex h-9 items-center gap-1.5 rounded-[10px] px-2 text-[13px] font-medium text-[#292420] transition hover:bg-[#FFFDF9]">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                <span>Back</span>
            </button>
            <span class="text-[16px] font-semibold text-[#292420]" :class="titleFontClass()">{{ __('taploop.guest_wifi') }}</span>
            <div class="flex w-14 justify-end">
                @if (! $isPreview)
                    <button type="button" x-show="$store.pwa.fullscreenSupported" x-cloak @click="$store.pwa.toggleFullscreen()" class="flex h-8 w-8 items-center justify-center rounded-[9px] text-[#786E65] hover:bg-[#FFFDF9] hover:text-[#292420]" :aria-label="$store.pwa.isFullscreen ? 'Exit Fullscreen' : 'Enter Fullscreen'">
                        <span x-show="!$store.pwa.isFullscreen"><i data-lucide="maximize-2" class="h-3.5 w-3.5"></i></span>
                        <span x-show="$store.pwa.isFullscreen" x-cloak><i data-lucide="minimize-2" class="h-3.5 w-3.5"></i></span>
                    </button>
                @endif
            </div>
        </div>

        <div class="p-4">
            <div class="rounded-[16px] border border-[#E8E1D8] bg-[#FFFDF9] p-5">
                <div class="flex items-center gap-3">
                    <span
                        class="flex h-10 w-10 items-center justify-center rounded-[11px]"
                        :style="{
                            backgroundColor: (isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex)) + '12',
                            color: isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex)
                        }"
                    >
                        <i data-lucide="wifi" class="h-5 w-5"></i>
                    </span>
                    <div>
                        <h2 class="text-[17px] font-semibold text-[#292420]" :class="titleFontClass()">Guest Wireless Access</h2>
                        <p class="text-[12px] text-[#786E65]">Security: {{ $tenant->wifi_security ?: 'WPA2/WPA3' }}</p>
                    </div>
                </div>

                <dl class="mt-4 space-y-2.5">
                    <div class="rounded-[12px] bg-[#F8F5EF] p-3.5">
                        <dt class="text-[10.5px] font-semibold uppercase tracking-[0.09em] text-[#786E65]">Network Name (SSID)</dt>
                        <dd class="mt-1 font-mono text-[15px] font-semibold text-[#292420]" x-text="isPreview && typeof wifiSsid !== 'undefined' ? wifiSsid : @js($tenant->wifi_ssid ?? 'Not configured')">{{ $tenant->wifi_ssid }}</dd>
                    </div>
                    @if ($tenant->wifi_password)
                        <div class="flex items-center justify-between gap-3 rounded-[12px] bg-[#F8F5EF] p-3.5">
                            <div class="min-w-0">
                                <dt class="text-[10.5px] font-semibold uppercase tracking-[0.09em] text-[#786E65]">Password</dt>
                                <dd class="mt-1 truncate font-mono text-[15px] font-semibold text-[#292420]">{{ $tenant->wifi_password }}</dd>
                            </div>
                            <button
                                type="button"
                                onclick="window.copyTextToClipboard && window.copyTextToClipboard('{{ $tenant->wifi_password }}', 'Wi-Fi password copied!')"
                                :style="{
                                    backgroundColor: isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex),
                                    color: isPreview && typeof primaryColor !== 'undefined' ? contrastText(primaryColor) : @js($primaryTextHex)
                                }"
                                class="shrink-0 rounded-[10px] px-3.5 py-2 text-[12px] font-semibold transition active:scale-[0.985]"
                            >
                                {{ __('taploop.copy_password') }}
                            </button>
                        </div>
                    @endif
                </dl>

                <p class="mt-4 rounded-[12px] border border-[#E8E1D8] bg-[#F8F5EF] p-3.5 text-[12px] leading-relaxed text-[#786E65]">
                    {{ $tenant->wifi_note ?: __('taploop.wifi_manual_note') }}
                </p>
            </div>
        </div>
    </div>

    {{-- ================================================================
         SCREEN 3D: PRIVATE FEEDBACK SCREEN
         ================================================================ --}}
    <div
        x-show="screen === 'feedback'"
        x-cloak
        :class="navDir === 'back' ? 'tl-screen-back' : 'tl-screen-enter'"
        class="{{ $isPreview ? 'min-h-[540px] pb-8' : 'tl-safe-screen' }}"
    >
        <div class="tl-sticky-header sticky z-20 flex items-center justify-between border-b border-[#E8E1D8] bg-[#F8F5EF]/95 px-3 backdrop-blur">
            <button type="button" @click="goHome()" class="flex h-9 items-center gap-1.5 rounded-[10px] px-2 text-[13px] font-medium text-[#292420] transition hover:bg-[#FFFDF9]">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                <span>Back</span>
            </button>
            <span class="text-[16px] font-semibold text-[#292420]" :class="titleFontClass()">{{ $isHotel ? 'Guest Feedback' : 'Share Feedback' }}</span>
            <div class="flex w-14 justify-end">
                @if (! $isPreview)
                    <button type="button" x-show="$store.pwa.fullscreenSupported" x-cloak @click="$store.pwa.toggleFullscreen()" class="flex h-8 w-8 items-center justify-center rounded-[9px] text-[#786E65] hover:bg-[#FFFDF9] hover:text-[#292420]" :aria-label="$store.pwa.isFullscreen ? 'Exit Fullscreen' : 'Enter Fullscreen'">
                        <span x-show="!$store.pwa.isFullscreen"><i data-lucide="maximize-2" class="h-3.5 w-3.5"></i></span>
                        <span x-show="$store.pwa.isFullscreen" x-cloak><i data-lucide="minimize-2" class="h-3.5 w-3.5"></i></span>
                    </button>
                @endif
            </div>
        </div>

        <div class="p-4">
            @if ($feedbackSubmitted)
                <div class="mb-4 rounded-[14px] border border-[#C1A580]/55 bg-[#FFFDF9] p-4">
                    <div class="flex items-center gap-2.5 text-[#292420]">
                        <i data-lucide="check-circle-2" class="h-5 w-5 text-[#B66A4B]"></i>
                        <p class="text-[14px] font-semibold">Thank you for your note</p>
                    </div>
                    <p class="mt-1 text-[12px] text-[#786E65]">{{ session('success') }}</p>
                </div>
            @endif

            <div class="rounded-[16px] border border-[#E8E1D8] bg-[#FFFDF9] p-5" x-data="{ rating: 5, anon: false }">
                <h2 class="text-[17px] font-semibold text-[#292420]" :class="titleFontClass()">{{ __('taploop.private_feedback_title') }}</h2>
                <p class="mt-1 text-[12px] text-[#786E65]">{{ __('taploop.private_feedback_note') }}</p>

                <form method="POST" action="{{ route('public.feedback', $tenant->slug) }}" class="mt-4 space-y-3.5">
                    @csrf
                    <input type="hidden" name="rating" :value="rating">
                    <input type="hidden" name="branch_id" value="{{ $branch?->id }}">

                    <div>
                        <label class="tl-label">Your Experience</label>
                        <div class="mt-2 flex items-center gap-2">
                            <template x-for="star in 5" :key="star">
                                <button
                                    type="button"
                                    @click="rating = star"
                                    :class="star <= rating ? 'border-[#C1A580] bg-[#C1A580] text-white' : 'border-[#E8E1D8] bg-[#F8F5EF] text-[#786E65]'"
                                    class="flex h-10 w-10 items-center justify-center rounded-[11px] border text-[16px] font-bold transition active:scale-[0.96]"
                                    :aria-label="'Rate ' + star + ' stars'"
                                >&#9733;</button>
                            </template>
                        </div>
                    </div>

                    <div>
                        <label class="tl-label">Note to Management</label>
                        <textarea name="comment" rows="3" placeholder="Tell {{ $tenant->name }} what made your visit memorable or how we can improve..." class="tl-input mt-1 text-[13px]"></textarea>
                    </div>

                    <label class="flex items-center gap-2 text-[12px] font-medium text-[#786E65]">
                        <input type="checkbox" name="is_anonymous" value="1" x-model="anon" class="rounded border-[#E8E1D8] text-[#B66A4B]">
                        <span>{{ __('taploop.submit_anonymously') }}</span>
                    </label>

                    <div x-show="!anon" class="grid grid-cols-2 gap-2.5">
                        <input name="customer_name" type="text" placeholder="Name (optional)" class="tl-input text-[12px]">
                        <input name="customer_phone" type="text" placeholder="Mobile (optional)" class="tl-input text-[12px]">
                    </div>

                    <button
                        type="submit"
                        @if($isPreview) disabled @endif
                        :style="{
                            backgroundColor: isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex),
                            color: isPreview && typeof primaryColor !== 'undefined' ? contrastText(primaryColor) : @js($primaryTextHex)
                        }"
                        class="flex h-12 w-full items-center justify-center rounded-[12px] text-[13.5px] font-semibold transition active:scale-[0.985] disabled:opacity-50"
                    >
                        {{ __('taploop.send_private_feedback') }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- ================================================================
         SCREEN 3E: HOTEL CONCIERGE & STAY-VERIFIED REQUESTS
         ================================================================ --}}
    @if ($isHotel)
        <div
            x-show="screen === 'hotel'"
            x-cloak
            :class="navDir === 'back' ? 'tl-screen-back' : 'tl-screen-enter'"
            class="{{ $isPreview ? 'min-h-[540px] pb-8' : 'tl-safe-screen' }}"
        >
            <div class="tl-sticky-header sticky z-20 flex items-center justify-between border-b border-[#E8E1D8] bg-[#F8F5EF]/95 px-3 backdrop-blur">
                <button type="button" @click="goHome()" class="flex h-9 items-center gap-1.5 rounded-[10px] px-2 text-[13px] font-medium text-[#292420] transition hover:bg-[#FFFDF9]">
                    <i data-lucide="arrow-left" class="h-4 w-4"></i>
                    <span>Back</span>
                </button>
                <span class="text-[16px] font-semibold text-[#292420]" :class="titleFontClass()">Hotel Services</span>
                <div class="flex w-14 justify-end">
                    @if (! $isPreview)
                        <button type="button" x-show="$store.pwa.fullscreenSupported" x-cloak @click="$store.pwa.toggleFullscreen()" class="flex h-8 w-8 items-center justify-center rounded-[9px] text-[#786E65] hover:bg-[#FFFDF9] hover:text-[#292420]" :aria-label="$store.pwa.isFullscreen ? 'Exit Fullscreen' : 'Enter Fullscreen'">
                            <span x-show="!$store.pwa.isFullscreen"><i data-lucide="maximize-2" class="h-3.5 w-3.5"></i></span>
                            <span x-show="$store.pwa.isFullscreen" x-cloak><i data-lucide="minimize-2" class="h-3.5 w-3.5"></i></span>
                        </button>
                    @endif
                </div>
            </div>

            <div class="space-y-4 p-4">
                @if (!empty($hotelGallery))
                    <div class="space-y-2">
                        <p class="text-[10.5px] font-semibold uppercase tracking-[0.09em] text-[#786E65]">Property &amp; Rooms Gallery</p>
                        <div class="flex gap-2.5 overflow-x-auto pb-1">
                            @foreach ($hotelGallery as $gUrl)
                                <button type="button" @click="activeGalleryPhoto = @js($gUrl)" class="shrink-0 overflow-hidden rounded-[13px] border border-[#E8E1D8] bg-[#FFFDF9]">
                                    <img src="{{ $gUrl }}" alt="{{ $tenant->name }} room view" class="h-28 w-44 object-cover">
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="rounded-[16px] border border-[#E8E1D8] bg-[#FFFDF9] p-4">
                    <h2 class="text-[17px] font-semibold text-[#292420]" :class="titleFontClass()">{{ __('taploop.hotel_info_timings') }}</h2>
                    <dl class="mt-3 grid grid-cols-2 gap-2.5 text-[12px]">
                        <div class="rounded-[11px] bg-[#F8F5EF] p-3">
                            <dt class="font-medium text-[#786E65]">{{ __('taploop.breakfast_timings') }}</dt>
                            <dd class="mt-0.5 font-semibold text-[#292420]">{{ $industryConfig['breakfast_timings'] ?? '7:00 AM – 10:30 AM' }}</dd>
                        </div>
                        <div class="rounded-[11px] bg-[#F8F5EF] p-3">
                            <dt class="font-medium text-[#786E65]">Check-in / Check-out</dt>
                            <dd class="mt-0.5 font-semibold text-[#292420]">{{ $industryConfig['checkin_time'] ?? '2:00 PM' }} · {{ $industryConfig['checkout_time'] ?? '11:00 AM' }}</dd>
                        </div>
                        <div class="rounded-[11px] bg-[#F8F5EF] p-3">
                            <dt class="font-medium text-[#786E65]">Reception Desk</dt>
                            <dd class="mt-0.5 font-mono text-[11.5px] font-semibold text-[#123C32]">{{ $industryConfig['reception_phone'] ?: 'Dial 9 / Front Desk' }}</dd>
                        </div>
                        <div class="rounded-[11px] bg-[#F8F5EF] p-3">
                            <dt class="font-medium text-[#786E65]">Emergency Contact</dt>
                            <dd class="mt-0.5 font-semibold text-[#292420]">{{ $industryConfig['emergency_contact'] ?: 'Front Desk 24×7' }}</dd>
                        </div>
                    </dl>

                    @if (!empty($industryConfig['facilities']))
                        <div class="mt-4">
                            <p class="text-[10.5px] font-semibold uppercase tracking-[0.09em] text-[#786E65]">Property Facilities</p>
                            <ul class="mt-2 flex flex-wrap gap-1.5 text-[11.5px]">
                                @foreach ($industryConfig['facilities'] as $fac)
                                    <li class="rounded-[8px] border border-[#E8E1D8] bg-[#F8F5EF] px-2.5 py-1 font-medium text-[#292420]">{{ $fac }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (!empty($industryConfig['services_directory']))
                        <div class="mt-4 space-y-2">
                            <p class="text-[10.5px] font-semibold uppercase tracking-[0.09em] text-[#786E65]">Concierge Directory</p>
                            @foreach ($industryConfig['services_directory'] as $svc)
                                <div class="rounded-[11px] border border-[#E8E1D8] bg-[#F8F5EF]/50 px-3.5 py-2.5 text-[12px]">
                                    <div class="flex items-center justify-between font-semibold text-[#292420]">
                                        <span>{{ $svc['name'] }}</span>
                                        <span class="font-mono text-[11px] text-[#C58A43]">{{ $svc['hours'] }}</span>
                                    </div>
                                    <p class="mt-0.5 text-[#786E65]">{{ $svc['note'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if (!empty($industryConfig['local_recommendations']))
                        <div class="mt-4 space-y-2 border-t border-[#E8E1D8] pt-3">
                            <p class="text-[10.5px] font-semibold uppercase tracking-[0.09em] text-[#786E65]">Guest Recommendations</p>
                            @foreach ($industryConfig['local_recommendations'] as $rec)
                                <div class="rounded-[11px] bg-[#F8F5EF]/70 px-3.5 py-2 text-[12px]">
                                    <p class="font-semibold text-[#292420]">{{ $rec['name'] ?? '' }}</p>
                                    @if (!empty($rec['note']))
                                        <p class="mt-0.5 text-[#786E65]">{{ $rec['note'] }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Full Gallery Lightbox --}}
                <div x-show="activeGalleryPhoto" x-cloak @click="activeGalleryPhoto = null" class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4">
                    <img :src="activeGalleryPhoto" alt="Room photograph" class="max-h-[82dvh] max-w-full rounded-[16px] object-contain">
                </div>

                <div class="rounded-[16px] border border-[#E8E1D8] bg-[#FFFDF9] p-4">
                    @if ($verifiedStay)
                        <div class="flex items-center justify-between border-b border-[#E8E1D8] pb-3">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#B66A4B]">Stay Verified</span>
                                <h3 class="mt-0.5 text-[15px] font-semibold text-[#292420]">Suite {{ $verifiedStay->room_number }} &middot; {{ $verifiedStay->guest_name }}</h3>
                            </div>
                            <form method="POST" action="{{ route('public.hotel.clear', $tenant->slug) }}">
                                @csrf
                                <button type="submit" class="text-[12px] font-medium text-[#786E65] hover:underline">Lock</button>
                            </form>
                        </div>

                        <form method="POST" action="{{ route('public.hotel.request', $tenant->slug) }}" class="mt-3.5 space-y-3">
                            @csrf
                            <div>
                                <label class="tl-label">Request Type</label>
                                <select name="request_type" required class="tl-input mt-1 text-[13px]">
                                    @if ($industryConfig['housekeeping_enabled'] ?? true)<option value="housekeeping">Housekeeping</option>@endif
                                    @if ($industryConfig['room_service_enabled'] ?? true)<option value="room_service">Room Service</option>@endif
                                    @if ($industryConfig['maintenance_enabled'] ?? true)<option value="maintenance">Maintenance</option>@endif
                                </select>
                            </div>
                            <div>
                                <label class="tl-label">Request Summary</label>
                                <input name="title" type="text" required placeholder="e.g. Fresh towels / Ice / AC check" class="tl-input mt-1 text-[13px]">
                            </div>
                            <div>
                                <label class="tl-label">Notes (Optional)</label>
                                <textarea name="details" rows="2" class="tl-input mt-1 text-[13px]"></textarea>
                            </div>
                            <button type="submit" class="tl-btn-primary w-full py-2.5 text-[13px]">{{ __('taploop.submit_room_request') }}</button>
                        </form>

                        @if ($verifiedStay->requests->isNotEmpty())
                            <div class="mt-4 space-y-2 border-t border-[#E8E1D8] pt-3 text-[12px]">
                                <p class="font-semibold uppercase tracking-wider text-[#786E65]">Your Stay Requests</p>
                                @foreach ($verifiedStay->requests->take(5) as $hr)
                                    @php
                                        $reqTone = match ($hr->status) {
                                            'accepted' => 'border-sky-200 bg-sky-50 text-sky-800',
                                            'in_progress' => 'border-amber-200 bg-amber-50 text-amber-800',
                                            'completed' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                                            'cancelled' => 'border-stone-200 bg-stone-100 text-stone-500',
                                            default => 'border-[#E8E1D8] bg-[#FFFDF9] text-[#B66A4B]',
                                        };
                                    @endphp
                                    <div class="flex items-center justify-between rounded-[10px] bg-[#F8F5EF] px-3 py-2">
                                        <span class="font-medium text-[#292420]">{{ $hr->title }}</span>
                                        <span class="rounded-[6px] border px-2 py-0.5 text-[10px] font-bold uppercase {{ $reqTone }}">{{ str_replace('_', ' ', $hr->status) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @else
                        <h3 class="text-[16px] font-semibold text-[#292420]" :class="titleFontClass()">{{ __('taploop.room_requests_title') }}</h3>
                        <p class="mt-1 text-[12px] text-[#786E65]">Enter your Room Number and Stay Access Code provided at check-in to submit in-room requests.</p>
                        @if ($errors->has('room_number') || $errors->has('stay_access_code'))
                            <p class="mt-2 text-[12px] font-medium text-rose-600">{{ $errors->first() }}</p>
                        @endif
                        <form method="POST" action="{{ route('public.hotel.verify', $tenant->slug) }}" class="mt-3 space-y-2.5">
                            @csrf
                            <div class="grid grid-cols-2 gap-2">
                                <input name="room_number" type="text" required placeholder="Room Number" class="tl-input text-[12px]">
                                <input name="stay_access_code" type="text" required placeholder="Stay Access Code" class="tl-input font-mono text-[12px] uppercase">
                            </div>
                            <button type="submit" @if($isPreview) disabled @endif class="tl-btn-primary w-full py-2.5 text-[12px]">{{ __('taploop.verify_stay_btn') }}</button>
                        </form>
                    @endif
                </div>

                @if ($program && ($config['show_loyalty'] ?? true))
                    <button type="button" @click="openScreen('rewards')" class="flex w-full items-center justify-between rounded-[14px] border border-[#E8E1D8] bg-[#FFFDF9] px-4 py-3.5 text-left transition hover:bg-[#F8F5EF]">
                        <span class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-[10px] bg-[#C1A580]/20 text-[#292420]">
                                <i data-lucide="award" class="h-4 w-4"></i>
                            </span>
                            <span>
                                <span class="block text-[14px] font-semibold text-[#292420]">{{ $program->name }}</span>
                                <span class="block text-[11px] text-[#786E65]">Guest Loyalty &amp; Privileges</span>
                            </span>
                        </span>
                        <i data-lucide="chevron-right" class="h-4 w-4 text-[#786E65]"></i>
                    </button>
                @endif
            </div>
        </div>
    @endif

    @if (! $isPreview)
        {{-- Honest iOS Safari Add to Home Screen Helper Sheet --}}
        <div
            x-show="$store.pwa.iosInstallSheetOpen"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-label="Add {{ $tenant->name }} to Home Screen"
            class="fixed inset-0 z-50 flex items-end justify-center bg-[#292420]/45 p-4 backdrop-blur-[2px]"
            @click.self="$store.pwa.iosInstallSheetOpen = false"
        >
            <div class="tl-sheet-enter tl-safe-bottom w-full max-w-[400px] rounded-[20px] border border-[#E8E1D8] bg-[#F8F5EF] p-5 shadow-2xl">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-[18px] font-semibold text-[#292420]" :class="titleFontClass()">Add {{ $tenant->name }}</h3>
                    <button type="button" @click="$store.pwa.iosInstallSheetOpen = false" class="flex h-8 w-8 items-center justify-center rounded-full border border-[#E8E1D8] bg-[#FFFDF9] text-[#292420]" aria-label="Close">
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                </div>
                <p class="mt-2 text-[13px] leading-relaxed text-[#786E65]">
                    Save {{ $tenant->name }} to your iPhone Home Screen for standalone full-viewport access next time:
                </p>
                <ol class="mt-3 space-y-2 rounded-[14px] border border-[#E8E1D8] bg-[#FFFDF9] p-3.5 text-[12.5px] text-[#292420]">
                    <li class="flex items-center gap-2"><i data-lucide="share" class="h-4 w-4 shrink-0 text-[#B66A4B]"></i><span>1. Tap Safari's <strong>Share</strong> icon in the bar.</span></li>
                    <li class="flex items-center gap-2"><i data-lucide="plus-square" class="h-4 w-4 shrink-0 text-[#B66A4B]"></i><span>2. Choose <strong>Add to Home Screen</strong>.</span></li>
                    <li class="flex items-center gap-2"><i data-lucide="check" class="h-4 w-4 shrink-0 text-[#B66A4B]"></i><span>3. Tap <strong>Add</strong> to open as a standalone web app.</span></li>
                </ol>
            </div>
        </div>
    @endif
</div>
