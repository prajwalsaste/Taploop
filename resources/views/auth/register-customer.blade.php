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
        <h1 class="mt-6 text-center text-2xl font-extrabold text-[#17221D]">Access your loyalty wallet</h1>
        <p class="mt-1 text-center text-sm text-[#66736D]">Verify your email once with a 6-digit OTP to create or open your digital stamp cards.</p>

        <div class="mt-7">
            <x-customer.otp-flow :show-recovery="true" />
        </div>
    </div>
</div>
@endsection
