@extends('layouts.app')

@section('title', 'Create Customer Wallet — TapLoop')

@section('body')
<div class="min-h-screen bg-[#F7F8F6] flex flex-col justify-center px-4 py-12 sm:px-6">
    <div class="mx-auto w-full max-w-md">
        <a href="{{ route('landing') }}" class="flex items-center justify-center gap-2.5">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#123C32] text-white">
                <i data-lucide="wallet" class="h-5 w-5"></i>
            </span>
            <span class="text-xl font-extrabold tracking-tight text-[#17221D]">TapLoop Wallet</span>
        </a>
        <h1 class="mt-6 text-center text-2xl font-extrabold text-[#17221D]">Create your loyalty wallet</h1>
        <p class="mt-1 text-center text-sm text-[#66736D]">Carry digital stamp cards from all your favorite hospitality spots.</p>

        <div class="tl-card mt-7 p-7">
            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('register.customer.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="name" class="tl-label">Full Name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required class="tl-input mt-1.5">
                </div>
                <div>
                    <label for="email" class="tl-label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required class="tl-input mt-1.5">
                </div>
                <div>
                    <label for="phone" class="tl-label">Mobile (Optional)</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}" class="tl-input mt-1.5" placeholder="+91 98765 43210">
                </div>
                <div>
                    <label for="password" class="tl-label">Password</label>
                    <input id="password" name="password" type="password" required class="tl-input mt-1.5">
                </div>
                <div>
                    <label for="password_confirmation" class="tl-label">Confirm Password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required class="tl-input mt-1.5">
                </div>
                <button type="submit" class="tl-btn-primary w-full py-2.5">
                    Open My Wallet
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
