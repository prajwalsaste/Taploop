@extends('layouts.dashboard')

@section('title', 'Campaign Templates — TapLoop')
@section('page_title', 'Retention Campaigns & Customer Segments')
@section('page_subtitle', 'Prepare birthday, win-back, and reward-reminder templates for consented members.')

@section('content')
@if (!$whatsappConfigured)
    <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
        <strong>Messaging Provider Not Configured:</strong> WhatsApp Business / SMS credentials are not set in <code>.env</code>. Templates save cleanly to MySQL without sending simulated messages.
    </div>
@endif

<div class="grid gap-4 sm:grid-cols-4 lg:grid-cols-7">
    <x-ui.stat-card label="New (14d)" :value="$segments['new']" icon="user-plus" />
    <x-ui.stat-card label="Returning" :value="$segments['returning']" icon="users" tone="emerald" />
    <x-ui.stat-card label="Inactive (30d+)" :value="$segments['inactive']" icon="clock" />
    <x-ui.stat-card label="Frequent (6+)" :value="$segments['frequent']" icon="flame" tone="amber" />
    <x-ui.stat-card label="Close to Reward" :value="$segments['close_to_reward']" icon="award" tone="emerald" />
    <x-ui.stat-card label="Unused Rewards" :value="$segments['unused_rewards']" icon="gift" tone="amber" />
    <x-ui.stat-card label="Consented" :value="$segments['opted_in']" icon="badge-check" tone="emerald" />
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-12">
    <div class="tl-card p-5 lg:col-span-5">
        <h2 class="text-sm font-bold text-stone-950">Create Campaign Template</h2>
        <form method="POST" action="{{ route('merchant.campaigns.store') }}" class="mt-4 space-y-3.5">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="tl-label">Campaign Type</label>
                    <select name="type" class="tl-input mt-1">
                        <option value="birthday">Birthday Offer</option>
                        <option value="win_back">Win-Back</option>
                        <option value="reward_reminder">Reward Reminder</option>
                        <option value="welcome">Welcome Offer</option>
                        <option value="seasonal">Seasonal Campaign</option>
                    </select>
                </div>
                <div>
                    <label class="tl-label">Target Segment</label>
                    <select name="target_segment" class="tl-input mt-1">
                        <option value="all">All Consented</option>
                        <option value="new">New Members</option>
                        <option value="returning">Returning</option>
                        <option value="inactive">Inactive 30d+</option>
                        <option value="frequent">Frequent</option>
                        <option value="close_to_reward">Close to Reward</option>
                        <option value="unused_rewards">Unused Rewards</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="tl-label">Template Title</label>
                <input name="title" type="text" required placeholder="e.g. Weekend Espresso Win-Back" class="tl-input mt-1">
            </div>
            <div>
                <label class="tl-label">Message Body</label>
                <textarea name="body_template" rows="3" required placeholder="Hi @{{name}}, you're 2 stamps away..." class="tl-input mt-1"></textarea>
            </div>
            <button type="submit" class="tl-btn-primary w-full">Save Template</button>
        </form>
    </div>

    <div class="space-y-3 lg:col-span-7">
        @forelse ($templates as $tpl)
            <div class="tl-card p-5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="rounded bg-stone-100 px-2 py-0.5 text-[10px] font-bold uppercase text-stone-700">{{ str_replace('_', ' ', $tpl->type) }} · {{ str_replace('_', ' ', $tpl->target_segment) }}</span>
                        <h3 class="mt-1.5 text-sm font-bold text-stone-950">{{ $tpl->title }}</h3>
                    </div>
                    <form method="POST" action="{{ route('merchant.campaigns.toggle', $tpl) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="rounded-lg px-2.5 py-1 text-xs font-semibold {{ $tpl->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">
                            {{ $tpl->is_active ? 'Active' : 'Paused' }}
                        </button>
                    </form>
                </div>
                <p class="mt-2 text-xs text-stone-600">{{ $tpl->body_template }}</p>
            </div>
        @empty
            <x-ui.empty-state icon="send" title="No campaign templates yet" description="Create reusable templates for consented loyalty members." />
        @endforelse
    </div>
</div>
@endsection
