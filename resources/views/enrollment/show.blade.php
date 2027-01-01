@extends('layouts.app')

@section('title', 'Join ' . $tenant->name . ' — TapLoop')
@section('theme_color', $tenant->derivePalette()['primary'] ?? '#292420')
@section('body_class', 'min-h-full bg-[#F8F5EF] text-[#292420] tl-pwa-mobile tl-mobile-keyboard-target')

@section('pwa_head')
    <meta name="taploop-pwa" content="1">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="{{ route('pwa.manifest', ['business' => $tenant->slug]) }}">
@endsection

@section('body')
<div class="tl-dvh-shell tl-safe-top tl-safe-bottom bg-stone-100 md:px-4 md:py-12">
    <div class="mx-auto max-w-md overflow-hidden rounded-3xl border border-stone-200 bg-white shadow-2xl shadow-stone-900/10">
        <div class="relative bg-gradient-to-br {{ $program->themeGradientClass() }} p-6 text-white">
            <div class="flex items-center justify-between">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold backdrop-blur">
                    <i data-lucide="{{ $program->stamp_icon }}" class="h-3.5 w-3.5"></i>
                    {{ $tenant->name }}
                </span>
                @if ($branch)
                    <span class="text-xs font-medium text-white/75">{{ $branch->name }}</span>
                @endif
            </div>

            <h1 class="mt-4 text-2xl font-extrabold tracking-tight">{{ $program->name }}</h1>
            <p class="mt-1 text-sm text-white/80">{{ $program->description ?: $tenant->tagline }}</p>

            <div class="mt-5 rounded-2xl border border-white/15 bg-white/10 p-3.5 backdrop-blur">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-300">Goal: {{ $program->stamps_required }} Stamps</p>
                <p class="mt-0.5 text-sm font-bold text-white">{{ $program->reward_title }}</p>
            </div>
        </div>

        <div class="p-5 sm:p-6">
            @if ($errors->any())
                <div class="mb-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            @auth
                @if (auth()->user()->isCustomer())
                    <div class="text-center">
                        <p class="text-sm text-stone-600">Signed in as <strong class="text-stone-900">{{ auth()->user()->name }}</strong></p>
                        <form method="POST" action="{{ route('join.store', $token) }}" class="mt-4">
                            @csrf
                            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-emerald-600 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-emerald-600/20 hover:bg-emerald-700">
                                <span>Add Card to My Wallet</span>
                                <i data-lucide="arrow-right" class="h-4 w-4"></i>
                            </button>
                        </form>
                    </div>
                @else
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        You are currently signed in as <strong>{{ auth()->user()->role->label() }}</strong>. Sign out first to claim a customer loyalty card.
                        <form method="POST" action="{{ route('logout') }}" class="mt-3">
                            @csrf
                            <button type="submit" class="rounded-xl bg-stone-950 px-4 py-2 text-xs font-semibold text-white">Sign Out</button>
                        </form>
                    </div>
                @endif
            @else
                <x-customer.otp-flow
                    :join-token="$token"
                    :tenant-slug="$tenant->slug"
                    :tenant-name="$tenant->name"
                    :show-recovery="true"
                />
            @endauth
        </div>
    </div>
</div>
@endsection
