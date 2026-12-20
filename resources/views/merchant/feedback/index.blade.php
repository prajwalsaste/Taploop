@extends('layouts.dashboard')

@section('title', 'Feedback, Reviews & Wi-Fi — TapLoop')
@section('page_title', 'Private Feedback, Google Reviews & Guest Wi-Fi')
@section('page_subtitle', 'Collect candid private feedback and share Wi-Fi credentials without review gating.')

@section('content')
<div class="grid gap-4 sm:grid-cols-3">
    <x-ui.stat-card label="Average Private Rating" :value="($avgRating ?: '—') . ' / 5'" hint="Calculated from recorded feedback" icon="star" tone="amber" />
    <x-ui.stat-card label="Total Submissions" :value="$totalCount" hint="Includes anonymous responses" icon="message-square" tone="emerald" />
    <x-ui.stat-card label="Guest Wi-Fi SSID" :value="$tenant->wifi_ssid ?: 'Not Set'" :hint="$tenant->wifi_security . ' · Honest copy-only display'" icon="wifi" tone="slate" />
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-12">
    {{-- Channel Settings --}}
    <div class="tl-card p-6 lg:col-span-4">
        <h2 class="text-base font-bold text-[#17221D]">Google Review &amp; Guest Wi-Fi</h2>
        <p class="mt-1 text-xs text-[#66736D]">Google reviews remain completely unincentivized (no rewards or gating).</p>
        <form method="POST" action="{{ route('merchant.channels.update') }}" class="mt-4 space-y-3.5">
            @csrf
            @method('PUT')
            <div>
                <label class="tl-label">Official Google Review URL</label>
                <input name="google_review_url" type="url" value="{{ old('google_review_url', $tenant->google_review_url) }}" placeholder="https://g.page/r/..." class="tl-input mt-1 text-xs">
            </div>
            <div>
                <label class="tl-label">Wi-Fi Network (SSID)</label>
                <input name="wifi_ssid" type="text" value="{{ old('wifi_ssid', $tenant->wifi_ssid) }}" class="tl-input mt-1">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="tl-label">Wi-Fi Password</label>
                    <input name="wifi_password" type="text" value="{{ old('wifi_password', $tenant->wifi_password) }}" class="tl-input mt-1">
                </div>
                <div>
                    <label class="tl-label">Security</label>
                    <select name="wifi_security" class="tl-input mt-1">
                        <option value="WPA2" @selected($tenant->wifi_security === 'WPA2')>WPA2</option>
                        <option value="WPA3" @selected($tenant->wifi_security === 'WPA3')>WPA3</option>
                        <option value="Open" @selected($tenant->wifi_security === 'Open')>Open</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="tl-label">Guest Note</label>
                <input name="wifi_note" type="text" value="{{ old('wifi_note', $tenant->wifi_note) }}" class="tl-input mt-1 text-xs">
            </div>
            <button type="submit" class="tl-btn-primary w-full py-2.5">Save Settings</button>
        </form>
    </div>

    {{-- Private Feedback Inbox --}}
    <div class="tl-card lg:col-span-8">
        <div class="flex flex-col gap-3 border-b border-[#E4E9E5] p-5 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-base font-bold text-[#17221D]">Private Feedback Inbox</h2>
            <form method="GET" action="{{ route('merchant.feedback.index') }}" class="flex gap-2">
                <select name="status" class="tl-input w-auto py-1.5 text-xs">
                    <option value="all" @selected($statusFilter === 'all')>All status</option>
                    <option value="new" @selected($statusFilter === 'new')>New</option>
                    <option value="reviewed" @selected($statusFilter === 'reviewed')>Reviewed</option>
                    <option value="resolved" @selected($statusFilter === 'resolved')>Resolved</option>
                </select>
                <select name="rating" class="tl-input w-auto py-1.5 text-xs">
                    <option value="all" @selected($ratingFilter === 'all')>All ratings</option>
                    @for ($r = 5; $r >= 1; $r--)
                        <option value="{{ $r }}" @selected($ratingFilter === (string)$r)>{{ $r }} Stars</option>
                    @endfor
                </select>
                <button type="submit" class="tl-btn-primary px-3 py-1.5 text-xs">Filter</button>
            </form>
        </div>

        <div class="divide-y divide-stone-100 p-5 space-y-4">
            @forelse ($feedbacks as $fb)
                <div class="pt-4 first:pt-0">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-amber-600">{{ str_repeat('★', $fb->rating) }}{{ str_repeat('☆', 5 - $fb->rating) }}</span>
                                <span class="text-sm font-bold text-stone-950">{{ $fb->is_anonymous ? 'Anonymous Guest' : ($fb->customer_name ?: 'Guest') }}</span>
                                <span class="text-xs text-stone-400">{{ $fb->branch?->name ?? $tenant->name }} · {{ $fb->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="mt-1.5 text-sm text-stone-700">{{ $fb->comment ?: 'No comment provided.' }}</p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-bold uppercase {{ $fb->status === 'resolved' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                            {{ $fb->status }}
                        </span>
                    </div>

                    <form method="POST" action="{{ route('merchant.feedback.update', $fb) }}" class="mt-3 flex flex-wrap gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="tl-input w-auto py-1.5 text-xs">
                            <option value="new" @selected($fb->status === 'new')>New</option>
                            <option value="reviewed" @selected($fb->status === 'reviewed')>Reviewed</option>
                            <option value="resolved" @selected($fb->status === 'resolved')>Resolved</option>
                        </select>
                        <input name="staff_reply" type="text" value="{{ $fb->staff_reply }}" placeholder="Internal note / reply..." class="tl-input min-w-0 flex-1 py-1.5 text-xs">
                        <button type="submit" class="tl-btn-primary px-3 py-1.5 text-xs">Update</button>
                    </form>
                </div>
            @empty
                <p class="py-8 text-center text-sm text-stone-500">No feedback matches your filter.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
