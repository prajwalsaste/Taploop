@extends('layouts.app')

@section('title', 'Create Customer Wallet — TapLoop')

@section('body')
<div class="min-h-screen bg-slate-50 flex flex-col justify-center px-4 py-12 sm:px-6">
    <div class="mx-auto w-full max-w-md">
        <a href="{{ route('landing') }}" class="flex items-center justify-center gap-2.5">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-950 text-emerald-400">
                <i data-lucide="wallet" class="h-5 w-5"></i>
            </span>
            <span class="text-xl font-extrabold tracking-tight text-slate-950">TapLoop Wallet</span>
        </a>
        <h1 class="mt-6 text-center text-2xl font-extrabold text-slate-950">Create your loyalty wallet</h1>
        <p class="mt-1 text-center text-sm text-slate-600">Carry digital stamp cards from all your favorite local spots.</p>

        <div class="mt-7 rounded-3xl border border-slate-200 bg-white p-7 shadow-xl shadow-slate-900/5">
            @if ($errors->any())
                <div class="mb-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('register.customer.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Full Name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required
                        class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:bg-white">
                </div>
                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required
                        class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:bg-white">
                </div>
                <div>
                    <label for="phone" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Mobile (Optional)</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}"
                        class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:bg-white">
                </div>
                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Password</label>
                    <input id="password" name="password" type="password" required
                        class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:bg-white">
                </div>
                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Confirm Password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required
                        class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50/50 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:bg-white">
                </div>
                <button type="submit" class="w-full rounded-xl bg-emerald-600 py-3 text-sm font-semibold text-white hover:bg-emerald-700">
                    Open My Wallet
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
