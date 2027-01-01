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
    $themePreset = \App\Models\Tenant::resolveThemeKey($config['theme_preset'] ?? 'boutique_luxury');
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
    $hasGames = app(\App\Services\PlanFeatureService::class)->hasFeature($tenant, 'customer_games');
    $winterActive = $tenant->isWinterThemeActive() && app(\App\Services\PlanFeatureService::class)->hasFeature($tenant, 'winter_theme');

    $locationLabel = $tag?->location_label ?: $branch?->name;
    $shortDesc = trim((string) ($config['welcome_message'] ?? $tenant->tagline ?? $tenant->description ?? ''));
    $receptionPhone = trim((string) ($industryConfig['reception_phone'] ?? $tenant->support_phone ?? ''));

    $feedbackSubmitted = session('success') && str_contains(strtolower((string) session('success')), 'feedback');
    $hotelActionFlash = ($verifiedStay !== null && (session('success') || $errors->any())) || $errors->has('room_number') || $errors->has('stay_access_code');
    $authErrorFlash = $errors->has('phone') || $errors->has('code') || $errors->has('name') || $errors->has('email');

    $defaultScreen = 'home';
    $defaultSheet = null;
    if (! $isPreview) {
        $reqScreen = request()->query('screen');
        if (in_array($reqScreen, ['menu', 'hotel'], true)) {
            $defaultScreen = $reqScreen;
        } elseif (in_array($reqScreen, ['rewards', 'wifi', 'feedback'], true)) {
            $defaultSheet = $reqScreen;
        } elseif ($hotelActionFlash && $isHotel) {
            $defaultScreen = 'hotel';
        } elseif ($authErrorFlash) {
            $defaultSheet = 'rewards';
        } elseif ($feedbackSubmitted) {
            $defaultSheet = 'feedback';
        }
    }

    $actionOrder = $config['section_order'] ?? ($isHotel
        ? ['hotel_services', 'wifi', 'menu', 'reception', 'feedback', 'reviews', 'loyalty', 'offers', 'socials']
        : ['loyalty', 'menu', 'wifi', 'feedback', 'reviews', 'offers', 'socials']);

    $customerName = auth()->check() ? auth()->user()->name : 'Guest Member';
@endphp

<div
    x-data="{
        isPreview: @js((bool) $isPreview),
        slug: @js($tenant->slug),
        screen: @js($defaultScreen),
        sheet: @js($defaultSheet),
        openingVisible: false,
        navDir: 'forward',
        menuTracked: false,
        menuQuery: '',
        activeCategory: 'all',
        dietFilter: 'all',
        activeItem: null,
        selectedVariationIdx: 0,
        activeGalleryPhoto: null,
        wifiCopied: false,
        contrastText(hex) {
            const c = String(hex || '#171717').replace('#', '');
            if (c.length !== 6) return '#FFFFFF';
            const r = parseInt(c.slice(0, 2), 16) / 255;
            const g = parseInt(c.slice(2, 4), 16) / 255;
            const b = parseInt(c.slice(4, 6), 16) / 255;
            const lum = 0.2126 * r + 0.7152 * g + 0.0722 * b;
            return lum > 0.62 ? '#171717' : '#FFFFFF';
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
        init() {
            if (!this.isPreview) {
                const hash = window.location.hash.replace('#', '');
                if (['menu', 'hotel'].includes(hash)) {
                    this.screen = hash;
                } else if (['rewards', 'wifi', 'feedback'].includes(hash)) {
                    this.sheet = hash;
                }
                const isStandalone = window.matchMedia('(display-mode: standalone)').matches ||
                    window.navigator.standalone === true ||
                    new URLSearchParams(window.location.search).get('source') === 'pwa';
                if (this.screen === 'home' && !this.sheet && !isStandalone) {
                    try {
                        if (!sessionStorage.getItem('taploop_opening_' + this.slug)) {
                            this.openingVisible = true;
                        }
                    } catch (e) {
                        this.openingVisible = true;
                    }
                } else {
                    try { sessionStorage.setItem('taploop_opening_' + this.slug, '1'); } catch (e) {}
                }
            }
            this.$nextTick(() => window.refreshLucideIcons && window.refreshLucideIcons());
        },
        dismissOpeningCard() {
            this.openingVisible = false;
            if (!this.isPreview) {
                try { sessionStorage.setItem('taploop_opening_' + this.slug, '1'); } catch (e) {}
            } else if (typeof previewTab !== 'undefined') {
                previewTab = 'home';
            }
            this.$nextTick(() => window.refreshLucideIcons && window.refreshLucideIcons());
        },
        openScreen(name) {
            this.openingVisible = false;
            this.sheet = null;
            this.navDir = 'forward';
            this.screen = name;
            if (!this.isPreview) {
                try {
                    sessionStorage.setItem('taploop_opening_' + this.slug, '1');
                    history.pushState({ tlScreen: name, tlSheet: null }, '', '#' + name);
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
        openSheet(name) {
            this.openingVisible = false;
            if (name !== 'games') {
                this.screen = 'home';
            }
            this.sheet = name;
            if (!this.isPreview) {
                try {
                    sessionStorage.setItem('taploop_opening_' + this.slug, '1');
                    history.pushState({ tlScreen: 'home', tlSheet: name }, '', '#' + name);
                } catch (e) {}
            }
            this.$nextTick(() => window.refreshLucideIcons && window.refreshLucideIcons());
        },
        closeSheet() {
            this.sheet = null;
            if (!this.isPreview && window.history.state && window.history.state.tlSheet) {
                try { history.replaceState({ tlScreen: 'home', tlSheet: null }, '', window.location.pathname + window.location.search); } catch (e) {}
            }
        },
        goHome() {
            this.sheet = null;
            this.navDir = 'back';
            if (!this.isPreview && window.history.state && window.history.state.tlScreen && window.history.state.tlScreen !== 'home') {
                window.history.back();
                return;
            }
            this.screen = 'home';
            if (!this.isPreview) {
                try { history.replaceState({ tlScreen: 'home', tlSheet: null }, '', window.location.pathname + window.location.search); } catch (e) {}
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },
        handlePopState(e) {
            if (this.isPreview) return;
            const st = e.state || {};
            this.navDir = (!st.tlScreen || st.tlScreen === 'home') ? 'back' : 'forward';
            this.screen = st.tlScreen || 'home';
            this.sheet = st.tlSheet || null;
            this.$nextTick(() => window.refreshLucideIcons && window.refreshLucideIcons());
        },
        trackItemClick(itemId) {
            if (this.isPreview) return;
            fetch(@js(route('public.menu_event', $tenant->slug)), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) },
                body: JSON.stringify({ event_type: 'item_click', menu_item_id: itemId })
            }).catch(() => {});
        },
        openMenuItem(item) {
            this.selectedVariationIdx = 0;
            this.activeItem = item;
            if (item && item.id) {
                this.trackItemClick(item.id);
            }
            this.$nextTick(() => window.refreshLucideIcons && window.refreshLucideIcons());
        },
        copyWifiPassword(pass) {
            if (window.copyTextToClipboard) {
                window.copyTextToClipboard(pass, 'Wi-Fi password copied!');
            } else if (navigator.clipboard) {
                navigator.clipboard.writeText(pass).catch(() => {});
            }
            this.wifiCopied = true;
            setTimeout(() => { this.wifiCopied = false; }, 2200);
        }
    }"
    @popstate.window="handlePopState($event)"
    @keydown.escape.window="if (activeItem) { activeItem = null; } else if (activeGalleryPhoto) { activeGalleryPhoto = null; } else if (sheet) { closeSheet(); } else if (openingVisible) { dismissOpeningCard(); }"
    @if ($isPreview)
        x-effect="if (typeof previewTab !== 'undefined') {
            openingVisible = (previewTab === 'launch' || previewTab === 'opening');
            if (['menu', 'hotel'].includes(previewTab)) { screen = previewTab; sheet = null; }
            else if (['rewards', 'wifi', 'feedback'].includes(previewTab)) { screen = 'home'; sheet = previewTab; }
            else { screen = 'home'; sheet = null; }
        }"
    @endif
    data-theme="{{ $themePreset }}"
    class="relative {{ $isPreview ? 'min-h-full' : 'tl-dvh-shell' }} bg-[#F5F4F0] text-[#171717]"
>
    <x-customer.winter-overlay :active="$winterActive" :is-preview="$isPreview" />
    @if ($isDraftPreview)
        <div class="tl-safe-top bg-[#C58A43] px-4 py-1.5 text-center text-[11px] font-bold tracking-wide text-white">
            DRAFT PREVIEW — Not yet published to customers
        </div>
    @endif

    {{-- ================================================================
         TAPLOOP OPENING CARD (Shown once per NFC / QR venue entry session)
         ================================================================ --}}
    <div
        x-show="openingVisible"
        x-cloak
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        role="dialog"
        aria-modal="true"
        aria-label="Open {{ $tenant->name }} on TapLoop"
        @click.self="dismissOpeningCard()"
        class="{{ $isPreview ? 'absolute inset-0 z-40' : 'fixed inset-0 z-50' }} flex items-end justify-center bg-black/38 px-3 pb-[max(0.85rem,env(safe-area-inset-bottom))] pt-6 backdrop-blur-[1.5px] sm:items-center sm:p-4"
    >
        <div
            x-show="openingVisible"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-4"
            class="tl-sheet-enter relative w-full max-w-[396px] overflow-hidden rounded-[34px] shadow-[0_18px_42px_rgba(24,10,4,0.22)]"
        >
            {{-- Warm Rich Red-Orange Layered Gradient Header --}}
            <div
                class="relative flex h-[234px] w-full items-center justify-center sm:h-[244px]"
                style="background: radial-gradient(circle at 26% 18%, rgba(255, 138, 76, 0.34) 0%, rgba(255, 138, 76, 0) 54%), radial-gradient(circle at 82% 78%, rgba(255, 92, 46, 0.22) 0%, rgba(255, 92, 46, 0) 52%), linear-gradient(180deg, #FF4808 0%, #FF3005 52%, #ED1908 100%);"
            >
                <button
                    type="button"
                    @click="dismissOpeningCard()"
                    aria-label="Close opening card"
                    data-taploop-opening-close
                    class="absolute top-4 right-4 z-10 flex h-8 w-8 items-center justify-center rounded-full bg-[#FFE2D2]/85 text-[#171210] transition hover:bg-[#FFE2D2] active:scale-95"
                >
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>

                {{-- Original White TapLoop Heart-Gift Brand Mark (~40% card width) --}}
                <svg viewBox="0 0 120 112" class="relative h-auto w-[40%] max-w-[162px]" fill="none" aria-hidden="true">
                    <defs>
                        <mask id="tl-heart-gift-mask-{{ $tenant->id }}">
                            <rect width="120" height="112" fill="black"/>
                            {{-- Sculpted Symmetrical Heart Outer Silhouette --}}
                            <path d="M60 28 C53 15, 44 11, 35 11 C20 11, 11 22, 11 39 C11 63, 38 82, 57 99.5 Q60 102.2 63 99.5 C82 82, 109 63, 109 39 C109 22, 100 11, 85 11 C76 11, 67 15, 60 28 Z" fill="white"/>
                            {{-- Horizontal Softly Curved Gift Wrap Cutout --}}
                            <path d="M4 50 Q60 56 116 50" stroke="black" stroke-width="6" stroke-linecap="round"/>
                            {{-- Vertical Center Gift Ribbon Cutout --}}
                            <path d="M60 25 L60 106" stroke="black" stroke-width="6" stroke-linecap="round"/>
                            {{-- Signature TapLoop Infinity-Loop Bow Cutout Inside Upper Lobes --}}
                            <path d="M60 52 C51 31, 32 32, 34 44 C36 51, 52 51, 60 52 C68 51, 84 51, 86 44 C88 32, 69 31, 60 52 Z" stroke="black" stroke-width="5.4" stroke-linecap="round" stroke-linejoin="round"/>
                        </mask>
                    </defs>
                    <rect width="120" height="112" fill="#FFFFFF" mask="url(#tl-heart-gift-mask-{{ $tenant->id }})"/>
                </svg>
            </div>

            {{-- Warm Peach Gradient Lower Section --}}
            <div
                class="flex items-center justify-between gap-4 px-5 py-4"
                style="background: linear-gradient(180deg, #FFD0B8 0%, #FFE2D2 100%);"
            >
                <div class="min-w-0 flex-1">
                    <h2 class="text-[21px] font-medium leading-tight tracking-[-0.015em] text-[#171210]">TapLoop</h2>
                    <p class="mt-0.5 text-[14px] font-normal leading-snug text-[#4A3B33]">Your visit, made easier.</p>
                </div>

                <button
                    type="button"
                    @click="dismissOpeningCard()"
                    data-taploop-opening-open
                    class="inline-flex h-[38px] shrink-0 items-center justify-center rounded-full bg-[#0866FF] px-[22px] text-[15px] font-semibold text-white transition hover:bg-[#0657D9] active:scale-[0.97]"
                >
                    Open
                </button>
            </div>
        </div>
    </div>

    {{-- ================================================================
         SCREEN 1: CUSTOMER HOMEPAGE (Native Mobile Application Surface)
         ================================================================ --}}
    <div
        x-show="screen === 'home'"
        :class="navDir === 'back' ? 'tl-screen-back' : 'tl-screen-enter'"
        class="{{ $isPreview ? 'pb-7' : 'tl-dvh-shell tl-safe-bottom flex flex-col justify-between' }}"
    >
        <div>
            {{-- A. Clean Cover Photograph (Zero gradient overlay, zero marketing text) --}}
            @if ($tenant->cover_image_url)
                <div
                    data-tl-winter-cover
                    x-show="isPreview && typeof showCover !== 'undefined' ? showCover : @js($initialShowCover)"
                    class="h-[184px] w-full overflow-hidden bg-[#E5E2DC] sm:h-[200px]"
                >
                    <img
                        src="{{ $tenant->cover_image_url }}"
                        alt="{{ $tenant->name }}"
                        class="h-full w-full object-cover object-center"
                    >
                </div>
            @else
                <div
                    data-tl-winter-cover
                    x-show="isPreview && typeof showCover !== 'undefined' ? showCover : @js($initialShowCover)"
                    class="h-[140px] w-full sm:h-[156px]"
                    :style="{ backgroundColor: isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex) }"
                ></div>
            @endif

            {{-- B. Business Identity: Circular Logo Overlapping Lower Edge + Name Beside --}}
            <div class="px-4 sm:px-5">
                <div
                    class="relative z-10 flex items-start gap-3.5"
                    :class="(isPreview && typeof showCover !== 'undefined' ? showCover : @js($initialShowCover)) ? '' : 'tl-safe-top pt-5'"
                >
                    @if ($tenant->logo_url)
                        <img
                            src="{{ $tenant->logo_url }}"
                            alt="{{ $tenant->name }} logo"
                            :class="(isPreview && typeof showCover !== 'undefined' ? showCover : @js($initialShowCover)) ? '-mt-[40px]' : ''"
                            class="h-[80px] w-[80px] shrink-0 rounded-full border-[3px] border-white bg-white object-cover shadow-[0_4px_14px_rgba(0,0,0,0.09)]"
                        >
                    @else
                        <div
                            :class="(isPreview && typeof showCover !== 'undefined' ? showCover : @js($initialShowCover)) ? '-mt-[40px]' : ''"
                            class="flex h-[80px] w-[80px] shrink-0 items-center justify-center rounded-full border-[3px] border-white text-[24px] font-semibold shadow-[0_4px_14px_rgba(0,0,0,0.09)]"
                            :style="{
                                backgroundColor: isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex),
                                color: isPreview && typeof primaryColor !== 'undefined' ? contrastText(primaryColor) : @js($primaryTextHex)
                            }"
                        >
                            {{ strtoupper(substr($tenant->name, 0, 1)) }}
                        </div>
                    @endif

                    <div class="min-w-0 flex-1 pt-2">
                        <h1
                            class="break-words text-[24px] font-semibold leading-[1.15] tracking-[-0.02em] text-[#171717]"
                            x-text="isPreview && typeof name !== 'undefined' ? name : @js($tenant->name)"
                        >{{ $tenant->name }}</h1>
                        @if ($shortDesc || $locationLabel || $isPreview)
                            <p
                                x-show="(isPreview && typeof welcomeMessage !== 'undefined') ? Boolean(welcomeMessage) : @js((bool) ($shortDesc ?: $locationLabel))"
                                x-text="isPreview && typeof welcomeMessage !== 'undefined' ? welcomeMessage : @js($shortDesc ?: $locationLabel)"
                                class="mt-0.5 line-clamp-2 text-[13.5px] leading-snug text-[#666B66]"
                            >{{ $shortDesc ?: $locationLabel }}</p>
                        @endif
                    </div>
                </div>

                {{-- C. Individual White Action Cards Stacked Vertically --}}
                <div class="mt-5 space-y-[9px]">
                    @foreach ($actionOrder as $sectionKey)
                        @if ($sectionKey === 'hotel_services' && $isHotel)
                            <button
                                type="button"
                                x-show="isPreview && typeof showHotelServices !== 'undefined' ? showHotelServices : @js($initialShowHotel)"
                                @click="openScreen('hotel')"
                                class="flex min-h-[60px] w-full items-center gap-3.5 rounded-[14px] border border-black/[0.06] bg-white px-3.5 py-2.5 text-left shadow-[0_1px_3px_rgba(17,24,20,0.04)] transition duration-150 hover:bg-[#FCFCFB] active:scale-[0.985]"
                            >
                                <span class="flex h-[40px] w-[40px] shrink-0 items-center justify-center rounded-full bg-[#F0E8FC] text-[#8254DC]">
                                    <i data-lucide="concierge-bell" class="h-[20px] w-[20px]"></i>
                                </span>
                                <span class="min-w-0 flex-1 text-[16px] font-medium text-[#171717]">Guest Services</span>
                                <i data-lucide="chevron-right" class="h-4 w-4 shrink-0 text-[#9CA3AF]"></i>
                            </button>
                        @elseif ($sectionKey === 'loyalty')
                            <button
                                type="button"
                                x-show="isPreview && typeof showLoyalty !== 'undefined' ? showLoyalty : @js($initialShowLoyalty && ($program !== null || $isDraftPreview))"
                                @click="openSheet('rewards')"
                                class="flex min-h-[60px] w-full items-center gap-3.5 rounded-[14px] border border-black/[0.06] bg-white px-3.5 py-2.5 text-left shadow-[0_1px_3px_rgba(17,24,20,0.04)] transition duration-150 hover:bg-[#FCFCFB] active:scale-[0.985]"
                            >
                                <span class="flex h-[40px] w-[40px] shrink-0 items-center justify-center rounded-full bg-[#FCE8EF] text-[#E44770]">
                                    <i data-lucide="heart" class="h-[20px] w-[20px]"></i>
                                </span>
                                <span class="min-w-0 flex-1 text-[16px] font-medium text-[#171717]">Earn Rewards</span>
                                @if ($customerCard)
                                    <span class="shrink-0 rounded-full bg-[#FCE8EF] px-2.5 py-0.5 font-mono text-[11px] font-semibold text-[#C82E58]">
                                        {{ $customerCard->current_stamps }}/{{ $customerCard->effectiveStampsRequired() }}{{ $customerCard->availableVouchers->isNotEmpty() ? ' · Reward' : '' }}
                                    </span>
                                @endif
                                <i data-lucide="chevron-right" class="h-4 w-4 shrink-0 text-[#9CA3AF]"></i>
                            </button>
                        @elseif ($sectionKey === 'menu')
                            <button
                                type="button"
                                x-show="isPreview && typeof showMenu !== 'undefined' ? showMenu : @js($initialShowMenu && ($categories->isNotEmpty() || $isDraftPreview))"
                                @click="openScreen('menu')"
                                class="flex min-h-[60px] w-full items-center gap-3.5 rounded-[14px] border border-black/[0.06] bg-white px-3.5 py-2.5 text-left shadow-[0_1px_3px_rgba(17,24,20,0.04)] transition duration-150 hover:bg-[#FCFCFB] active:scale-[0.985]"
                            >
                                <span class="flex h-[40px] w-[40px] shrink-0 items-center justify-center rounded-full bg-[#FFF0DF] text-[#ED8B28]">
                                    <i data-lucide="utensils" class="h-[20px] w-[20px]"></i>
                                </span>
                                <span class="min-w-0 flex-1 text-[16px] font-medium text-[#171717]">{{ $isHotel ? 'View Dining Menu' : 'View Menu' }}</span>
                                <i data-lucide="chevron-right" class="h-4 w-4 shrink-0 text-[#9CA3AF]"></i>
                            </button>
                            @if ($hasGames)
                                <button
                                    type="button"
                                    @click="openSheet('games')"
                                    data-taploop-play-games
                                    class="flex min-h-[60px] w-full items-center gap-3.5 rounded-[14px] border border-black/[0.06] bg-white px-3.5 py-2.5 text-left shadow-[0_1px_3px_rgba(17,24,20,0.04)] transition duration-150 hover:bg-[#FCFCFB] active:scale-[0.985]"
                                >
                                    <span class="flex h-[40px] w-[40px] shrink-0 items-center justify-center rounded-full bg-[#F0E8FC] text-[#8254DC]">
                                        <i data-lucide="gamepad-2" class="h-[20px] w-[20px]"></i>
                                    </span>
                                    <span class="min-w-0 flex-1 text-[16px] font-medium text-[#171717]">Play Games</span>
                                    <i data-lucide="chevron-right" class="h-4 w-4 shrink-0 text-[#9CA3AF]"></i>
                                </button>
                            @endif
                        @elseif ($sectionKey === 'wifi')
                            <button
                                type="button"
                                x-show="isPreview && typeof showWifi !== 'undefined' ? (showWifi && Boolean(wifiSsid)) : @js($initialShowWifi && !empty($tenant->wifi_ssid))"
                                @click="openSheet('wifi')"
                                class="flex min-h-[60px] w-full items-center gap-3.5 rounded-[14px] border border-black/[0.06] bg-white px-3.5 py-2.5 text-left shadow-[0_1px_3px_rgba(17,24,20,0.04)] transition duration-150 hover:bg-[#FCFCFB] active:scale-[0.985]"
                            >
                                <span class="flex h-[40px] w-[40px] shrink-0 items-center justify-center rounded-full bg-[#E3F6EB] text-[#28A669]">
                                    <i data-lucide="wifi" class="h-[20px] w-[20px]"></i>
                                </span>
                                <span class="min-w-0 flex-1 text-[16px] font-medium text-[#171717]">Connect to Wi-Fi</span>
                                <i data-lucide="chevron-right" class="h-4 w-4 shrink-0 text-[#9CA3AF]"></i>
                            </button>
                        @elseif ($sectionKey === 'reception' && $isHotel && $receptionPhone !== '')
                            <a
                                href="tel:{{ preg_replace('/[^+\d]/', '', $receptionPhone) }}"
                                class="flex min-h-[60px] w-full items-center gap-3.5 rounded-[14px] border border-black/[0.06] bg-white px-3.5 py-2.5 text-left shadow-[0_1px_3px_rgba(17,24,20,0.04)] transition duration-150 hover:bg-[#FCFCFB] active:scale-[0.985]"
                            >
                                <span class="flex h-[40px] w-[40px] shrink-0 items-center justify-center rounded-full bg-[#F0E8FC] text-[#8254DC]">
                                    <i data-lucide="phone" class="h-[20px] w-[20px]"></i>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-[16px] font-medium leading-tight text-[#171717]">Contact Reception</span>
                                    <span class="mt-0.5 block font-mono text-[11.5px] text-[#666B66]">{{ $receptionPhone }}</span>
                                </span>
                                <i data-lucide="chevron-right" class="h-4 w-4 shrink-0 text-[#9CA3AF]"></i>
                            </a>
                        @elseif ($sectionKey === 'feedback')
                            <button
                                type="button"
                                x-show="isPreview && typeof showFeedback !== 'undefined' ? showFeedback : @js($initialShowFeedback)"
                                @click="openSheet('feedback')"
                                class="flex min-h-[60px] w-full items-center gap-3.5 rounded-[14px] border border-black/[0.06] bg-white px-3.5 py-2.5 text-left shadow-[0_1px_3px_rgba(17,24,20,0.04)] transition duration-150 hover:bg-[#FCFCFB] active:scale-[0.985]"
                            >
                                <span class="flex h-[40px] w-[40px] shrink-0 items-center justify-center rounded-full bg-[#E5EFFF] text-[#367CEA]">
                                    <i data-lucide="message-square" class="h-[20px] w-[20px]"></i>
                                </span>
                                <span class="min-w-0 flex-1 text-[16px] font-medium text-[#171717]">Share Feedback</span>
                                <i data-lucide="chevron-right" class="h-4 w-4 shrink-0 text-[#9CA3AF]"></i>
                            </button>
                        @elseif ($sectionKey === 'reviews')
                            <a
                                x-show="isPreview && typeof showGoogleReview !== 'undefined' ? (showGoogleReview && Boolean(googleReviewUrl)) : @js($initialShowGoogle && !empty($tenant->google_review_url))"
                                :href="isPreview && typeof googleReviewUrl !== 'undefined' ? (googleReviewUrl || '#') : @js($tenant->google_review_url ?? '#')"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="flex min-h-[60px] w-full items-center gap-3.5 rounded-[14px] border border-black/[0.06] bg-white px-3.5 py-2.5 text-left shadow-[0_1px_3px_rgba(17,24,20,0.04)] transition duration-150 hover:bg-[#FCFCFB] active:scale-[0.985]"
                            >
                                <span class="flex h-[40px] w-[40px] shrink-0 items-center justify-center rounded-full border border-black/[0.05] bg-[#FAFAFA]">
                                    <svg viewBox="0 0 24 24" class="h-[20px] w-[20px]" aria-hidden="true">
                                        <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                                        <path fill="#34A853" d="M12 24c3.3 0 6.08-1.09 8.11-2.96l-3.88-3.05c-1.09.73-2.5 1.16-4.23 1.16-3.25 0-6.01-2.19-7-5.14H1.01v3.14C3.03 21.17 7.21 24 12 24Z"/>
                                        <path fill="#FBBC05" d="M5 14.01c-.25-.73-.39-1.52-.39-2.33s.14-1.6.39-2.33V6.21H1.01C.37 7.49 0 8.95 0 11.68s.37 4.19 1.01 5.47l3.99-3.14Z"/>
                                        <path fill="#EA4335" d="M12 4.75c1.79 0 3.4.61 4.67 1.82l3.49-3.49C18.07 1.19 15.29 0 12 0 7.21 0 3.03 2.83 1.01 6.21l3.99 3.14c.99-2.95 3.75-4.6 7-4.6Z"/>
                                    </svg>
                                </span>
                                <span class="min-w-0 flex-1 text-[16px] font-medium text-[#171717]">Review on Google</span>
                                <i data-lucide="arrow-up-right" class="h-4 w-4 shrink-0 text-[#9CA3AF]"></i>
                            </a>
                        @endif
                    @endforeach
                </div>

                {{-- D. Social Media Icons Row (Configured links only) --}}
                <div
                    x-show="isPreview && typeof showSocials !== 'undefined' ? (showSocials && (Boolean(socialInstagram) || Boolean(socialFacebook) || Boolean(socialYoutube) || Boolean(socialWhatsapp) || Boolean(socialWebsite))) : @js($initialShowSocials && !empty($socials))"
                    class="mt-6 flex flex-wrap items-center justify-center gap-3"
                >
                    <a
                        x-show="isPreview && typeof socialInstagram !== 'undefined' ? Boolean(socialInstagram) : @js(isset($socials['instagram']))"
                        :href="isPreview && typeof socialInstagram !== 'undefined' ? socialInstagram : @js($socials['instagram'] ?? '#')"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="Instagram"
                        class="flex h-10 w-10 items-center justify-center rounded-full border border-black/[0.06] bg-white text-[#E4405F] shadow-[0_1px_3px_rgba(0,0,0,0.04)] transition hover:scale-105 active:scale-95"
                    >
                        <svg viewBox="0 0 24 24" class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="20" height="20" x="2" y="2" rx="5" ry="5"/>
                            <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/>
                            <line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/>
                        </svg>
                    </a>

                    <a
                        x-show="isPreview && typeof socialWhatsapp !== 'undefined' ? Boolean(normalizeSocial('whatsapp', socialWhatsapp)) : @js(isset($socials['whatsapp']))"
                        :href="isPreview && typeof socialWhatsapp !== 'undefined' ? normalizeSocial('whatsapp', socialWhatsapp) : @js($socials['whatsapp'] ?? '#')"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="WhatsApp"
                        class="flex h-10 w-10 items-center justify-center rounded-full border border-black/[0.06] bg-white text-[#25D366] shadow-[0_1px_3px_rgba(0,0,0,0.04)] transition hover:scale-105 active:scale-95"
                    >
                        <svg viewBox="0 0 24 24" class="h-[18px] w-[18px] fill-current" aria-hidden="true">
                            <path d="M12.031 0C5.397 0 .006 5.392.006 12.025c0 2.12.554 4.19 1.606 6.013L0 24l6.103-1.6a11.98 11.98 0 0 0 5.928 1.518h.005c6.633 0 12.024-5.392 12.024-12.025C24.06 5.392 18.664 0 12.031 0zm6.988 17.07c-.296.834-1.719 1.594-2.387 1.691-.623.091-1.414.13-2.28-.143-.525-.167-1.198-.39-2.062-.763-3.627-1.565-5.995-5.21-6.176-5.451-.18-.241-1.474-1.96-1.474-3.739 0-1.778.932-2.653 1.263-3.014.331-.362.723-.452.964-.452.241 0 .482.002.693.013.222.011.52-.084.814.622.296.716 1.008 2.463 1.097 2.644.089.18.149.391.03.631-.12.241-.18.391-.361.602-.18.21-.38.47-.542.631-.181.181-.37.377-.159.739.21.362.936 1.545 2.011 2.502 1.382 1.23 2.548 1.613 2.91 1.793.362.181.573.151.784-.09.211-.242.904-1.055 1.145-1.417.24-.361.482-.301.813-.181.331.12 2.106.993 2.467 1.174.362.181.603.271.693.422.09.151.09.874-.206 1.708z"/>
                        </svg>
                    </a>

                    <a
                        x-show="isPreview && typeof socialFacebook !== 'undefined' ? Boolean(socialFacebook) : @js(isset($socials['facebook']))"
                        :href="isPreview && typeof socialFacebook !== 'undefined' ? socialFacebook : @js($socials['facebook'] ?? '#')"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="Facebook"
                        class="flex h-10 w-10 items-center justify-center rounded-full border border-black/[0.06] bg-white text-[#1877F2] shadow-[0_1px_3px_rgba(0,0,0,0.04)] transition hover:scale-105 active:scale-95"
                    >
                        <svg viewBox="0 0 24 24" class="h-[18px] w-[18px] fill-current" aria-hidden="true">
                            <path d="M22.675 0H1.325C.593 0 0 .593 0 1.325v21.351C0 23.407.593 24 1.325 24H12.82v-9.294H9.692v-3.622h3.128V8.413c0-3.1 1.893-4.788 4.659-4.788 1.325 0 2.463.099 2.795.143v3.24l-1.918.001c-1.504 0-1.795.715-1.795 1.763v2.313h3.587l-.467 3.622h-3.12V24h6.116c.73 0 1.323-.593 1.323-1.325V1.325C24 .593 23.407 0 22.675 0z"/>
                        </svg>
                    </a>

                    <a
                        x-show="isPreview && typeof socialYoutube !== 'undefined' ? Boolean(socialYoutube) : @js(isset($socials['youtube']))"
                        :href="isPreview && typeof socialYoutube !== 'undefined' ? socialYoutube : @js($socials['youtube'] ?? '#')"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="YouTube"
                        class="flex h-10 w-10 items-center justify-center rounded-full border border-black/[0.06] bg-white text-[#FF0000] shadow-[0_1px_3px_rgba(0,0,0,0.04)] transition hover:scale-105 active:scale-95"
                    >
                        <svg viewBox="0 0 24 24" class="h-[18px] w-[18px] fill-current" aria-hidden="true">
                            <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
                        </svg>
                    </a>

                    <a
                        x-show="isPreview && typeof socialWebsite !== 'undefined' ? Boolean(socialWebsite) : @js(isset($socials['website']))"
                        :href="isPreview && typeof socialWebsite !== 'undefined' ? socialWebsite : @js($socials['website'] ?? '#')"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="Website"
                        class="flex h-10 w-10 items-center justify-center rounded-full border border-black/[0.06] bg-white text-[#171717] shadow-[0_1px_3px_rgba(0,0,0,0.04)] transition hover:scale-105 active:scale-95"
                    >
                        <i data-lucide="globe" class="h-[18px] w-[18px]"></i>
                    </a>
                </div>

                @if (!empty($config['custom_links']) && ($config['show_socials'] ?? true))
                    <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
                        @foreach ($config['custom_links'] as $cl)
                            <a href="{{ $cl['url'] }}" target="_blank" rel="noopener noreferrer" class="rounded-full border border-black/[0.06] bg-white px-3.5 py-1.5 text-[12px] font-medium text-[#171717] shadow-[0_1px_2px_rgba(0,0,0,0.04)] hover:bg-[#FCFCFB]">
                                {{ $cl['label'] }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Subtle Language Switcher, Install Utility & Minimal Original TapLoop Footer --}}
        <footer class="mt-6 px-4 pb-3 pt-2 text-center">
            @if (! $isPreview)
                <div class="mb-2.5 flex flex-wrap items-center justify-center gap-2">
                    <div class="inline-flex items-center rounded-full border border-black/[0.06] bg-white/90 p-0.5 text-[10.5px] font-medium shadow-[0_1px_2px_rgba(0,0,0,0.03)]">
                        @foreach (['en' => 'EN', 'hi' => 'हिं', 'mr' => 'मर'] as $code => $lbl)
                            <a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}"
                               class="rounded-full px-2 py-0.5 transition {{ $activeLang === $code ? 'bg-[#171717] text-white' : 'text-[#666B66] hover:text-[#171717]' }}">
                                {{ $lbl }}
                            </a>
                        @endforeach
                    </div>

                    <div
                        x-show="$store.pwa.shouldShowInstallPrompt()"
                        x-cloak
                        class="inline-flex items-center overflow-hidden rounded-full border border-black/[0.06] bg-white/90 text-[10.5px] font-medium text-[#171717] shadow-[0_1px_2px_rgba(0,0,0,0.03)]"
                    >
                        <button type="button" @click="$store.pwa.promptInstall()" class="inline-flex items-center gap-1 px-2.5 py-1 hover:bg-[#F5F4F0]">
                            <i data-lucide="plus-square" class="h-3 w-3 text-[#123C32]"></i>
                            <span>Add App</span>
                        </button>
                        <button type="button" @click="$store.pwa.dismissInstallPrompt()" aria-label="Dismiss install hint" class="border-l border-black/[0.06] px-2 py-1 text-[#666B66] hover:text-[#171717]">
                            <i data-lucide="x" class="h-3 w-3"></i>
                        </button>
                    </div>
                </div>
            @endif

            <div class="inline-flex items-center justify-center gap-1.5 text-[11.5px] font-medium text-[#737873]">
                <svg viewBox="0 0 20 20" class="h-3.5 w-3.5 text-[#123C32]" fill="none" aria-hidden="true">
                    <rect x="2" y="2" width="16" height="16" rx="4.5" fill="currentColor"/>
                    <path d="M7.5 10.5a2.5 2.5 0 1 1 2.5 2.5h-1" stroke="#FFFFFF" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
                <span>Powered by <strong class="font-semibold text-[#171717]">TapLoop</strong></span>
            </div>
        </footer>
    </div>

    {{-- ================================================================
         SCREEN 2: EARN REWARDS BOTTOM SHEET
         ================================================================ --}}
    <div
        x-show="sheet === 'rewards'"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-label="Earn Rewards"
        @click.self="closeSheet()"
        class="{{ $isPreview ? 'absolute inset-0 z-30' : 'fixed inset-0 z-50' }} flex items-end justify-center bg-black/45 backdrop-blur-[2px] sm:items-center sm:p-4"
    >
        <div class="tl-sheet-enter tl-safe-bottom relative max-h-[92dvh] w-full max-w-[430px] overflow-y-auto rounded-t-[24px] bg-[#F5F4F0] shadow-2xl sm:rounded-[22px]">
            <div class="sticky top-0 z-10 flex items-center justify-between border-b border-black/[0.06] bg-[#F5F4F0]/95 px-5 pb-3 pt-2.5 backdrop-blur">
                <div class="w-8"></div>
                <div class="h-1 w-10 rounded-full bg-black/15"></div>
                <button type="button" @click="closeSheet()" class="flex h-8 w-8 items-center justify-center rounded-full bg-white text-[#171717] shadow-2xs ring-1 ring-black/[0.06] transition hover:bg-neutral-50" aria-label="Close rewards">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>

            <div class="space-y-4 p-4 sm:p-5">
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
                                            if (!document.hidden && this.sheet === 'rewards') {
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
                            @visibilitychange.window="if (!document.hidden && sheet === 'rewards') refreshLive()"
                            class="space-y-4"
                        >
                            {{-- Collectible Digital Membership Pass --}}
                            <div
                                class="relative overflow-hidden rounded-[20px] p-5 shadow-md"
                                :class="{ 'tl-reward-glow': liveVouchers.length > 0 }"
                                :style="{
                                    backgroundColor: isPreview && typeof primaryColor !== 'undefined' ? primaryColor : @js($primaryHex),
                                    color: isPreview && typeof primaryColor !== 'undefined' ? contrastText(primaryColor) : @js($primaryTextHex)
                                }"
                            >
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex min-w-0 items-center gap-3">
                                        @if ($tenant->logo_url)
                                            <img src="{{ $tenant->logo_url }}" alt="{{ $tenant->name }}" class="h-11 w-11 shrink-0 rounded-full border border-white/40 bg-white object-cover">
                                        @else
                                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white/15 text-[16px] font-bold">
                                                {{ strtoupper(substr($tenant->name, 0, 1)) }}
                                            </span>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="truncate text-[11px] font-semibold uppercase tracking-wider opacity-75">{{ $tenant->name }}</p>
                                            <h2 class="truncate text-[18px] font-semibold leading-tight">{{ $program->name }}</h2>
                                        </div>
                                    </div>
                                    <div class="shrink-0 rounded-[12px] bg-white/15 px-3 py-1.5 text-center backdrop-blur-xs">
                                        <span class="block font-mono text-[14px] font-bold" x-text="liveStamps + '/' + liveRequired"></span>
                                        <span class="block text-[9px] uppercase tracking-widest opacity-80">Stamps</span>
                                    </div>
                                </div>

                                {{-- Circular Earned & Unearned Stamp Slots --}}
                                <div
                                    class="mt-5 grid gap-2.5 sm:gap-3"
                                    :class="liveRequired === 6 ? 'grid-cols-3' : ((liveRequired <= 4 || liveRequired % 4 === 0) ? 'grid-cols-4' : 'grid-cols-5')"
                                >
                                    <template x-for="slot in Array.from({ length: liveRequired }, (_, k) => k + 1)" :key="slot">
                                        <div
                                            :class="[
                                                slot <= liveStamps ? 'border-white bg-white text-[#171717] shadow-xs' : 'border-white/30 bg-white/10 text-white/60',
                                                (newStampPulse && slot === liveStamps) ? 'tl-stamp-pop' : ''
                                            ]"
                                            class="mx-auto flex h-10 w-10 items-center justify-center rounded-full border-2 transition"
                                        >
                                            <span x-show="slot <= liveStamps" class="text-[14px] font-bold">&#10003;</span>
                                            <span x-show="slot > liveStamps" class="text-[11px] font-semibold" x-text="slot"></span>
                                        </div>
                                    </template>
                                </div>

                                <div class="mt-5 flex items-center justify-between gap-2 border-t border-white/15 pt-3.5 text-[12px]">
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold">{{ $program->reward_title }}</p>
                                        <p class="text-[11px] opacity-80" x-text="liveRemaining === 0 ? 'Reward unlocked!' : liveRemaining + ' more stamp(s) to unlock'"></p>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <p class="text-[10px] opacity-75">{{ $customerName }}</p>
                                        <p class="font-mono text-[11px] font-semibold opacity-95">{{ $customerCard->card_code }}</p>
                                    </div>
                                </div>
                            </div>

                            {{-- Available Unlocked Reward Vouchers --}}
                            <div x-show="liveVouchers.length > 0" class="rounded-[16px] border border-[#C58A43]/40 bg-white p-4 shadow-[0_1px_3px_rgba(0,0,0,0.04)]">
                                <div class="flex items-center justify-between">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#9E6829]">Reward Ready to Redeem</p>
                                    <span class="font-mono text-[11px] font-bold text-[#171717]" x-text="liveVouchers.length + ' voucher'"></span>
                                </div>
                                <div class="mt-2.5 space-y-2.5">
                                    <template x-for="voucher in liveVouchers" :key="voucher.id">
                                        <div class="flex items-center justify-between gap-3 rounded-[12px] bg-[#F5F4F0] p-3">
                                            <div>
                                                <p class="text-[14px] font-semibold text-[#171717]" x-text="voucher.reward_title"></p>
                                                <p class="font-mono text-[11px] text-[#666B66]" x-text="voucher.voucher_code"></p>
                                            </div>
                                            <template x-if="voucher.qr_uri">
                                                <img :src="voucher.qr_uri" :alt="voucher.voucher_code" class="h-14 w-14 rounded-[8px] border border-black/10 bg-white p-1">
                                            </template>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            {{-- Large Scannable Membership QR --}}
                            @if ($cardQrUri)
                                <div class="rounded-[18px] border border-black/[0.06] bg-white p-5 text-center shadow-[0_1px_3px_rgba(0,0,0,0.04)]">
                                    <p class="text-[12.5px] font-medium text-[#666B66]">Show QR at counter to collect stamps</p>
                                    <div class="mx-auto mt-3 inline-block rounded-[14px] border border-black/[0.06] bg-white p-3">
                                        <img src="{{ $cardQrUri }}" alt="Member QR {{ $customerCard->card_code }}" class="h-44 w-44">
                                    </div>
                                    <p class="mt-2.5 font-mono text-[13px] font-semibold tracking-wider text-[#171717]">{{ $customerCard->card_code }}</p>
                                    <a href="{{ route('wallet.cards.show', $customerCard) }}" class="mt-2.5 inline-flex items-center gap-1.5 text-[12px] font-semibold text-[#123C32] hover:underline">
                                        <span>Open Full Wallet Card</span>
                                        <i data-lucide="arrow-up-right" class="h-3.5 w-3.5"></i>
                                    </a>
                                </div>
                            @endif

                            {{-- Recent Visit Ledger --}}
                            <div x-show="liveTxs.length > 0" class="rounded-[16px] border border-black/[0.06] bg-white p-4 shadow-[0_1px_3px_rgba(0,0,0,0.04)]">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#666B66]">Recent Visits</p>
                                <div class="mt-2 divide-y divide-black/[0.06] text-[12.5px]">
                                    <template x-for="tx in liveTxs" :key="tx.id">
                                        <div class="flex items-center justify-between py-2.5">
                                            <div>
                                                <p class="font-medium text-[#171717]" x-text="tx.note"></p>
                                                <p class="text-[11px] text-[#666B66]" x-text="tx.time_label"></p>
                                            </div>
                                            <span class="font-mono font-bold" :class="tx.stamps_delta >= 0 ? 'text-[#28A669]' : 'text-[#C58A43]'" x-text="tx.stamps_delta > 0 ? '+' + tx.stamps_delta : tx.stamps_delta"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    @else
                        {{-- New Customer / Mobile OTP Onboarding inside Bottom Sheet --}}
                        <div class="rounded-[18px] border border-black/[0.06] bg-white p-5 text-center shadow-[0_1px_3px_rgba(0,0,0,0.04)]">
                            <div class="mx-auto flex justify-center">
                                @if ($tenant->logo_url)
                                    <img src="{{ $tenant->logo_url }}" alt="{{ $tenant->name }}" class="h-14 w-14 rounded-full border border-black/[0.08] bg-white object-cover">
                                @else
                                    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-[#FCE8EF] text-[#E44770]">
                                        <i data-lucide="heart" class="h-6 w-6"></i>
                                    </span>
                                @endif
                            </div>
                            <h2 class="mt-3 text-[21px] font-semibold tracking-tight text-[#171717]">Earn Rewards</h2>
                            <p class="mt-0.5 text-[12.5px] font-medium text-[#666B66]">{{ $tenant->name }} &middot; {{ $program->name }}</p>
                            <div class="mt-3.5 rounded-[12px] bg-[#FCE8EF]/60 px-3.5 py-2.5 text-[13px] text-[#171717]">
                                Collect <strong>{{ $program->stamps_required }} stamps</strong> &rarr; <strong>{{ $program->reward_title }}</strong>
                            </div>
                        </div>

                        @if (($config['show_offers'] ?? true) && $offers->isNotEmpty())
                            <div class="rounded-[14px] border border-black/[0.06] bg-white px-4 py-3 text-[12.5px] shadow-[0_1px_3px_rgba(0,0,0,0.04)]">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#E44770]">{{ $offers->first()->badge_text ?: 'House Offer' }}</span>
                                <p class="mt-0.5 font-semibold text-[#171717]">{{ $offers->first()->title }}</p>
                            </div>
                        @endif

                        @if (! $isPreview)
                            <x-customer.otp-flow
                                :join-token="$program->enrollment_qr_token"
                                :tenant-slug="$tenant->slug"
                                :tenant-name="$tenant->name"
                                :show-recovery="false"
                            />

                            @if ($joinToken)
                                <div class="pt-1 text-center">
                                    <a href="{{ route('join.show', $joinToken) }}" class="text-[12px] font-semibold text-[#123C32] hover:underline">
                                        {{ __('taploop.join_rewards') }} with Email &rarr;
                                    </a>
                                </div>
                            @endif
                        @else
                            <div class="rounded-[14px] border border-black/[0.06] bg-white p-4 text-[12px] text-[#666B66]">
                                <p class="font-semibold text-[#171717]">Mobile OTP Verification</p>
                                <p class="mt-1">Customers enter their mobile number and verify a 6-digit OTP to create their membership pass.</p>
                            </div>
                        @endif
                    @endif
                @else
                    <div class="rounded-[16px] border border-black/[0.06] bg-white p-6 text-center text-[13px] text-[#666B66]">
                        No active loyalty program configured yet.
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ================================================================
         SCREEN 3: DIGITAL MENU SCREEN + PRODUCT DETAIL BOTTOM SHEET
         ================================================================ --}}
    <div
        x-show="screen === 'menu'"
        x-cloak
        :class="navDir === 'back' ? 'tl-screen-back' : 'tl-screen-enter'"
        class="{{ $isPreview ? 'min-h-[540px] pb-8' : 'tl-safe-screen' }} bg-[#F5F4F0]"
    >
        <div class="tl-sticky-header sticky z-20 flex items-center justify-between border-b border-black/[0.06] bg-white/95 px-3 backdrop-blur">
            <button type="button" @click="goHome()" class="flex h-9 items-center gap-1.5 rounded-[10px] px-2 text-[13px] font-medium text-[#171717] transition hover:bg-[#F5F4F0]">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                <span>Back</span>
            </button>
            <div class="flex min-w-0 items-center gap-2">
                @if ($tenant->logo_url)
                    <img src="{{ $tenant->logo_url }}" alt="{{ $tenant->name }}" class="h-6 w-6 shrink-0 rounded-full object-cover">
                @endif
                <span class="truncate text-[15px] font-semibold text-[#171717]">{{ $isHotel ? 'Dining Menu' : __('taploop.menu') }}</span>
            </div>
            <span class="shrink-0 text-[11px] font-medium text-[#666B66]">{{ __('taploop.prices_inr') }}</span>
        </div>

        <div class="space-y-4 p-4">
            @if ($categories->isNotEmpty())
                <div class="relative">
                    <i data-lucide="search" class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-[#666B66]"></i>
                    <input type="search" x-model="menuQuery" placeholder="{{ __('taploop.search_menu') }}" class="w-full rounded-[12px] border border-black/[0.08] bg-white py-2.5 pl-10 pr-3.5 text-[13.5px] text-[#171717] outline-none placeholder:text-[#666B66]/70 focus:border-[#171717]">
                </div>

                <div class="space-y-2">
                    <div class="tl-no-scrollbar flex gap-1.5 overflow-x-auto pb-0.5 text-[12.5px] font-medium">
                        <button
                            type="button"
                            @click="activeCategory = 'all'"
                            :class="activeCategory === 'all' ? 'bg-[#171717] text-white border-[#171717]' : 'bg-white text-[#666B66] border-black/[0.08]'"
                            class="shrink-0 rounded-full border px-4 py-1.5 transition"
                        >{{ __('taploop.all') }}</button>
                        @foreach ($categories as $cat)
                            <button
                                type="button"
                                @click="activeCategory = '{{ $cat->id }}'"
                                :class="activeCategory === '{{ $cat->id }}' ? 'bg-[#171717] text-white border-[#171717]' : 'bg-white text-[#666B66] border-black/[0.08]'"
                                class="shrink-0 rounded-full border px-4 py-1.5 transition"
                            >{{ $cat->name }}</button>
                        @endforeach
                    </div>

                    <div class="inline-flex items-center gap-1 rounded-full border border-black/[0.08] bg-white p-0.5 text-[11px] font-semibold">
                        <button type="button" @click="dietFilter = 'all'" :class="dietFilter === 'all' ? 'bg-[#171717] text-white' : 'text-[#666B66]'" class="rounded-full px-3 py-1 transition">All Items</button>
                        <button type="button" @click="dietFilter = 'veg'" :class="dietFilter === 'veg' ? 'bg-[#28A669] text-white' : 'text-[#666B66]'" class="rounded-full px-3 py-1 transition">Veg Only</button>
                        <button type="button" @click="dietFilter = 'non_veg'" :class="dietFilter === 'non_veg' ? 'bg-rose-600 text-white' : 'text-[#666B66]'" class="rounded-full px-3 py-1 transition">Non-Veg</button>
                    </div>
                </div>

                <div class="space-y-5">
                    @foreach ($categories as $cat)
                        <div x-show="activeCategory === 'all' || activeCategory === '{{ $cat->id }}'" class="space-y-2.5">
                            <div class="flex items-center gap-2.5">
                                @if ($cat->image_url)
                                    <img src="{{ $cat->image_url }}" alt="{{ $cat->name }}" loading="lazy" decoding="async" class="h-8 w-8 shrink-0 rounded-full border border-black/[0.06] object-cover">
                                @endif
                                <h3 class="text-[16px] font-semibold text-[#171717]">{{ $cat->name }}</h3>
                            </div>

                            <div class="overflow-hidden rounded-[16px] border border-black/[0.06] bg-white divide-y divide-black/[0.05] shadow-[0_1px_3px_rgba(0,0,0,0.04)]">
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
                                        $isVegCompatible = $item->diet_type !== 'non_veg';
                                    @endphp
                                    <button
                                        type="button"
                                        @click='openMenuItem(@json($itemPayload))'
                                        x-show="(dietFilter === 'all' || (dietFilter === 'veg' ? @js($isVegCompatible) : @js($item->diet_type === 'non_veg'))) && (!menuQuery.trim() || @js(strtolower($item->name . ' ' . ($item->description ?? ''))).includes(menuQuery.trim().toLowerCase()))"
                                        class="flex w-full cursor-pointer items-center gap-3.5 px-4 py-3.5 text-left transition hover:bg-[#F5F4F0]/50 active:scale-[0.992]"
                                    >
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-2">
                                                <span class="flex h-3.5 w-3.5 shrink-0 items-center justify-center rounded-[3px] border {{ $item->diet_type === 'non_veg' ? 'border-rose-700' : 'border-[#28A669]' }}" title="{{ $item->diet_type }}">
                                                    <span class="h-1.5 w-1.5 rounded-full {{ $item->diet_type === 'non_veg' ? 'bg-rose-700' : 'bg-[#28A669]' }}"></span>
                                                </span>
                                                <p class="truncate text-[15px] font-semibold text-[#171717]">{{ $item->name }}</p>
                                            </div>
                                            @if ($item->description)
                                                <p class="mt-1 line-clamp-2 text-[12.5px] leading-relaxed text-[#666B66]">{{ $item->description }}</p>
                                            @endif
                                            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                                <span class="font-mono text-[13.5px] font-semibold text-[#171717]">₹{{ number_format((float) $item->price_inr, 0) }}</span>
                                                @if (!empty($variationsList))
                                                    <span class="rounded-full bg-[#FFF0DF] px-2 py-0.5 text-[10.5px] font-semibold text-[#B96210]">
                                                        {{ count($variationsList) }} {{ Str::plural('option', count($variationsList)) }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                        @if ($item->image_url)
                                            <img src="{{ $item->image_url }}" alt="{{ $item->name }}" loading="lazy" decoding="async" class="h-[68px] w-[68px] shrink-0 rounded-[12px] border border-black/[0.06] bg-[#F5F4F0] object-cover">
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="rounded-[16px] border border-black/[0.06] bg-white p-6 text-center text-[13px] text-[#666B66]">
                    Digital menu is being updated.
                </div>
            @endif
        </div>

        {{-- Product Detail Bottom Sheet --}}
        <div
            x-show="activeItem"
            x-cloak
            role="dialog"
            aria-modal="true"
            @click.self="activeItem = null"
            class="fixed inset-0 z-50 flex items-end justify-center bg-black/45 backdrop-blur-[2px] sm:items-center sm:p-4"
        >
            <div class="tl-sheet-enter tl-safe-bottom max-h-[90dvh] w-full max-w-[430px] overflow-y-auto rounded-t-[24px] bg-white shadow-2xl sm:rounded-[22px]">
                <template x-if="activeItem">
                    <div>
                        <div class="relative bg-[#F5F4F0]" x-show="activeItem.image_url">
                            <img :src="activeItem.image_url" :alt="activeItem.name" loading="lazy" decoding="async" class="h-56 w-full object-cover">
                            <button type="button" @click="activeItem = null" class="absolute top-3 right-3 flex h-8 w-8 items-center justify-center rounded-full bg-white/95 text-[#171717] shadow" aria-label="Close item details">✕</button>
                        </div>
                        <div class="p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="rounded border px-1.5 py-0.5 text-[10px] font-bold uppercase" :class="activeItem.diet_type === 'non_veg' ? 'border-rose-300 bg-rose-50 text-rose-800' : 'border-emerald-300 bg-[#E3F6EB] text-[#28A669]'" x-text="activeItem.diet_type === 'non_veg' ? 'Non-Veg' : (activeItem.diet_type === 'egg' ? 'Egg' : 'Veg')"></span>
                                        <span class="text-[11.5px] font-medium text-[#666B66]" x-text="activeItem.category"></span>
                                    </div>
                                    <h3 class="mt-1.5 text-[20px] font-semibold text-[#171717]" x-text="activeItem.name"></h3>
                                </div>
                                <button type="button" x-show="!activeItem.image_url" @click="activeItem = null" class="flex h-8 w-8 items-center justify-center rounded-full border border-black/[0.08] bg-[#F5F4F0] text-[#171717]" aria-label="Close item details">✕</button>
                            </div>
                            <p x-show="activeItem.description" class="mt-2 text-[13.5px] leading-relaxed text-[#666B66]" x-text="activeItem.description"></p>

                            <div class="mt-4" x-show="activeItem.variations && activeItem.variations.length > 0">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#666B66]">Portions &amp; Variations</p>
                                <div class="mt-2 space-y-2">
                                    <template x-for="(v, idx) in activeItem.variations" :key="idx">
                                        <button type="button" @click="selectedVariationIdx = idx" class="flex w-full items-center justify-between rounded-[12px] border px-3.5 py-3 text-left text-[13.5px] transition" :class="selectedVariationIdx === idx ? 'border-[#171717] bg-[#F5F4F0] font-semibold text-[#171717]' : 'border-black/[0.08] bg-white text-[#171717]'">
                                            <span x-text="v.name"></span>
                                            <span class="font-mono font-bold" x-text="'₹' + Number(v.price_inr).toLocaleString('en-IN')"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <div class="mt-5 flex items-center justify-between border-t border-black/[0.06] pt-4">
                                <div>
                                    <span class="text-[11px] uppercase tracking-wider text-[#666B66]">Menu Price</span>
                                    <p class="font-mono text-[19px] font-bold text-[#171717]" x-text="'₹' + Number((activeItem.variations && activeItem.variations[selectedVariationIdx]) ? activeItem.variations[selectedVariationIdx].price_inr : activeItem.price_inr).toLocaleString('en-IN')"></p>
                                </div>
                                <button type="button" @click="activeItem = null" class="rounded-[12px] bg-[#171717] px-5 py-2.5 text-[13px] font-semibold text-white transition active:scale-[0.98]">Back to Menu</button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- ================================================================
         SCREEN 4: GUEST WI-FI MINIMAL BOTTOM SHEET
         ================================================================ --}}
    <div
        x-show="sheet === 'wifi'"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-label="Connect to Wi-Fi"
        @click.self="closeSheet()"
        class="{{ $isPreview ? 'absolute inset-0 z-30' : 'fixed inset-0 z-50' }} flex items-end justify-center bg-black/45 backdrop-blur-[2px] sm:items-center sm:p-4"
    >
        <div class="tl-sheet-enter tl-safe-bottom w-full max-w-[430px] rounded-t-[24px] bg-white shadow-2xl sm:rounded-[22px]">
            <div class="flex items-center justify-between px-5 pt-3">
                <div class="w-8"></div>
                <div class="h-1 w-10 rounded-full bg-black/15"></div>
                <button type="button" @click="closeSheet()" class="flex h-8 w-8 items-center justify-center rounded-full bg-[#F5F4F0] text-[#171717]" aria-label="Close Wi-Fi details">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>

            <div class="p-5 pt-2">
                <div class="flex flex-col items-center text-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[#E3F6EB] text-[#28A669]">
                        <i data-lucide="wifi" class="h-6 w-6"></i>
                    </span>
                    <h2 class="mt-3 text-[20px] font-semibold text-[#171717]">Connect to Wi-Fi</h2>
                    <p class="mt-0.5 text-[12.5px] text-[#666B66]">{{ $tenant->name }} &middot; {{ $tenant->wifi_security ?: 'WPA2/WPA3' }}</p>
                </div>

                <dl class="mt-5 space-y-2.5">
                    <div class="rounded-[14px] bg-[#F5F4F0] p-3.5">
                        <dt class="text-[10.5px] font-semibold uppercase tracking-wider text-[#666B66]">Network Name</dt>
                        <dd class="mt-1 font-mono text-[15px] font-semibold text-[#171717]" x-text="isPreview && typeof wifiSsid !== 'undefined' ? wifiSsid : @js($tenant->wifi_ssid ?? 'Not configured')">{{ $tenant->wifi_ssid }}</dd>
                    </div>

                    @if ($tenant->wifi_password)
                        <div class="flex items-center justify-between gap-3 rounded-[14px] bg-[#F5F4F0] p-3.5">
                            <div class="min-w-0">
                                <dt class="text-[10.5px] font-semibold uppercase tracking-wider text-[#666B66]">Password</dt>
                                <dd class="mt-1 truncate font-mono text-[15px] font-semibold text-[#171717]">{{ $tenant->wifi_password }}</dd>
                            </div>
                            <button
                                type="button"
                                @click="copyWifiPassword(@js($tenant->wifi_password))"
                                class="shrink-0 rounded-[10px] bg-[#28A669] px-3.5 py-2 text-[12.5px] font-semibold text-white transition active:scale-[0.98]"
                            >
                                <span x-text="wifiCopied ? 'Copied!' : '{{ __('taploop.copy_password') }}'"></span>
                            </button>
                        </div>
                    @endif
                </dl>

                <p class="mt-4 rounded-[12px] border border-black/[0.06] bg-[#FAFAFA] p-3.5 text-[12px] leading-relaxed text-[#666B66]">
                    {{ $tenant->wifi_note ?: __('taploop.wifi_manual_note') }}
                </p>
            </div>
        </div>
    </div>

    {{-- ================================================================
         SCREEN 5: FEEDBACK BOTTOM SHEET
         ================================================================ --}}
    <div
        x-show="sheet === 'feedback'"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-label="Share Feedback"
        @click.self="closeSheet()"
        class="{{ $isPreview ? 'absolute inset-0 z-30' : 'fixed inset-0 z-50' }} flex items-end justify-center bg-black/45 backdrop-blur-[2px] sm:items-center sm:p-4"
    >
        <div class="tl-sheet-enter tl-safe-bottom max-h-[92dvh] w-full max-w-[430px] overflow-y-auto rounded-t-[24px] bg-white shadow-2xl sm:rounded-[22px]">
            <div class="sticky top-0 z-10 flex items-center justify-between border-b border-black/[0.05] bg-white/95 px-5 pb-3 pt-2.5 backdrop-blur">
                <div class="w-8"></div>
                <div class="h-1 w-10 rounded-full bg-black/15"></div>
                <button type="button" @click="closeSheet()" class="flex h-8 w-8 items-center justify-center rounded-full bg-[#F5F4F0] text-[#171717]" aria-label="Close feedback">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>

            <div class="p-5" x-data="{ rating: 5, anon: false }">
                @if ($feedbackSubmitted)
                    <div class="mb-4 rounded-[14px] border border-[#28A669]/30 bg-[#E3F6EB]/60 p-4">
                        <div class="flex items-center gap-2 text-[#171717]">
                            <i data-lucide="check-circle-2" class="h-5 w-5 text-[#28A669]"></i>
                            <p class="text-[14px] font-semibold">Thank you for your feedback</p>
                        </div>
                        <p class="mt-1 text-[12.5px] text-[#666B66]">{{ session('success') }}</p>
                    </div>
                @endif

                <div class="flex items-center gap-3">
                    @if ($tenant->logo_url)
                        <img src="{{ $tenant->logo_url }}" alt="{{ $tenant->name }}" class="h-11 w-11 shrink-0 rounded-full border border-black/[0.08] object-cover">
                    @else
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#E5EFFF] text-[#367CEA]">
                            <i data-lucide="message-square" class="h-5 w-5"></i>
                        </span>
                    @endif
                    <div>
                        <h2 class="text-[19px] font-semibold leading-tight text-[#171717]">How was your visit at {{ $tenant->name }}?</h2>
                        <p class="mt-0.5 text-[12px] text-[#666B66]">{{ __('taploop.private_feedback_note') }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('public.feedback', $tenant->slug) }}" class="mt-4 space-y-3.5">
                    @csrf
                    <input type="hidden" name="rating" :value="rating">
                    <input type="hidden" name="branch_id" value="{{ $branch?->id }}">

                    <div>
                        <label class="text-[11px] font-semibold uppercase tracking-wider text-[#666B66]">Rating</label>
                        <div class="mt-2 flex items-center gap-2">
                            <template x-for="star in 5" :key="star">
                                <button
                                    type="button"
                                    @click="rating = star"
                                    :class="star <= rating ? 'border-[#367CEA] bg-[#367CEA] text-white' : 'border-black/[0.08] bg-[#F5F4F0] text-[#666B66]'"
                                    class="flex h-11 w-11 items-center justify-center rounded-[12px] border text-[18px] font-bold transition active:scale-[0.95]"
                                    :aria-label="'Rate ' + star + ' stars'"
                                >&#9733;</button>
                            </template>
                        </div>
                    </div>

                    <div>
                        <label class="text-[11px] font-semibold uppercase tracking-wider text-[#666B66]">Written Feedback (Optional)</label>
                        <textarea name="comment" rows="3" placeholder="Tell {{ $tenant->name }} how your visit went..." class="mt-1.5 w-full rounded-[12px] border border-black/[0.08] bg-[#F5F4F0]/60 px-3.5 py-2.5 text-[13.5px] text-[#171717] outline-none placeholder:text-[#666B66]/70 focus:border-[#367CEA] focus:bg-white"></textarea>
                    </div>

                    <label class="flex items-center gap-2 text-[12.5px] font-medium text-[#666B66]">
                        <input type="checkbox" name="is_anonymous" value="1" x-model="anon" class="rounded border-black/20 text-[#367CEA]">
                        <span>{{ __('taploop.submit_anonymously') }}</span>
                    </label>

                    <div x-show="!anon" class="grid grid-cols-2 gap-2.5">
                        <input name="customer_name" type="text" placeholder="Name (optional)" class="w-full rounded-[10px] border border-black/[0.08] bg-[#F5F4F0]/60 px-3 py-2 text-[12.5px] outline-none focus:border-[#367CEA] focus:bg-white">
                        <input name="customer_phone" type="text" placeholder="Mobile (optional)" class="w-full rounded-[10px] border border-black/[0.08] bg-[#F5F4F0]/60 px-3 py-2 text-[12.5px] outline-none focus:border-[#367CEA] focus:bg-white">
                    </div>

                    <button
                        type="submit"
                        @if($isPreview) disabled @endif
                        class="flex h-12 w-full items-center justify-center rounded-[12px] bg-[#171717] text-[14px] font-semibold text-white transition active:scale-[0.985] hover:bg-[#2a2a2a] disabled:opacity-50"
                    >
                        Submit Feedback
                    </button>
                </form>

                @if ($initialShowGoogle && !empty($tenant->google_review_url))
                    <div class="mt-4 border-t border-black/[0.06] pt-3.5 text-center">
                        <a href="{{ $tenant->google_review_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-[12px] font-medium text-[#666B66] hover:text-[#171717]">
                            <span>Want to post a public review separately? Review on Google</span>
                            <i data-lucide="arrow-up-right" class="h-3.5 w-3.5"></i>
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ================================================================
         SCREEN 6: HOTEL GUEST SERVICES & CONCIERGE SCREEN
         ================================================================ --}}
    @if ($isHotel)
        <div
            x-show="screen === 'hotel'"
            x-cloak
            :class="navDir === 'back' ? 'tl-screen-back' : 'tl-screen-enter'"
            class="{{ $isPreview ? 'min-h-[540px] pb-8' : 'tl-safe-screen' }} bg-[#F5F4F0]"
        >
            <div class="tl-sticky-header sticky z-20 flex items-center justify-between border-b border-black/[0.06] bg-white/95 px-3 backdrop-blur">
                <button type="button" @click="goHome()" class="flex h-9 items-center gap-1.5 rounded-[10px] px-2 text-[13px] font-medium text-[#171717] transition hover:bg-[#F5F4F0]">
                    <i data-lucide="arrow-left" class="h-4 w-4"></i>
                    <span>Back</span>
                </button>
                <div class="flex min-w-0 items-center gap-2">
                    @if ($tenant->logo_url)
                        <img src="{{ $tenant->logo_url }}" alt="{{ $tenant->name }}" class="h-6 w-6 shrink-0 rounded-full object-cover">
                    @endif
                    <span class="truncate text-[15px] font-semibold text-[#171717]">Guest Services</span>
                </div>
                <div class="w-12"></div>
            </div>

            <div class="space-y-4 p-4">
                @if (!empty($hotelGallery))
                    <div class="space-y-2">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-[#666B66]">Property &amp; Rooms Gallery</p>
                        <div class="tl-no-scrollbar flex gap-2.5 overflow-x-auto pb-1">
                            @foreach ($hotelGallery as $gUrl)
                                <button type="button" @click="activeGalleryPhoto = @js($gUrl)" class="shrink-0 overflow-hidden rounded-[14px] border border-black/[0.06] bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                                    <img src="{{ $gUrl }}" alt="{{ $tenant->name }} room view" class="h-28 w-44 object-cover">
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="rounded-[16px] border border-black/[0.06] bg-white p-4 shadow-[0_1px_3px_rgba(0,0,0,0.04)]">
                    <h2 class="text-[17px] font-semibold text-[#171717]">{{ __('taploop.hotel_info_timings') }}</h2>
                    <dl class="mt-3 grid grid-cols-2 gap-2.5 text-[12px]">
                        <div class="rounded-[12px] bg-[#F5F4F0] p-3">
                            <dt class="font-medium text-[#666B66]">{{ __('taploop.breakfast_timings') }}</dt>
                            <dd class="mt-0.5 font-semibold text-[#171717]">{{ $industryConfig['breakfast_timings'] ?? '7:00 AM – 10:30 AM' }}</dd>
                        </div>
                        <div class="rounded-[12px] bg-[#F5F4F0] p-3">
                            <dt class="font-medium text-[#666B66]">Check-in / Check-out</dt>
                            <dd class="mt-0.5 font-semibold text-[#171717]">{{ $industryConfig['checkin_time'] ?? '2:00 PM' }} &middot; {{ $industryConfig['checkout_time'] ?? '11:00 AM' }}</dd>
                        </div>
                        <div class="rounded-[12px] bg-[#F5F4F0] p-3">
                            <dt class="font-medium text-[#666B66]">Reception Desk</dt>
                            <dd class="mt-0.5 font-mono text-[11.5px] font-semibold text-[#8254DC]">{{ $industryConfig['reception_phone'] ?: 'Dial 9 / Front Desk' }}</dd>
                        </div>
                        <div class="rounded-[12px] bg-[#F5F4F0] p-3">
                            <dt class="font-medium text-[#666B66]">Emergency Contact</dt>
                            <dd class="mt-0.5 font-semibold text-[#171717]">{{ $industryConfig['emergency_contact'] ?: 'Front Desk 24×7' }}</dd>
                        </div>
                    </dl>

                    @if (!empty($industryConfig['facilities']))
                        <div class="mt-4">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#666B66]">Property Facilities</p>
                            <ul class="mt-2 flex flex-wrap gap-1.5 text-[11.5px]">
                                @foreach ($industryConfig['facilities'] as $fac)
                                    <li class="rounded-full border border-black/[0.06] bg-[#F5F4F0] px-3 py-1 font-medium text-[#171717]">{{ $fac }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (!empty($industryConfig['services_directory']))
                        <div class="mt-4 space-y-2">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#666B66]">Concierge Directory</p>
                            @foreach ($industryConfig['services_directory'] as $svc)
                                <div class="rounded-[12px] border border-black/[0.05] bg-[#F5F4F0]/60 px-3.5 py-2.5 text-[12px]">
                                    <div class="flex items-center justify-between font-semibold text-[#171717]">
                                        <span>{{ $svc['name'] }}</span>
                                        <span class="font-mono text-[11px] text-[#8254DC]">{{ $svc['hours'] }}</span>
                                    </div>
                                    <p class="mt-0.5 text-[#666B66]">{{ $svc['note'] }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if (!empty($industryConfig['local_recommendations']))
                        <div class="mt-4 space-y-2 border-t border-black/[0.06] pt-3">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#666B66]">Guest Recommendations</p>
                            @foreach ($industryConfig['local_recommendations'] as $rec)
                                <div class="rounded-[12px] bg-[#F5F4F0]/70 px-3.5 py-2 text-[12px]">
                                    <p class="font-semibold text-[#171717]">{{ $rec['name'] ?? '' }}</p>
                                    @if (!empty($rec['note']))
                                        <p class="mt-0.5 text-[#666B66]">{{ $rec['note'] }}</p>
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

                <div class="rounded-[16px] border border-black/[0.06] bg-white p-4 shadow-[0_1px_3px_rgba(0,0,0,0.04)]">
                    @if ($verifiedStay)
                        <div class="flex items-center justify-between border-b border-black/[0.06] pb-3">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#8254DC]">Stay Verified</span>
                                <h3 class="mt-0.5 text-[15px] font-semibold text-[#171717]">Room {{ $verifiedStay->room_number }} &middot; {{ $verifiedStay->guest_name }}</h3>
                            </div>
                            <form method="POST" action="{{ route('public.hotel.clear', $tenant->slug) }}">
                                @csrf
                                <button type="submit" class="text-[12px] font-medium text-[#666B66] hover:underline">Lock</button>
                            </form>
                        </div>

                        <form method="POST" action="{{ route('public.hotel.request', $tenant->slug) }}" class="mt-3.5 space-y-3">
                            @csrf
                            <div>
                                <label class="text-[11px] font-semibold uppercase tracking-wider text-[#666B66]">Request Type</label>
                                <select name="request_type" required class="mt-1 w-full rounded-[10px] border border-black/[0.08] bg-[#F5F4F0]/60 px-3 py-2 text-[13px] outline-none">
                                    @if ($industryConfig['housekeeping_enabled'] ?? true)<option value="housekeeping">Housekeeping</option>@endif
                                    @if ($industryConfig['room_service_enabled'] ?? true)<option value="room_service">Room Service</option>@endif
                                    @if ($industryConfig['maintenance_enabled'] ?? true)<option value="maintenance">Maintenance</option>@endif
                                </select>
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold uppercase tracking-wider text-[#666B66]">Request Summary</label>
                                <input name="title" type="text" required placeholder="e.g. Fresh towels / Ice / AC check" class="mt-1 w-full rounded-[10px] border border-black/[0.08] bg-[#F5F4F0]/60 px-3 py-2 text-[13px] outline-none">
                            </div>
                            <div>
                                <label class="text-[11px] font-semibold uppercase tracking-wider text-[#666B66]">Notes (Optional)</label>
                                <textarea name="details" rows="2" class="mt-1 w-full rounded-[10px] border border-black/[0.08] bg-[#F5F4F0]/60 px-3 py-2 text-[13px] outline-none"></textarea>
                            </div>
                            <button type="submit" class="flex h-11 w-full items-center justify-center rounded-[12px] bg-[#8254DC] text-[13.5px] font-semibold text-white transition active:scale-[0.985]">{{ __('taploop.submit_room_request') }}</button>
                        </form>

                        @if ($verifiedStay->requests->isNotEmpty())
                            <div class="mt-4 space-y-2 border-t border-black/[0.06] pt-3 text-[12px]">
                                <p class="font-semibold uppercase tracking-wider text-[#666B66]">Your Stay Requests</p>
                                @foreach ($verifiedStay->requests->take(5) as $hr)
                                    @php
                                        $reqTone = match ($hr->status) {
                                            'accepted' => 'border-sky-200 bg-sky-50 text-sky-800',
                                            'in_progress' => 'border-amber-200 bg-amber-50 text-amber-800',
                                            'completed' => 'border-emerald-200 bg-[#E3F6EB] text-[#28A669]',
                                            'cancelled' => 'border-stone-200 bg-stone-100 text-stone-500',
                                            default => 'border-purple-200 bg-[#F0E8FC] text-[#8254DC]',
                                        };
                                    @endphp
                                    <div class="flex items-center justify-between rounded-[10px] bg-[#F5F4F0] px-3 py-2">
                                        <span class="font-medium text-[#171717]">{{ $hr->title }}</span>
                                        <span class="rounded-[6px] border px-2 py-0.5 text-[10px] font-bold uppercase {{ $reqTone }}">{{ str_replace('_', ' ', $hr->status) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @else
                        <h3 class="text-[16px] font-semibold text-[#171717]">{{ __('taploop.room_requests_title') }}</h3>
                        <p class="mt-1 text-[12px] text-[#666B66]">Enter your Room Number and Stay Access Code provided at check-in to submit in-room requests.</p>
                        @if ($errors->has('room_number') || $errors->has('stay_access_code'))
                            <p class="mt-2 text-[12px] font-medium text-rose-600">{{ $errors->first() }}</p>
                        @endif
                        <form method="POST" action="{{ route('public.hotel.verify', $tenant->slug) }}" class="mt-3 space-y-2.5">
                            @csrf
                            <div class="grid grid-cols-2 gap-2">
                                <input name="room_number" type="text" required placeholder="Room Number" class="w-full rounded-[10px] border border-black/[0.08] bg-[#F5F4F0]/60 px-3 py-2 text-[12.5px] outline-none">
                                <input name="stay_access_code" type="text" required placeholder="Stay Access Code" class="w-full rounded-[10px] border border-black/[0.08] bg-[#F5F4F0]/60 px-3 py-2 font-mono text-[12.5px] uppercase outline-none">
                            </div>
                            <button type="submit" @if($isPreview) disabled @endif class="flex h-11 w-full items-center justify-center rounded-[12px] bg-[#8254DC] text-[13px] font-semibold text-white transition active:scale-[0.985] disabled:opacity-50">{{ __('taploop.verify_stay_btn') }}</button>
                        </form>
                    @endif
                </div>

                @if ($program && ($config['show_loyalty'] ?? true))
                    <button type="button" @click="openSheet('rewards')" class="flex min-h-[60px] w-full items-center gap-3.5 rounded-[14px] border border-black/[0.06] bg-white px-3.5 py-2.5 text-left shadow-[0_1px_3px_rgba(17,24,20,0.04)] transition hover:bg-[#FCFCFB]">
                        <span class="flex h-[40px] w-[40px] shrink-0 items-center justify-center rounded-full bg-[#FCE8EF] text-[#E44770]">
                            <i data-lucide="heart" class="h-[20px] w-[20px]"></i>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-[15px] font-medium text-[#171717]">{{ $program->name }}</span>
                            <span class="block text-[11.5px] text-[#666B66]">Guest Loyalty Privileges</span>
                        </span>
                        <i data-lucide="chevron-right" class="h-4 w-4 text-[#9CA3AF]"></i>
                    </button>
                @endif
            </div>
        </div>
    @endif

    @if (! $isPreview)
        {{-- iOS Safari Add to Home Screen Helper Sheet --}}
        <div
            x-show="$store.pwa.iosInstallSheetOpen"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-label="Add {{ $tenant->name }} to Home Screen"
            class="fixed inset-0 z-50 flex items-end justify-center bg-black/45 p-4 backdrop-blur-[2px]"
            @click.self="$store.pwa.iosInstallSheetOpen = false"
        >
            <div class="tl-sheet-enter tl-safe-bottom w-full max-w-[400px] rounded-[22px] bg-white p-5 shadow-2xl">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-[18px] font-semibold text-[#171717]">Add {{ $tenant->name }}</h3>
                    <button type="button" @click="$store.pwa.iosInstallSheetOpen = false" class="flex h-8 w-8 items-center justify-center rounded-full bg-[#F5F4F0] text-[#171717]" aria-label="Close">
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                </div>
                <p class="mt-2 text-[13px] leading-relaxed text-[#666B66]">
                    Save {{ $tenant->name }} to your iPhone Home Screen for standalone access next time:
                </p>
                <ol class="mt-3 space-y-2 rounded-[14px] bg-[#F5F4F0] p-3.5 text-[12.5px] text-[#171717]">
                    <li class="flex items-center gap-2"><i data-lucide="share" class="h-4 w-4 shrink-0 text-[#123C32]"></i><span>1. Tap Safari's <strong>Share</strong> icon in the bar.</span></li>
                    <li class="flex items-center gap-2"><i data-lucide="plus-square" class="h-4 w-4 shrink-0 text-[#123C32]"></i><span>2. Choose <strong>Add to Home Screen</strong>.</span></li>
                    <li class="flex items-center gap-2"><i data-lucide="check" class="h-4 w-4 shrink-0 text-[#123C32]"></i><span>3. Tap <strong>Add</strong> to open as a standalone web app.</span></li>
                </ol>
            </div>
        </div>
    @endif

    @if ($hasGames)
        <x-customer.mini-games :tenant="$tenant" :is-preview="$isPreview" />
    @endif
</div>
