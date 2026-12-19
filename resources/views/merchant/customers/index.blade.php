@extends('layouts.dashboard')

@section('title', 'Customer CRM — TapLoop')
@section('page_title', 'Customer CRM & Segmentation')
@section('page_subtitle', 'Search members, segment by visit cadence, inspect consent, and export CSV.')

@section('header_actions')
    <a href="{{ route('merchant.campaigns.index') }}" class="tl-btn-secondary py-1.5 text-xs">Campaign Templates</a>
    <a href="{{ route('merchant.customers.export') }}" class="tl-btn-primary py-1.5 text-xs">
        <i data-lucide="file-spreadsheet" class="h-3.5 w-3.5"></i> Export CSV
    </a>
@endsection

@section('content')
<div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
    <x-ui.stat-card label="Total Members" :value="$crmStats['total']" icon="users" tone="emerald" />
    <x-ui.stat-card label="New (14 Days)" :value="$crmStats['new']" icon="user-plus" />
    <x-ui.stat-card label="Returning (2+)" :value="$crmStats['repeat']" icon="trending-up" tone="emerald" />
    <x-ui.stat-card label="Unused Rewards" :value="$crmStats['unused_rewards']" icon="gift" tone="amber" />
    <x-ui.stat-card label="Marketing Opt-In" :value="$crmStats['opted_in']" icon="badge-check" />
</div>

<div class="tl-card">
    <div class="flex flex-col gap-3 border-b border-stone-100 p-5 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm font-bold text-stone-800">{{ $cards->total() }} {{ Str::plural('member', $cards->total()) }}</p>
        <form method="GET" action="{{ route('merchant.customers.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="{{ $search }}" placeholder="Name, phone, email, or code..." class="tl-input w-56 py-1.5 text-xs">
            <select name="segment" class="tl-input w-48 py-1.5 text-xs">
                <option value="all" @selected($segment === 'all')>All Segments</option>
                <option value="new" @selected($segment === 'new')>New (Last 14d)</option>
                <option value="returning" @selected(in_array($segment, ['returning', 'repeat']))>Returning (2+ stamps)</option>
                <option value="inactive" @selected($segment === 'inactive')>Inactive (30d+)</option>
                <option value="frequent" @selected($segment === 'frequent')>Frequent (6+ stamps)</option>
                <option value="close_to_reward" @selected($segment === 'close_to_reward')>Close to Reward</option>
                <option value="unused_rewards" @selected($segment === 'unused_rewards')>Unused Rewards</option>
                <option value="opted_in" @selected($segment === 'opted_in')>Marketing Opt-In</option>
            </select>
            <button type="submit" class="tl-btn-dark py-1.5 text-xs">Apply</button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-stone-100 text-left text-sm">
            <thead class="bg-stone-50 text-[11px] font-bold uppercase tracking-wider text-stone-500">
                <tr>
                    <th class="px-5 py-3.5">Customer</th>
                    <th class="px-5 py-3.5">Card Code</th>
                    <th class="px-5 py-3.5">Progress</th>
                    <th class="px-5 py-3.5">Consent</th>
                    <th class="px-5 py-3.5">Vouchers</th>
                    <th class="px-5 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($cards as $card)
                    <tr class="hover:bg-stone-50/70">
                        <td class="px-5 py-3.5">
                            <p class="font-bold text-stone-950">{{ $card->customer?->name }}</p>
                            <p class="text-xs text-stone-500">{{ $card->customer?->phone ?: $card->customer?->email }}</p>
                        </td>
                        <td class="px-5 py-3.5 font-mono text-xs font-semibold text-stone-700">{{ $card->card_code }}</td>
                        <td class="px-5 py-3.5 text-xs">
                            <span class="font-mono font-bold text-emerald-700">{{ $card->current_stamps }} / {{ $card->effectiveStampsRequired() }}</span>
                            <span class="ml-1 text-stone-400">({{ $card->lifetime_stamps }} total)</span>
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="rounded-md px-2 py-0.5 text-[11px] font-semibold {{ $card->customer?->marketing_consent ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">
                                {{ $card->customer?->marketing_consent ? 'Opted In' : 'Transactional' }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="rounded-md px-2 py-0.5 text-xs font-semibold {{ $card->availableVouchers->count() > 0 ? 'bg-amber-50 text-amber-800' : 'bg-stone-100 text-stone-500' }}">
                                {{ $card->availableVouchers->count() }} ready
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right space-x-1.5">
                            <a href="{{ route('merchant.customers.show', $card) }}" class="rounded-lg border border-stone-200 px-2.5 py-1.5 text-xs font-semibold text-stone-700 hover:bg-stone-50">Profile</a>
                            <a href="{{ route('staff.scanner', ['code' => $card->card_code]) }}" class="rounded-lg bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">Scan</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-sm text-stone-500">No customers match this segment filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($cards->hasPages())
        <div class="border-t border-stone-100 px-5 py-3">{{ $cards->links() }}</div>
    @endif
</div>
@endsection
