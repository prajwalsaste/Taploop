@extends('layouts.dashboard')

@section('title', 'Platform Settings — TapLoop Admin')
@section('page_title', 'Platform Settings & Integration Readiness')
@section('page_subtitle', 'Configure global defaults and inspect external API adapters.')

@section('content')
<div class="grid gap-6 lg:grid-cols-12">
    <div class="tl-card p-6 lg:col-span-5">
        <h2 class="text-base font-bold text-[#17221D]">General &amp; Governance Settings</h2>
        <form method="POST" action="{{ route('admin.settings.update') }}" class="mt-4 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="tl-label">Platform Name</label>
                <input name="platform_name" type="text" value="{{ $settings['platform_name'] ?? 'TapLoop SaaS' }}" required class="tl-input mt-1">
            </div>
            <div>
                <label class="tl-label">Support Email</label>
                <input name="support_email" type="email" value="{{ $settings['support_email'] ?? 'support@taploop.app' }}" required class="tl-input mt-1">
            </div>
            <label class="flex items-center gap-2.5 rounded-xl border border-[#E4E9E5] bg-[#F7F8F6] p-3.5 text-xs font-semibold text-[#17221D]">
                <input type="checkbox" name="auto_approve_businesses" value="1" @checked(($settings['auto_approve_businesses'] ?? '1') === '1') class="rounded border-[#E4E9E5] text-[#123C32]">
                Auto-approve newly registered businesses
            </label>
            <button type="submit" class="tl-btn-primary w-full py-2.5">Save Platform Settings</button>
        </form>
    </div>

    <div class="tl-card p-6 lg:col-span-7">
        <h2 class="text-base font-bold text-[#17221D]">External Integration Interfaces</h2>
        <p class="text-xs text-[#66736D]">Clean contracts prepared for future activation without blocking core workflows.</p>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach ($integrations as $item)
                <div class="rounded-xl border border-[#E4E9E5] bg-[#F7F8F6] p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-bold text-[#17221D]">{{ $item['name'] }}</span>
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $item['configured'] ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ $item['configured'] ? 'Configured' : 'Setup Needed' }}
                        </span>
                    </div>
                    <p class="mt-1.5 text-xs text-[#66736D]">{{ $item['description'] }}</p>
                    <p class="mt-2 font-mono text-[10px] text-[#66736D]">{{ implode(', ', $item['required_env']) }}</p>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
