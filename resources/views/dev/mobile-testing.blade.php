@extends('layouts.app')

@section('title', 'Local Wi-Fi Mobile Testing Kit — TapLoop Dev')

@section('body')
<div class="min-h-screen bg-[#F7F7F5] px-4 py-10 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-5xl">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-stone-200 pb-5">
            <div>
                <span class="rounded bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold uppercase text-amber-800">Local Dev Only (Disabled in Production)</span>
                <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-stone-950">Physical Android Phone Wi-Fi Test Kit</h1>
                <p class="mt-1 text-xs text-stone-600">Scan any QR code below using your Android phone connected to the same Wi-Fi network (<code class="font-mono font-bold text-stone-900">{{ $lanBase }}</code>).</p>
            </div>
            <a href="{{ route('landing') }}" class="tl-btn-secondary text-xs">← Back to TapLoop</a>
        </div>

        <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($targets as $item)
                <div class="tl-card flex flex-col justify-between p-5 text-center">
                    <div>
                        <h2 class="text-sm font-bold text-stone-950">{{ $item['title'] }}</h2>
                        <p class="mt-1 text-[11px] text-stone-500">{{ $item['subtitle'] }}</p>
                        <div class="mx-auto my-4 inline-block rounded-xl border border-stone-200 bg-white p-2.5">
                            <img src="{{ $item['qr'] }}" alt="{{ $item['title'] }}" class="h-44 w-44">
                        </div>
                    </div>
                    <div>
                        <p class="break-all font-mono text-[10px] text-emerald-800">{{ $item['url'] }}</p>
                        <button type="button" onclick="window.copyTextToClipboard('{{ $item['url'] }}', 'LAN URL copied!')" class="tl-btn-secondary mt-2.5 w-full py-1.5 text-xs">
                            Copy LAN URL
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6 grid gap-5 md:grid-cols-2 text-xs">
            <div class="tl-card p-5">
                <h3 class="text-sm font-bold text-stone-950">1. Windows Firewall &amp; Wi-Fi Setup</h3>
                <ul class="mt-2.5 space-y-2 text-stone-600 leading-relaxed">
                    <li>• Run TapLoop locally bound to LAN interface: <code class="font-mono text-stone-900">php artisan serve --host=0.0.0.0 --port={{ $port }}</code></li>
                    <li>• Allow inbound TCP port <code class="font-mono text-stone-900">{{ $port }}</code> on your <strong>Private Wi-Fi profile only</strong> (run <code class="font-mono">scripts/enable-lan-mobile-test.ps1</code> as Administrator, scoped strictly to <code class="font-mono">LocalSubnet</code>).</li>
                    <li>• Ensure your PC and Android phone are on the same Wi-Fi SSID (client isolation disabled on router).</li>
                </ul>
            </div>
            <div class="tl-card p-5">
                <h3 class="text-sm font-bold text-stone-950">2. Camera Scanning &amp; HTTPS Requirement</h3>
                <ul class="mt-2.5 space-y-2 text-stone-600 leading-relaxed">
                    <li>• Storefront browsing, digital menus, loyalty wallet, email OTP login, Wi-Fi copy, and manual-code Staff Scanner work immediately over plain HTTP LAN (<code class="font-mono">{{ $lanBase }}</code>).</li>
                    <li>• Chrome on Android blocks <code class="font-mono">navigator.mediaDevices.getUserMedia()</code> (live camera QR scanner on <code class="font-mono">/staff/scanner</code>) on non-HTTPS LAN IPs.</li>
                    <li>• For temporary local camera testing on Android Chrome without public exposure, open <code class="font-mono">chrome://flags/#unsafely-treat-insecure-origin-as-secure</code>, add <code class="font-mono">{{ $lanBase }}</code>, and enable. Production deployments must serve via HTTPS.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

