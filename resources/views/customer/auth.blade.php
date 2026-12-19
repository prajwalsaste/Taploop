@extends('layouts.app')

@section('title', 'Customer Mobile OTP Login & Wallet Recovery — TapLoop')
@section('body_class', 'min-h-full bg-[#F8F5EF] text-[#292420] tl-pwa-mobile tl-mobile-keyboard-target')

@section('pwa_head')
    <meta name="taploop-pwa" content="1">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
@endsection

@section('body')
<div class="tl-dvh-shell tl-safe-top tl-safe-bottom bg-[#F8F5EF] flex flex-col justify-center px-4 py-8 sm:px-6">
    <div class="mx-auto w-full max-w-md">
        <a href="{{ route('landing') }}" class="flex items-center justify-center gap-2.5">
            <span class="flex h-9 w-9 items-center justify-center rounded-[11px] bg-[#292420] text-[#FFFDF9]">
                <i data-lucide="smartphone" class="h-4 w-4"></i>
            </span>
            <span class="font-editorial-playfair text-[20px] font-semibold tracking-tight text-[#292420]">TapLoop Wallet</span>
        </a>
        <h1 class="font-editorial-playfair mt-5 text-center text-[26px] font-semibold tracking-tight text-[#292420]">
            Mobile Sign In &amp; Card Recovery
        </h1>
        <p class="mt-1.5 text-center text-[13px] text-[#786E65]">
            Verify your Indian +91 or international mobile number to open or recover your loyalty cards.
        </p>

        <div class="mt-6">
            <x-customer.otp-flow
                :join-token="$joinToken"
                :show-recovery="true"
            />
        </div>

        <p class="mt-5 text-center text-[12px] text-[#786E65]">
            Prefer email &amp; password?
            <a href="{{ route('login') }}" class="font-semibold text-[#B66A4B] hover:underline">Standard Sign In</a>
        </p>
    </div>
</div>
@endsection
