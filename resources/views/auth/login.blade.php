@extends('layouts.app')

@section('title', 'Sign In — TapLoop')

@section('body')
<div class="min-h-screen bg-[#F7F7F5] flex flex-col justify-center px-4 py-12 sm:px-6 lg:px-8">
    <div class="mx-auto w-full max-w-md">
        <a href="{{ route('landing') }}" class="flex items-center justify-center gap-2.5">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-700 text-white">
                <i data-lucide="stamp" class="h-4 w-4"></i>
            </span>
            <span class="text-lg font-extrabold tracking-tight text-stone-950">TapLoop</span>
        </a>
        <h1 class="mt-5 text-center text-2xl font-extrabold tracking-tight text-stone-950">Sign in to your workspace</h1>
        <p class="mt-1.5 text-center text-xs text-stone-600">
            New business? <a href="{{ route('register.business') }}" class="font-semibold text-emerald-700 hover:underline">Start 14-day trial</a>
            · <a href="{{ route('register.customer') }}" class="font-semibold text-stone-800 hover:underline">Customer signup</a>
        </p>
    </div>

    <div class="mx-auto mt-7 w-full max-w-md">
        <div class="tl-card p-6 sm:p-7">
            @if ($errors->any())
                <div class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="tl-label">Email Address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                        class="tl-input mt-1.5"
                        placeholder="you@company.com">
                </div>

                <div>
                    <label for="password" class="tl-label">Password</label>
                    <input id="password" name="password" type="password" required
                        class="tl-input mt-1.5"
                        placeholder="••••••••">
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="flex items-center gap-2 font-medium text-[#66736D]">
                        <input type="checkbox" name="remember" class="rounded border-[#E4E9E5] text-[#176B54] focus:ring-[#176B54]">
                        Keep me signed in for 30 days
                    </label>
                    <a href="{{ route('password.request') }}" class="font-semibold text-[#176B54] hover:underline">Forgot password?</a>
                </div>

                <button type="submit" class="tl-btn-dark w-full py-2.5">
                    <span>Sign In</span>
                    <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </button>
            </form>

            @if (app()->environment('local'))
                <div class="mt-6 border-t border-slate-100 pt-5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Quick-Fill Demo Accounts (Local)</p>
                    <div class="mt-2.5 grid grid-cols-2 gap-2 text-xs">
                        @php
                            $demos = [
                                ['label' => 'Super Admin', 'email' => 'admin@taploop.app', 'pass' => 'TapLoopAdmin!2026'],
                                ['label' => 'Owner (Verve Pro)', 'email' => 'maya@ververoasters.com', 'pass' => 'Password!2026'],
                                ['label' => 'Branch Mgr', 'email' => 'liam@ververoasters.com', 'pass' => 'Password!2026'],
                                ['label' => 'Staff (Verve)', 'email' => 'elena@ververoasters.com', 'pass' => 'Password!2026'],
                                ['label' => 'Owner (Kiko Starter)', 'email' => 'kenji@kikomatcha.com', 'pass' => 'Password!2026'],
                                ['label' => 'Customer Wallet', 'email' => 'chloe@example.com', 'pass' => 'Password!2026'],
                            ];
                        @endphp
                        @foreach ($demos as $demo)
                            <button
                                type="button"
                                onclick="document.getElementById('email').value='{{ $demo['email'] }}'; document.getElementById('password').value='{{ $demo['pass'] }}';"
                                class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-left font-medium text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50/60"
                            >
                                <span>{{ $demo['label'] }}</span>
                                <i data-lucide="zap" class="h-3.5 w-3.5 text-emerald-600"></i>
                            </button>
                        @endforeach
                    </div>
                    <p class="mt-3 text-center text-xs text-slate-500">
                        Customer? <a href="{{ route('customer.auth') }}" class="font-semibold text-emerald-700 hover:underline">Sign in with Mobile OTP →</a>
                    </p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
