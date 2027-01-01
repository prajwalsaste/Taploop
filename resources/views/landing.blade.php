@extends('layouts.app')

@section('title', 'TapLoop — Hospitality & Retail NFC/QR Loyalty & Guest Experience')

@section('body')
<div class="min-h-screen bg-[#F7F7F5] text-stone-900" x-data="{ demoModal: false, billing: 'monthly', demoMode: 'customer', openFaq: 0 }">
    {{-- Header --}}
    <header x-data="{ mobileNav: false, solOpen: false }" class="sticky top-0 z-40 border-b border-stone-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('landing') }}" class="flex shrink-0 items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-700 text-white">
                    <i data-lucide="stamp" class="h-4 w-4"></i>
                </span>
                <span class="text-base font-extrabold tracking-tight text-stone-950">TapLoop</span>
            </a>

            <nav class="hidden items-center gap-5 whitespace-nowrap text-sm font-medium text-stone-600 lg:flex xl:gap-7">
                <div class="relative" @mouseenter="solOpen = true" @mouseleave="solOpen = false">
                    <button type="button" class="inline-flex items-center gap-1 py-2 hover:text-stone-950">
                        <span>Solutions</span>
                        <i data-lucide="chevron-down" class="h-3.5 w-3.5"></i>
                    </button>
                    <div x-show="solOpen" x-cloak class="absolute left-0 top-full w-56 rounded-xl border border-stone-200 bg-white p-1.5 shadow-lg">
                        <a href="{{ route('solutions.show', 'cafes') }}" class="block rounded-lg px-3 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50">Cafes &amp; Coffee Bars</a>
                        <a href="{{ route('solutions.show', 'restaurants') }}" class="block rounded-lg px-3 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50">Restaurants &amp; Dining</a>
                        <a href="{{ route('solutions.show', 'hotels') }}" class="block rounded-lg px-3 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50">Hotels &amp; Hospitality</a>
                        <a href="{{ route('solutions.show', 'bakeries') }}" class="block rounded-lg px-3 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50">Bakeries &amp; Patisseries</a>
                        <a href="{{ route('solutions.show', 'salons') }}" class="block rounded-lg px-3 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50">Salons &amp; Studios</a>
                    </div>
                </div>
                <a href="#walkthrough" class="hover:text-stone-950">How It Works</a>
                <a href="#hardware" class="hidden hover:text-stone-950 xl:inline">NFC Stands</a>
                <a href="#pricing" class="hover:text-stone-950">Pricing</a>
                <a href="#faq" class="hover:text-stone-950">FAQ</a>
                <a href="#contact" class="hover:text-stone-950">Contact</a>
            </nav>

            <div class="hidden shrink-0 items-center gap-2 whitespace-nowrap md:flex">
                @auth
                    <a href="{{ auth()->user()->dashboardUrl() }}" class="tl-btn-dark">
                        <span>Open Workspace</span>
                        <i data-lucide="arrow-right" class="h-4 w-4"></i>
                    </a>
                @else
                    <a href="{{ route('customer.auth') }}" class="hidden rounded-lg px-2.5 py-2 text-xs font-semibold text-stone-600 hover:bg-stone-100 xl:inline-flex">Customer Wallet</a>
                    <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-stone-800 hover:bg-stone-100">Login</a>
                    <button type="button" @click="demoModal = true" class="tl-btn-secondary py-2 text-xs">Request Demo</button>
                    <a href="{{ route('register.business') }}" class="tl-btn-primary py-2">Start Trial</a>
                @endauth
            </div>

            <button type="button" @click="mobileNav = !mobileNav" class="rounded-lg border border-stone-200 p-2 text-stone-700 md:hidden" aria-label="Menu">
                <i data-lucide="menu" class="h-5 w-5"></i>
            </button>
        </div>

        <div x-show="mobileNav" x-cloak class="border-t border-stone-200 bg-white px-4 py-4 md:hidden">
            <div class="flex flex-col gap-2.5 text-sm font-medium text-stone-700">
                <a href="{{ route('solutions.show', 'cafes') }}" class="py-1">Cafes</a>
                <a href="{{ route('solutions.show', 'restaurants') }}" class="py-1">Restaurants</a>
                <a href="{{ route('solutions.show', 'hotels') }}" class="py-1">Hotels</a>
                <a href="{{ route('solutions.show', 'bakeries') }}" class="py-1">Bakeries</a>
                <a href="{{ route('solutions.show', 'salons') }}" class="py-1">Salons</a>
                <a href="#pricing" @click="mobileNav=false" class="py-1">Pricing</a>
                <div class="mt-2 grid gap-2 border-t border-stone-100 pt-3">
                    <a href="{{ route('login') }}" class="tl-btn-secondary">Login</a>
                    <a href="{{ route('register.business') }}" class="tl-btn-primary">Register Business</a>
                </div>
            </div>
        </div>
    </header>

    {{-- Commercial Product Hero --}}
    <section class="border-b border-stone-200 bg-white py-14 sm:py-20">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 sm:px-6 lg:grid-cols-12 lg:px-8">
            <div class="lg:col-span-6">
                <p class="text-xs font-semibold uppercase tracking-widest text-emerald-700">Hospitality &amp; Local Commerce Platform</p>
                <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-stone-950 sm:text-4xl lg:text-[42px] lg:leading-[1.12]">
                    Digital menus, NFC table hubs, and repeat-visit loyalty built for real counters.
                </h1>
                <p class="mt-4 max-w-xl text-base leading-relaxed text-stone-600">
                    TapLoop connects physical NFC stands and printed QR codes to your branded mobile guest page—replacing paper punch cards, cutting menu reprinting, surfacing service feedback early, and giving owners verified visit visibility at every counter.
                </p>

                <div class="mt-7 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <a href="{{ route('register.business') }}" class="tl-btn-primary px-5 py-3">
                        <span>Create Business Workspace</span>
                        <i data-lucide="arrow-right" class="h-4 w-4"></i>
                    </a>
                    <button type="button" @click="demoModal = true" class="tl-btn-secondary px-5 py-3">
                        <i data-lucide="calendar" class="h-4 w-4 text-emerald-700"></i>
                        <span>Request Guided Demo</span>
                    </button>
                </div>

                <dl class="mt-9 grid grid-cols-3 gap-4 border-t border-stone-200 pt-6 text-xs">
                    <div>
                        <dt class="font-semibold text-stone-900">App-less Mobile</dt>
                        <dd class="mt-0.5 text-stone-500">Opens directly in Safari &amp; Chrome</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-stone-900">Fast Stamp Verification</dt>
                        <dd class="mt-0.5 text-stone-500">Verify by QR scan or bill reference</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-stone-900">Multi-Tenant Isolation</dt>
                        <dd class="mt-0.5 text-stone-500">Per-branch roles &amp; row-locked rewards</dd>
                    </div>
                </dl>
            </div>

            {{-- Dual Product Visual: Owner Dashboard + Customer Mobile Screen --}}
            <div class="lg:col-span-6">
                <div class="rounded-xl border border-stone-200 bg-[#F7F7F5] p-4 sm:p-5">
                    <div class="mb-3 flex items-center justify-between">
                        <div class="inline-flex rounded-lg border border-stone-200 bg-white p-0.5 text-xs font-semibold">
                            <button type="button" @click="demoMode = 'customer'" :class="demoMode === 'customer' ? 'bg-stone-900 text-white' : 'text-stone-600'" class="rounded-md px-3 py-1.5 transition">Guest Mobile Page</button>
                            <button type="button" @click="demoMode = 'loyalty'" :class="demoMode === 'loyalty' ? 'bg-stone-900 text-white' : 'text-stone-600'" class="rounded-md px-3 py-1.5 transition">Digital Card</button>
                            <button type="button" @click="demoMode = 'owner'" :class="demoMode === 'owner' ? 'bg-stone-900 text-white' : 'text-stone-600'" class="rounded-md px-3 py-1.5 transition">Owner View</button>
                        </div>
                        <span class="font-mono text-[11px] text-stone-400">Interactive Preview</span>
                    </div>

                    {{-- Mode 1: Guest Mobile Experience --}}
                    <div x-show="demoMode === 'customer'" class="grid gap-4 sm:grid-cols-12">
                        <div class="overflow-hidden rounded-xl border border-stone-200 bg-white sm:col-span-7">
                            <div class="relative h-32 bg-stone-900">
                                <img src="https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=900&q=80" alt="Cafe espresso bar" class="h-full w-full object-cover opacity-80">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/80 to-transparent"></div>
                                <div class="absolute bottom-3 left-3.5 text-white">
                                    <p class="text-sm font-bold">Verve Roasters</p>
                                    <p class="text-[11px] text-white/80">SoHo Flagship · Table 04 NFC</p>
                                </div>
                            </div>
                            <div class="space-y-2.5 p-3.5 text-xs">
                                <div class="flex items-center justify-between rounded-lg border border-stone-200 bg-stone-50 px-3 py-2">
                                    <span class="font-semibold text-stone-900">Iced Oat Cortado</span>
                                    <span class="font-mono font-bold text-emerald-700">₹290</span>
                                </div>
                                <div class="flex items-center justify-between rounded-lg border border-stone-200 bg-stone-50 px-3 py-2">
                                    <span class="font-semibold text-stone-900">Pistachio Croissant</span>
                                    <span class="font-mono font-bold text-emerald-700">₹260</span>
                                </div>
                                <div class="flex items-center justify-between rounded-lg border border-stone-200 px-3 py-2">
                                    <span class="text-stone-600">Guest Wi-Fi: <strong class="font-mono text-stone-900">Verve_Guest_5G</strong></span>
                                    <span class="font-semibold text-emerald-700">Copy</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex flex-col justify-between rounded-xl border border-[#123C32]/20 bg-[#123C32] p-4 text-white sm:col-span-5">
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-[#E6C596]">Why Guests Use It</p>
                                <p class="mt-1.5 text-sm font-bold">Zero app store friction</p>
                                <p class="mt-1 text-xs leading-relaxed text-emerald-50/80">Menu browsing, Wi-Fi access, loyalty wallet, and private feedback load instantly in mobile Chrome or Safari.</p>
                            </div>
                            @php $demoBiz = $showcaseTenants->first(); @endphp
                            @if ($demoBiz)
                                <a href="{{ route('public.business', $demoBiz->slug) }}" class="mt-4 inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#C58A43] px-3 py-2 text-xs font-semibold text-white hover:bg-[#B27934]">
                                    <span>Open Live Demo</span>
                                    <i data-lucide="arrow-up-right" class="h-3.5 w-3.5"></i>
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- Mode 2: Digital Loyalty Card --}}
                    <div x-show="demoMode === 'loyalty'" x-cloak class="rounded-xl border border-[#123C32]/20 bg-[#123C32] p-5 text-white">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-[11px] uppercase tracking-wider text-[#E6C596]">Digital Loyalty Card</p>
                                <p class="text-base font-bold">Ananya Kulkarni · <span class="font-mono text-xs text-emerald-100/70">TL-DEMO-4092</span></p>
                            </div>
                            <span class="rounded-md bg-white/10 px-2.5 py-1 font-mono text-xs font-bold">6 / 8 Stamps</span>
                        </div>
                        <div class="mt-4 grid grid-cols-4 gap-2.5">
                            @for ($i = 1; $i <= 8; $i++)
                                <div class="flex h-11 items-center justify-center rounded-lg border {{ $i <= 6 ? 'border-[#C58A43]/70 bg-[#C58A43]/25 text-[#F6DFBE]' : 'border-white/15 bg-white/5 text-emerald-100/40' }}">
                                    <i data-lucide="{{ $i <= 6 ? 'coffee' : 'stamp' }}" class="h-4 w-4"></i>
                                </div>
                            @endfor
                        </div>
                        <div class="mt-4 flex items-center justify-between rounded-lg border border-[#C58A43]/40 bg-[#C58A43]/15 px-3.5 py-2.5 text-xs">
                            <span class="font-semibold text-[#F6DFBE]">Reward: Complimentary House Espresso</span>
                            <span class="font-mono font-bold text-[#E6C596]">1 READY</span>
                        </div>
                    </div>

                    {{-- Mode 3: Owner Dashboard Preview --}}
                    <div x-show="demoMode === 'owner'" x-cloak class="rounded-xl border border-[#E4E9E5] bg-white p-5">
                        <div class="flex items-center justify-between border-b border-[#E4E9E5] pb-3">
                            <div>
                                <p class="text-xs font-bold text-[#17221D]">Merchant Analytics</p>
                                <p class="text-[11px] text-[#66736D]">Distinguishes anonymous tag opens from staff-verified counter visits</p>
                            </div>
                            <span class="rounded-md bg-[#F4F8F6] px-2 py-0.5 text-[11px] font-bold text-[#123C32]">Live MySQL</span>
                        </div>
                        <div class="mt-4 grid grid-cols-3 gap-3 text-xs">
                            <div class="rounded-lg border border-[#E4E9E5] bg-[#F7F8F6] p-3">
                                <p class="text-[#66736D]">Tag Scans</p>
                                <p class="mt-1 font-mono text-base font-bold text-[#17221D]">Measured</p>
                            </div>
                            <div class="rounded-lg border border-[#E4E9E5] bg-[#F7F8F6] p-3">
                                <p class="text-[#66736D]">Verified Visits</p>
                                <p class="mt-1 font-mono text-base font-bold text-[#123C32]">Staff-Checked</p>
                            </div>
                            <div class="rounded-lg border border-[#E4E9E5] bg-[#F7F8F6] p-3">
                                <p class="text-[#66736D]">Redemptions</p>
                                <p class="mt-1 font-mono text-base font-bold text-[#17221D]">Row-Locked</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Operational Value Pillars --}}
    <section id="walkthrough" class="bg-[#F7F8F6] py-16 sm:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-widest text-[#176B54]">Built for Real Service Operations</p>
                <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-[#17221D] sm:text-3xl">Operational clarity from the first table tap to repeat reward redemption.</h2>
            </div>

            <div class="mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-4">
                <div class="tl-card p-5">
                    <span class="font-mono text-xs font-bold text-[#123C32]">01 · REPEAT VISITS</span>
                    <h3 class="mt-2 text-base font-bold text-[#17221D]">Replace lost paper cards</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-[#66736D]">Customers keep their stamp card in their mobile browser, recover it via +91 OTP, and never lose earned stamps.</p>
                </div>
                <div class="tl-card p-5">
                    <span class="font-mono text-xs font-bold text-[#123C32]">02 · ZERO REPRINTING</span>
                    <h3 class="mt-2 text-base font-bold text-[#17221D]">Live INR digital menus</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-[#66736D]">Update item prices, portion variations, photos, Veg/Non-Veg labels, and stock availability instantaneously.</p>
                </div>
                <div class="tl-card p-5">
                    <span class="font-mono text-xs font-bold text-[#123C32]">03 · EARLY FEEDBACK</span>
                    <h3 class="mt-2 text-base font-bold text-[#17221D]">Catch service issues privately</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-[#66736D]">Guests send 1–5 star ratings privately to managers—kept separate from unincentivized public Google reviews.</p>
                </div>
                <div class="tl-card p-5">
                    <span class="font-mono text-xs font-bold text-[#123C32]">04 · REAL TELEMETRY</span>
                    <h3 class="mt-2 text-base font-bold text-[#17221D]">Verify activity across branches</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-[#66736D]">Compare public QR/NFC opens against staff-verified counter stamps, voucher redemptions, and item views.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- NFC Smart Stand & Industry Solutions --}}
    <section id="hardware" class="border-y border-[#E4E9E5] bg-white py-16 sm:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid items-center gap-10 lg:grid-cols-12">
                <div class="overflow-hidden rounded-xl border border-[#E4E9E5] lg:col-span-5">
                    <img src="https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=1000&q=80" alt="Hospitality table experience" class="h-72 w-full object-cover sm:h-80">
                </div>
                <div class="lg:col-span-7">
                    <p class="text-xs font-semibold uppercase tracking-widest text-[#176B54]">NFC Smart Stands &amp; Industry Workflows</p>
                    <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-[#17221D] sm:text-3xl">Configured for cafes, restaurants, hotels, resorts, bakeries, and salons.</h2>
                    <p class="mt-3 text-sm leading-relaxed text-[#66736D]">
                        Every counter standee, table puck, or hotel room plaque links to a dedicated TapLoop URL. Public scans open the guest hub safely; staff verification protects stamp issuance, and hotel concierge requests require an active Stay Access Code.
                    </p>

                    <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <a href="{{ route('solutions.show', 'cafes') }}" class="rounded-lg border border-[#E4E9E5] bg-[#F7F8F6] p-3.5 transition hover:border-[#123C32]">
                            <p class="text-sm font-bold text-[#17221D]">Cafes</p>
                            <p class="mt-0.5 text-xs text-[#66736D]">Coffee stamps, Wi-Fi &amp; rush scanner →</p>
                        </a>
                        <a href="{{ route('solutions.show', 'restaurants') }}" class="rounded-lg border border-[#E4E9E5] bg-[#F7F8F6] p-3.5 transition hover:border-[#123C32]">
                            <p class="text-sm font-bold text-[#17221D]">Restaurants</p>
                            <p class="mt-0.5 text-xs text-[#66736D]">Table QR menus &amp; spend points →</p>
                        </a>
                        <a href="{{ route('solutions.show', 'hotels') }}" class="rounded-lg border border-[#E4E9E5] bg-[#F7F8F6] p-3.5 transition hover:border-[#123C32]">
                            <p class="text-sm font-bold text-[#17221D]">Hotels &amp; Resorts</p>
                            <p class="mt-0.5 text-xs text-[#66736D]">Room tags &amp; stay-verified requests →</p>
                        </a>
                        <a href="{{ route('solutions.show', 'bakeries') }}" class="rounded-lg border border-[#E4E9E5] bg-[#F7F8F6] p-3.5 transition hover:border-[#123C32]">
                            <p class="text-sm font-bold text-[#17221D]">Bakeries</p>
                            <p class="mt-0.5 text-xs text-[#66736D]">Visual bake menus &amp; box rewards →</p>
                        </a>
                        <a href="{{ route('solutions.show', 'salons') }}" class="rounded-lg border border-[#E4E9E5] bg-[#F7F8F6] p-3.5 transition hover:border-[#123C32]">
                            <p class="text-sm font-bold text-[#17221D]">Salons</p>
                            <p class="mt-0.5 text-xs text-[#66736D]">Visit milestones &amp; private feedback →</p>
                        </a>
                        <a href="{{ route('register.business') }}" class="rounded-lg border border-[#123C32]/25 bg-[#F4F8F6] p-3.5 transition hover:border-[#123C32]">
                            <p class="text-sm font-bold text-[#123C32]">Launch Your Storefront</p>
                            <p class="mt-0.5 text-xs text-[#176B54]">Self-serve business trial →</p>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Live Multi-Tenant Storefronts (Dynamic DB records) --}}
    @if ($showcaseTenants->isNotEmpty())
        <section class="bg-[#F7F8F6] py-16 sm:py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-widest text-[#176B54]">Published Customer Experiences</p>
                        <h2 class="mt-1.5 text-2xl font-extrabold tracking-tight text-[#17221D]">Same platform infrastructure. Distinct brand experiences.</h2>
                    </div>
                </div>

                <div class="mt-8 grid gap-6 md:grid-cols-3">
                    @foreach ($showcaseTenants as $tenant)
                        <div class="tl-card overflow-hidden">
                            <div class="relative h-44 bg-[#123C32]">
                                @if ($tenant->cover_image_url)
                                    <img src="{{ $tenant->cover_image_url }}" alt="{{ $tenant->name }}" class="h-full w-full object-cover">
                                @endif
                                <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/20 to-transparent"></div>
                                <div class="absolute bottom-3 left-4 right-4 text-white">
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-[#E6C596]">{{ $tenant->categoryLabel() }}</span>
                                    <h3 class="text-base font-bold">{{ $tenant->name }}</h3>
                                </div>
                            </div>
                            <div class="p-4">
                                <p class="text-xs leading-relaxed text-[#66736D]">{{ $tenant->tagline ?: 'Digital menu, loyalty pass, guest Wi-Fi and direct feedback.' }}</p>
                                <div class="mt-4 flex gap-2">
                                    <a href="{{ route('public.business', $tenant->slug) }}" class="tl-btn-primary flex-1 py-2 text-xs">Open Customer Page</a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Pricing --}}
    <section id="pricing" class="border-y border-[#E4E9E5] bg-white py-16 sm:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-[#176B54]">Transparent Subscription Plans</p>
                    <h2 class="mt-1.5 text-2xl font-extrabold tracking-tight text-[#17221D]">Dynamic INR plans synced with your workspace.</h2>
                </div>
                <div class="inline-flex rounded-lg border border-[#E4E9E5] bg-[#F7F8F6] p-1 text-xs font-semibold">
                    <button type="button" @click="billing = 'monthly'" :class="billing === 'monthly' ? 'bg-white text-[#17221D] shadow-2xs' : 'text-[#66736D]'" class="rounded-md px-3.5 py-1.5">Monthly</button>
                    <button type="button" @click="billing = 'yearly'" :class="billing === 'yearly' ? 'bg-white text-[#17221D] shadow-2xs' : 'text-[#66736D]'" class="rounded-md px-3.5 py-1.5">Yearly</button>
                </div>
            </div>

            <div class="mt-8 grid gap-6 lg:grid-cols-3">
                @foreach ($plans as $plan)
                    @php $featured = $plan->slug === 'growth'; @endphp
                    <div class="flex flex-col justify-between rounded-xl p-6 {{ $featured ? 'border-2 border-[#123C32] bg-[#123C32] text-white' : 'border border-[#E4E9E5] bg-[#F7F8F6] text-[#17221D]' }}">
                        <div>
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-bold">{{ $plan->name }}</h3>
                                @if ($featured)
                                    <span class="rounded bg-[#C58A43] px-2 py-0.5 text-[10px] font-bold uppercase text-white">Popular</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs {{ $featured ? 'text-emerald-100/80' : 'text-[#66736D]' }}">{{ $plan->tagline }}</p>
                            <div class="mt-5 flex items-baseline gap-1">
                                <span class="tabular-nums text-3xl font-extrabold" x-text="billing === 'monthly' ? '₹{{ number_format($plan->monthly_price_inr) }}' : '₹{{ number_format($plan->yearly_price_inr) }}'"></span>
                                <span class="text-xs {{ $featured ? 'text-emerald-100/70' : 'text-[#66736D]' }}" x-text="billing === 'monthly' ? '/month' : '/year'"></span>
                            </div>
                            <p class="mt-1 text-xs {{ $featured ? 'text-[#E6C596]' : 'text-[#176B54]' }}">Up to {{ $plan->max_branches }} {{ Str::plural('branch', $plan->max_branches) }} · {{ $plan->max_staff }} {{ Str::plural('staff seat', $plan->max_staff) }}</p>

                            <ul class="mt-5 space-y-2 text-xs">
                                @foreach ($plan->featureLabels() as $key => $label)
                                    @php $enabled = $plan->hasFeature($key); @endphp
                                    <li class="flex items-center gap-2 {{ $enabled ? '' : ($featured ? 'text-emerald-100/35 line-through' : 'text-[#66736D]/60 line-through') }}">
                                        <i data-lucide="{{ $enabled ? 'check' : 'x' }}" class="h-3.5 w-3.5 shrink-0 {{ $enabled ? ($featured ? 'text-[#E6C596]' : 'text-[#176B54]') : 'text-stone-400' }}"></i>
                                        <span>{{ $label }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <a href="{{ route('register.business') }}" class="mt-7 block rounded-lg py-2.5 text-center text-xs font-bold {{ $featured ? 'bg-[#C58A43] text-white hover:bg-[#B27934]' : 'border border-[#E4E9E5] bg-white text-[#17221D] hover:bg-stone-50' }}">
                            Start {{ $plan->trial_days }}-Day Trial
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- FAQ & Contact --}}
    <section id="faq" class="bg-[#F7F8F6] py-16 sm:py-20">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <h2 class="text-2xl font-extrabold tracking-tight text-[#17221D]">Frequently Asked Questions</h2>
            <div class="mt-6 space-y-2.5">
                @php
                    $faqs = [
                        ['q' => 'Does TapLoop require customers to install an app?', 'a' => 'No. NFC taps and QR scans open your branded customer hub directly in the mobile browser. Customers can view menus immediately and save their digital loyalty pass via passwordless email OTP.'],
                        ['q' => 'Can a public table QR or hotel room QR be abused to award stamps or submit fake room requests?', 'a' => 'No. Public tags only open your public storefront and count visits. Loyalty stamps can only be issued by authenticated staff, and hotel service requests require verifying an active Stay Access Code issued at check-in.'],
                        ['q' => 'How do staff prevent duplicate stamp claims on the same receipt?', 'a' => 'Staff can scan the customer QR pass and optionally enter the receipt number and INR amount—our backend blocks duplicate purchase references automatically.'],
                        ['q' => 'Do you incentivize Google reviews or hide negative ratings?', 'a' => 'No. Private feedback goes directly to your management inbox, while your official Google review link is shown separately without rewards or gating.'],
                    ];
                @endphp
                @foreach ($faqs as $idx => $faq)
                    <div class="tl-card">
                        <button type="button" @click="openFaq = openFaq === {{ $idx }} ? -1 : {{ $idx }}" class="flex w-full items-center justify-between px-5 py-4 text-left text-sm font-bold text-[#17221D]">
                            <span>{{ $faq['q'] }}</span>
                            <i data-lucide="chevron-down" class="h-4 w-4 text-[#66736D] transition" :class="openFaq === {{ $idx }} ? 'rotate-180' : ''"></i>
                        </button>
                        <div x-show="openFaq === {{ $idx }}" x-cloak class="border-t border-[#E4E9E5] px-5 py-3.5 text-sm leading-relaxed text-[#66736D]">
                            {{ $faq['a'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section id="contact" class="border-t border-[#E4E9E5] bg-white py-16">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 sm:px-6 lg:grid-cols-12 lg:px-8">
            <div class="lg:col-span-5">
                <p class="text-xs font-semibold uppercase tracking-widest text-[#176B54]">Contact &amp; Pilot Onboarding</p>
                <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-[#17221D]">Plan a rollout for your cafe, restaurant, or hotel.</h2>
                <p class="mt-3 text-sm leading-relaxed text-[#66736D]">Reach our team at <span class="font-semibold text-[#17221D]">support@taploop.app</span> or submit the form for NFC stand sizing and multi-branch setup.</p>
                <button type="button" @click="demoModal = true" class="tl-btn-secondary mt-5 text-xs">Request Guided Demo</button>
            </div>
            <div class="tl-card p-6 lg:col-span-7">
                <form method="POST" action="{{ route('landing.contact') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="type" value="contact">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="tl-label">Your Name</label>
                            <input name="name" type="text" required class="tl-input mt-1">
                        </div>
                        <div>
                            <label class="tl-label">Work Email</label>
                            <input name="email" type="email" required class="tl-input mt-1">
                        </div>
                        <div>
                            <label class="tl-label">Phone</label>
                            <input name="phone" type="text" class="tl-input mt-1">
                        </div>
                        <div>
                            <label class="tl-label">Business Name</label>
                            <input name="business_name" type="text" class="tl-input mt-1">
                        </div>
                    </div>
                    <div>
                        <label class="tl-label">Message</label>
                        <textarea name="message" rows="3" required class="tl-input mt-1" placeholder="Number of locations, tables, or rooms..."></textarea>
                    </div>
                    <button type="submit" class="tl-btn-primary">Send Message</button>
                </form>
            </div>
        </div>
    </section>

    {{-- Demo Modal --}}
    <div x-show="demoModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-[#17221D]/60 p-4">
        <div @click.away="demoModal = false" class="w-full max-w-md rounded-xl border border-[#E4E9E5] bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-bold text-[#17221D]">Request Live Demo</h3>
                <button type="button" @click="demoModal = false" class="rounded p-1 text-[#66736D] hover:bg-stone-100">✕</button>
            </div>
            <form method="POST" action="{{ route('landing.contact') }}" class="mt-4 space-y-3">
                @csrf
                <input type="hidden" name="type" value="demo">
                <input name="name" type="text" required placeholder="Full name" class="tl-input">
                <input name="email" type="email" required placeholder="Work email" class="tl-input">
                <input name="phone" type="text" placeholder="Mobile number" class="tl-input">
                <input name="business_name" type="text" required placeholder="Business / Hotel name" class="tl-input">
                <textarea name="message" rows="2" required placeholder="Which workflows would you like to review?" class="tl-input"></textarea>
                <button type="submit" class="tl-btn-primary w-full">Submit Request</button>
            </form>
        </div>
    </div>

    <footer class="border-t border-[#E4E9E5] bg-[#F7F8F6] py-8">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 text-xs text-[#66736D] sm:flex-row sm:px-6 lg:px-8">
            <span class="font-semibold text-[#17221D]">TapLoop SaaS</span>
            <div class="flex flex-wrap gap-5 font-medium text-[#66736D]">
                <a href="{{ route('solutions.show', 'cafes') }}" class="hover:text-[#17221D]">Cafes</a>
                <a href="{{ route('solutions.show', 'restaurants') }}" class="hover:text-[#17221D]">Restaurants</a>
                <a href="{{ route('solutions.show', 'hotels') }}" class="hover:text-[#17221D]">Hotels</a>
                <a href="{{ route('privacy.policy') }}" class="hover:text-[#17221D]">Privacy &amp; Data Policy</a>
                <a href="{{ route('login') }}" class="hover:text-[#17221D]">Portal Login</a>
            </div>
        </div>
    </footer>
</div>
@endsection
