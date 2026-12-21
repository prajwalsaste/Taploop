@extends('layouts.app')

@php
    $activeLang = app()->getLocale();
    if (! session()->has('taploop_locale') && ! request()->query('lang') && in_array($tenant->default_locale ?? 'en', ['en', 'hi', 'mr'], true)) {
        $activeLang = $tenant->default_locale;
        app()->setLocale($activeLang);
    }
    $palette = $tenant->derivePalette($config);
    $manifestParams = array_filter([
        'business' => $tenant->slug,
        'branch' => $branch?->code,
    ]);
@endphp

@section('title', $tenant->name . ' — TapLoop')
@section('theme_color', $palette['primary'] ?? '#123C32')
@section('body_class', 'min-h-full bg-[#F5F4F0] text-[#171717] tl-pwa-mobile tl-mobile-keyboard-target')

@section('pwa_head')
    <meta name="taploop-pwa" content="1">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ $tenant->name }}">
    <link rel="manifest" href="{{ route('pwa.manifest', $manifestParams) }}">
@endsection

@section('body')
<div class="tl-dvh-shell bg-[#ECEAE4] md:py-6">
    <div class="tl-dvh-shell mx-auto w-full max-w-[430px] overflow-x-clip bg-[#F5F4F0] md:min-h-0 md:overflow-hidden md:rounded-[24px] md:border md:border-black/[0.08] md:shadow-lg">
        <x-customer.storefront-shell
            :tenant="$tenant"
            :branch="$branch"
            :tag="$tag"
            :config="$config"
            :industry-config="$industryConfig"
            :program="$program"
            :categories="$categories"
            :offers="$offers"
            :branches="$branches"
            :customer-card="$customerCard"
            :card-qr-uri="$cardQrUri"
            :voucher-qr-uris="$voucherQrUris"
            :verified-stay="$verifiedStay"
            :join-token="$joinToken"
            :is-draft-preview="$isDraftPreview"
            :is-preview="false"
            :active-lang="$activeLang"
        />
    </div>
</div>
@endsection
