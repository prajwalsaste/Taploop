@extends('layouts.app')

@section('title', 'Forgot Password — TapLoop')

@section('body')
<div class="min-h-screen bg-[#F7F8F6] flex flex-col justify-center px-4 py-12 sm:px-6 lg:px-8">
    <div class="mx-auto w-full max-w-md text-center">
        <a href="{{ route('landing') }}" class="inline-flex items-center justify-center gap-2.5">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#123C32] text-white">
                <i data-lucide="stamp" class="h-4 w-4"></i>
            </span>
            <span class="text-lg font-extrabold tracking-tight text-[#17221D]">TapLoop</span>
        </a>
        <h1 class="mt-5 text-2xl font-bold tracking-tight text-[#17221D]">Reset your password</h1>
        <p class="mt-1.5 text-xs text-[#66736D]">Enter the email address linked to your business or staff account.</p>
    </div>

    <div class="mx-auto mt-7 w-full max-w-md">
        <div class="tl-card p-6 sm:p-7">
            @if (session('status'))
                <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs leading-relaxed text-[#123C32]">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="tl-label">Work Email Address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="tl-input mt-1.5" placeholder="you@business.in">
                </div>

                <button type="submit" class="tl-btn-primary w-full py-2.5">
                    Send Reset Link
                </button>
            </form>

            <p class="mt-5 text-center text-xs text-[#66736D]">
                Remembered it? <a href="{{ route('login') }}" class="font-semibold text-[#176B54] hover:underline">Back to Sign In</a>
            </p>
        </div>
    </div>
</div>
@endsection
