@extends('layouts.dashboard')

@section('title', 'Platform Settings — TapLoop Admin')
@section('page_title', 'Platform Settings & Integration Readiness')
@section('page_subtitle', 'Configure global defaults and inspect external API adapters.')

@section('content')
<div class="grid gap-6 lg:grid-cols-12">
    <div class="rounded-3xl border border-stone-200/90 bg-white p-6 shadow-2xs lg:col-span-5">
        <h2 class="text-base font-bold text-stone-950">General &amp; Governance Settings</h2>
        <form method="POST" action="{{ route('admin.settings.update') }}" class="mt-4 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-bold uppercase text-stone-600">Platform Name</label>
                <input name="platform_name" type="text" value="{{ $settings['platform_name'] ?? 'TapLoop SaaS' }}" required class="mt-1 w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-stone-600">Support Email</label>
                <input name="support_email" type="email" value="{{ $settings['support_email'] ?? 'support@taploop.app' }}" required class="mt-1 w-full rounded-xl border border-stone-200 px-3.5 py-2.5 text-sm">
            </div>
            <label class="flex items-center gap-2.5 rounded-2xl border border-stone-200 bg-stone-50 p-3.5 text-xs font-semibold text-stone-700">
                <input type="checkbox" name="auto_approve_businesses" value="1" @checked(($settings['auto_approve_businesses'] ?? '1') === '1') class="rounded border-stone-300 text-emerald-600">
                Auto-approve newly registered businesses
            </label>
            <button type="submit" class="w-full rounded-xl bg-stone-950 py-2.5 text-sm font-bold text-white hover:bg-stone-800">Save Platform Settings</button>
        </form>
    </div>

    <div class="rounded-3xl border border-stone-200/90 bg-white p-6 shadow-2xs lg:col-span-7">
        <h2 class="text-base font-bold text-stone-950">External Integration Interfaces</h2>
        <p class="text-xs text-stone-500">Clean contracts prepared for future activation without blocking core workflows.</p>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach ($integrations as $item)
                <div class="rounded-2xl border border-stone-200 bg-stone-50/70 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-bold text-stone-950">{{ $item['name'] }}</span>
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $item['configured'] ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ $item['configured'] ? 'Configured' : 'Setup Needed' }}
                        </span>
                    </div>
                    <p class="mt-1.5 text-xs text-stone-600">{{ $item['description'] }}</p>
                    <p class="mt-2 font-mono text-[10px] text-stone-400">{{ implode(', ', $item['required_env']) }}</p>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
