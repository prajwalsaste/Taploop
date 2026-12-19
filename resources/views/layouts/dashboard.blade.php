@extends('layouts.app')

@section('body')
@php
    $user = auth()->user();
    $tenant = $user?->tenant;
    $isSuperAdmin = $user?->isSuperAdmin();
    $planService = $tenant ? app(\App\Services\PlanFeatureService::class) : null;
@endphp

<div x-data="{ sidebarOpen: false }" class="min-h-screen bg-[#F7F7F5] lg:flex">
    <div
        x-show="sidebarOpen"
        x-cloak
        @click="sidebarOpen = false"
        class="no-print fixed inset-0 z-40 bg-stone-950/50 backdrop-blur-xs lg:hidden"
    ></div>

    {{-- Sidebar --}}
    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        class="no-print fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-stone-800 bg-[#0F1714] text-stone-200 transition-transform duration-200 lg:static lg:translate-x-0 lg:shrink-0"
    >
        <div class="flex h-15 items-center justify-between border-b border-white/10 px-4">
            <a href="{{ $user->dashboardUrl() }}" class="flex items-center gap-2.5 min-w-0">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-white">
                    <i data-lucide="stamp" class="h-4 w-4"></i>
                </span>
                <div class="min-w-0">
                    <span class="block text-sm font-bold tracking-tight text-white">TapLoop</span>
                    <span class="block truncate text-[11px] text-stone-400">
                        {{ $isSuperAdmin ? 'Platform Admin' : ($tenant?->name ?? 'Merchant') }}
                    </span>
                </div>
            </a>
            <button type="button" @click="sidebarOpen = false" class="rounded-lg p-1.5 text-stone-400 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Close sidebar">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
        </div>

        <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4 text-[13px]">
            @if ($isSuperAdmin)
                <div class="space-y-0.5">
                    <p class="px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-widest text-stone-500">Platform</p>
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('admin.dashboard') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                        <i data-lucide="layout-dashboard" class="h-4 w-4"></i> Overview &amp; Health
                    </a>
                    <a href="{{ route('admin.businesses.index') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('admin.businesses.index', 'admin.businesses.show', 'admin.businesses.edit') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                        <i data-lucide="building-2" class="h-4 w-4"></i> Businesses
                    </a>
                    <a href="{{ route('admin.businesses.create') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('admin.businesses.create') ? 'bg-emerald-600 text-white' : 'text-emerald-300 hover:bg-emerald-500/15 hover:text-emerald-200' }}">
                        <i data-lucide="plus-circle" class="h-4 w-4"></i> Add Business
                    </a>
                    <a href="{{ route('admin.branches') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('admin.branches') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                        <i data-lucide="store" class="h-4 w-4"></i> Branches
                    </a>
                    <a href="{{ route('admin.users') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('admin.users') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                        <i data-lucide="users" class="h-4 w-4"></i> Users
                    </a>
                </div>

                <div class="space-y-0.5">
                    <p class="px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-widest text-stone-500">Operations</p>
                    <a href="{{ route('admin.plans') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('admin.plans') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                        <i data-lucide="credit-card" class="h-4 w-4"></i> Plans &amp; Billing
                    </a>
                    <a href="{{ route('admin.nfc') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('admin.nfc') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                        <i data-lucide="radio" class="h-4 w-4"></i> NFC Inventory
                    </a>
                    <a href="{{ route('admin.support') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('admin.support') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                        <i data-lucide="help-circle" class="h-4 w-4"></i> Support &amp; Leads
                    </a>
                    <a href="{{ route('admin.audit') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('admin.audit') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                        <i data-lucide="history" class="h-4 w-4"></i> Audit Logs
                    </a>
                    <a href="{{ route('admin.settings') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('admin.settings') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                        <i data-lucide="settings" class="h-4 w-4"></i> Settings &amp; APIs
                    </a>
                </div>
            @else
                @if ($user->role->canManageTenant())
                    <div class="space-y-0.5">
                        <p class="px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-widest text-stone-500">Operations</p>
                        <a href="{{ route('merchant.dashboard') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('merchant.dashboard') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                            <i data-lucide="layout-dashboard" class="h-4 w-4"></i> Overview
                        </a>
                        <a href="{{ route('merchant.insights.index') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('merchant.insights.*') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                            <i data-lucide="trending-up" class="h-4 w-4"></i> Insights &amp; ROI
                        </a>
                        @if ($user->isBusinessOwner())
                            <a href="{{ route('merchant.experience.edit') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('merchant.experience.*') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                                <i data-lucide="smartphone" class="h-4 w-4"></i> Experience Builder
                            </a>
                        @endif
                        <a href="{{ route('merchant.menu.index') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('merchant.menu.*') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                            <i data-lucide="utensils" class="h-4 w-4"></i> Digital Menu
                        </a>
                        <a href="{{ route('merchant.qr.index') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('merchant.qr.*') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                            <i data-lucide="qr-code" class="h-4 w-4"></i> NFC &amp; QR Tags
                        </a>
                        <a href="{{ route('merchant.feedback.index') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('merchant.feedback.*') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                            <i data-lucide="message-square" class="h-4 w-4"></i> Reviews &amp; Wi-Fi
                        </a>
                        @if ($tenant?->isHotel())
                            <a href="{{ route('merchant.hotel.index') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('merchant.hotel.*') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                                <i data-lucide="building-2" class="h-4 w-4"></i> Hotel Stays &amp; Requests
                            </a>
                        @endif
                    </div>

                    <div class="space-y-0.5">
                        <p class="px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-widest text-stone-500">Loyalty &amp; CRM</p>
                        <a href="{{ route('merchant.programs.index') }}" class="flex items-center justify-between rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('merchant.programs.*') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                            <span class="flex items-center gap-2.5"><i data-lucide="award" class="h-4 w-4"></i> Loyalty &amp; Offers</span>
                            @if ($planService && !$planService->hasFeature($tenant, 'digital_loyalty'))
                                <i data-lucide="lock" class="h-3.5 w-3.5 text-amber-400"></i>
                            @endif
                        </a>
                        <a href="{{ route('merchant.customers.index') }}" class="flex items-center justify-between rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('merchant.customers.*') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                            <span class="flex items-center gap-2.5"><i data-lucide="users" class="h-4 w-4"></i> Customer CRM</span>
                            @if ($planService && !$planService->hasFeature($tenant, 'customer_crm'))
                                <i data-lucide="lock" class="h-3.5 w-3.5 text-amber-400"></i>
                            @endif
                        </a>
                        <a href="{{ route('merchant.campaigns.index') }}" class="flex items-center justify-between rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('merchant.campaigns.*') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                            <span class="flex items-center gap-2.5"><i data-lucide="send" class="h-4 w-4"></i> Campaigns</span>
                            @if ($planService && !$planService->hasFeature($tenant, 'customer_crm'))
                                <i data-lucide="lock" class="h-3.5 w-3.5 text-amber-400"></i>
                            @endif
                        </a>
                        <a href="{{ route('merchant.transactions.index') }}" class="flex items-center justify-between rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('merchant.transactions.*') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                            <span class="flex items-center gap-2.5"><i data-lucide="history" class="h-4 w-4"></i> Transactions</span>
                            @if ($planService && !$planService->hasFeature($tenant, 'customer_crm'))
                                <i data-lucide="lock" class="h-3.5 w-3.5 text-amber-400"></i>
                            @endif
                        </a>
                        <a href="{{ route('merchant.analytics.index') }}" class="flex items-center justify-between rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('merchant.analytics.*') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                            <span class="flex items-center gap-2.5"><i data-lucide="bar-chart-3" class="h-4 w-4"></i> Retention Charts</span>
                            @if ($planService && !$planService->hasFeature($tenant, 'advanced_analytics'))
                                <i data-lucide="lock" class="h-3.5 w-3.5 text-amber-400"></i>
                            @endif
                        </a>
                    </div>

                    <div class="space-y-0.5">
                        <p class="px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-widest text-stone-500">Workspace</p>
                        <a href="{{ route('merchant.branches.index') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('merchant.branches.*') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                            <i data-lucide="store" class="h-4 w-4"></i> Branches
                        </a>
                        <a href="{{ route('merchant.team.index') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('merchant.team.*') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                            <i data-lucide="user-plus" class="h-4 w-4"></i> Staff &amp; Team
                        </a>
                        @if ($user->isBusinessOwner())
                            <a href="{{ route('merchant.setup') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('merchant.setup*') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                                <i data-lucide="palette" class="h-4 w-4"></i> Profile &amp; Privacy
                            </a>
                            <a href="{{ route('merchant.subscription.index') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('merchant.subscription.*') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                                <i data-lucide="zap" class="h-4 w-4"></i> Plan &amp; Billing
                            </a>
                        @endif
                        <a href="{{ route('merchant.support.index') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 font-medium transition {{ request()->routeIs('merchant.support.*') ? 'bg-white/10 text-white' : 'text-stone-400 hover:bg-white/5 hover:text-white' }}">
                            <i data-lucide="help-circle" class="h-4 w-4"></i> Support
                        </a>
                    </div>
                @endif

                <div class="pt-1">
                    <p class="px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-widest text-stone-500">Counter POS</p>
                    <a href="{{ route('staff.scanner') }}" class="flex items-center gap-2.5 rounded-lg px-2.5 py-2.5 font-semibold transition {{ request()->routeIs('staff.scanner*') ? 'bg-emerald-600 text-white' : 'bg-white/5 text-emerald-300 hover:bg-white/10' }}">
                        <i data-lucide="scan-line" class="h-4 w-4"></i> Staff QR Scanner
                    </a>
                </div>
            @endif
        </nav>

        <div class="border-t border-white/10 p-3">
            <div class="flex items-center gap-2.5 rounded-lg bg-white/5 p-2.5">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-emerald-600/20 text-xs font-bold text-emerald-300">
                    {{ $user->initials() }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs font-semibold text-white">{{ $user->name }}</p>
                    <p class="truncate text-[11px] text-stone-400">{{ $user->role->label() }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Sign out" class="rounded-md p-1.5 text-stone-400 transition hover:bg-white/10 hover:text-white">
                        <i data-lucide="log-out" class="h-4 w-4"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Main Content Area --}}
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="no-print sticky top-0 z-30 flex h-15 items-center justify-between border-b border-stone-200 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <button type="button" @click="sidebarOpen = true" class="rounded-lg border border-stone-200 p-2 text-stone-600 hover:bg-stone-50 lg:hidden" aria-label="Open menu">
                    <i data-lucide="menu" class="h-4 w-4"></i>
                </button>
                <div class="min-w-0">
                    <h1 class="truncate text-base font-bold tracking-tight text-stone-950">@yield('page_title', 'Dashboard')</h1>
                    @hasSection('page_subtitle')
                        <p class="hidden truncate text-xs text-stone-500 sm:block">@yield('page_subtitle')</p>
                    @endif
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                @if ($tenant)
                    <a href="{{ $tenant->publicUrl() }}" target="_blank" class="hidden items-center gap-1.5 rounded-lg border border-stone-200 bg-white px-3 py-1.5 text-xs font-semibold text-stone-700 hover:bg-stone-50 md:inline-flex">
                        <i data-lucide="external-link" class="h-3.5 w-3.5 text-emerald-700"></i>
                        <span>Live Page</span>
                    </a>
                    <span class="hidden rounded-md border border-stone-200 bg-stone-50 px-2.5 py-1 text-[11px] font-bold uppercase text-stone-700 sm:inline-block">
                        {{ $tenant->plan }}
                    </span>
                @endif

                {{-- In-App Notifications Bell --}}
                <div
                    x-data="{
                        open: false,
                        unread: {{ $user->unreadNotifications()->count() }},
                        items: [],
                        loading: false,
                        async load() {
                            this.open = !this.open;
                            if (!this.open) return;
                            this.loading = true;
                            try {
                                const res = await fetch(@js(route('notifications.index')), { headers: { 'Accept': 'application/json' } });
                                const data = await res.json();
                                if (data.ok) {
                                    this.items = data.items;
                                    this.unread = data.unread_count;
                                }
                            } finally {
                                this.loading = false;
                            }
                        },
                        async markAllRead() {
                            await fetch(@js(route('notifications.read_all')), {
                                method: 'POST',
                                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) }
                            });
                            this.unread = 0;
                            this.items = this.items.map(i => ({ ...i, read_at: 'now' }));
                        }
                    }"
                    @click.outside="open = false"
                    class="relative"
                >
                    <button type="button" @click="load()" class="relative flex h-9 w-9 items-center justify-center rounded-lg border border-stone-200 bg-white text-stone-600 hover:bg-stone-50" aria-label="Notifications">
                        <i data-lucide="bell" class="h-4 w-4"></i>
                        <span x-show="unread > 0" x-cloak class="absolute -top-1 -right-1 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-emerald-600 px-1 text-[10px] font-bold text-white" x-text="unread"></span>
                    </button>

                    <div x-show="open" x-cloak class="absolute right-0 mt-2 w-80 overflow-hidden rounded-xl border border-stone-200 bg-white shadow-xl z-50">
                        <div class="flex items-center justify-between border-b border-stone-100 px-3.5 py-2.5">
                            <span class="text-xs font-bold text-stone-900">Notifications</span>
                            <button type="button" x-show="unread > 0" @click="markAllRead()" class="text-[11px] font-semibold text-emerald-700 hover:underline">Mark all read</button>
                        </div>
                        <div class="max-h-72 overflow-y-auto divide-y divide-stone-100">
                            <p x-show="loading" class="p-4 text-center text-xs text-stone-400">Loading...</p>
                            <p x-show="!loading && items.length === 0" class="p-4 text-center text-xs text-stone-500">No notifications yet.</p>
                            <template x-for="item in items" :key="item.id">
                                <div class="px-3.5 py-2.5 text-xs" :class="item.read_at ? 'bg-white' : 'bg-emerald-50/40'">
                                    <p class="font-bold text-stone-900" x-text="item.title"></p>
                                    <p class="mt-0.5 text-stone-600" x-text="item.message"></p>
                                    <p class="mt-1 text-[10px] text-stone-400" x-text="item.created_human"></p>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                @yield('header_actions')
            </div>
        </header>

        <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-7xl">
                @if (session(\App\Http\Controllers\SupportSessionController::SESSION_IMPERSONATOR_ID))
                    <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-950">
                        <div class="flex items-start gap-2.5">
                            <i data-lucide="shield-alert" class="mt-0.5 h-4 w-4 shrink-0 text-amber-700"></i>
                            <div>
                                <p class="font-semibold">
                                    Audited Support Session active for {{ $user->tenant?->name ?? 'Business' }}
                                </p>
                                <p class="mt-0.5 text-amber-800">
                                    Operator: {{ session(\App\Http\Controllers\SupportSessionController::SESSION_IMPERSONATOR_NAME) }} · Started {{ session(\App\Http\Controllers\SupportSessionController::SESSION_STARTED_AT) }} · Reason: {{ session(\App\Http\Controllers\SupportSessionController::SESSION_REASON) }}
                                </p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('support_session.exit') }}">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-amber-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-amber-950">
                                <i data-lucide="log-out" class="h-3.5 w-3.5"></i> Exit Support Session
                            </button>
                        </form>
                    </div>
                @endif

                @if ($user->isBusinessOwner() && ! $user->hasVerifiedEmail())
                    <div class="no-print mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-950">
                        <span><strong>Verify your business email ({{ $user->email }}):</strong> Confirm ownership to unlock workspace recovery and GST notifications.</span>
                        <form method="POST" action="{{ route('verification.send') }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-amber-900 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-amber-950">
                                Send Verification Link
                            </button>
                        </form>
                    </div>
                @endif
                @yield('content')
            </div>
        </main>
    </div>
</div>
@endsection
