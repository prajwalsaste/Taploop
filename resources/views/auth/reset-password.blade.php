@extends('layouts.app')

@section('title', 'Set New Password — TapLoop')

@section('body')
<div class="min-h-screen bg-[#F7F8F6] flex flex-col justify-center px-4 py-12 sm:px-6 lg:px-8">
    <div class="mx-auto w-full max-w-md text-center">
        <a href="{{ route('landing') }}" class="inline-flex items-center justify-center gap-2.5">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#123C32] text-white">
                <i data-lucide="stamp" class="h-4 w-4"></i>
            </span>
            <span class="text-lg font-extrabold tracking-tight text-[#17221D]">TapLoop</span>
        </a>
        <h1 class="mt-5 text-2xl font-bold tracking-tight text-[#17221D]">Choose a new password</h1>
        <p class="mt-1.5 text-xs text-[#66736D]">Use at least 10 characters with upper/lowercase letters and a number.</p>
    </div>

    <div class="mx-auto mt-7 w-full max-w-md">
        <div class="tl-card p-6 sm:p-7">
            @if ($errors->any())
                <div class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="email" class="tl-label">Email Address</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required class="tl-input mt-1.5">
                </div>

                <div>
                    <label for="password" class="tl-label">New Password</label>
                    <input id="password" name="password" type="password" required autocomplete="new-password" class="tl-input mt-1.5">
                </div>

                <div>
                    <label for="password_confirmation" class="tl-label">Confirm New Password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="tl-input mt-1.5">
                </div>

                <button type="submit" class="tl-btn-primary w-full py-2.5">
                    Save Password &amp; Sign In
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
