@extends('layouts.dashboard')

@section('title', 'Transactions & Rewards — TapLoop')
@section('page_title', 'Transactions & Reward Redemptions')
@section('page_subtitle', 'Immutable counter ledger across stamps, unlocked vouchers, and redemptions.')

@section('content')
<div class="rounded-3xl border border-stone-200/90 bg-white shadow-2xs">
    <div class="flex flex-col gap-3 border-b border-stone-100 p-5 sm:flex-row sm:items-center sm:justify-between">
        <h2 class="text-base font-bold text-stone-950">Ledger ({{ $transactions->total() }})</h2>
        <form method="GET" action="{{ route('merchant.transactions.index') }}" class="flex flex-wrap gap-2">
            <select name="type" class="rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-xs">
                <option value="all" @selected($type === 'all')>All events</option>
                <option value="stamp_earned" @selected($type === 'stamp_earned')>Stamps Earned</option>
                <option value="reward_unlocked" @selected($type === 'reward_unlocked')>Rewards Unlocked</option>
                <option value="reward_redeemed" @selected($type === 'reward_redeemed')>Rewards Redeemed</option>
            </select>
            <select name="branch_id" class="rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-xs">
                <option value="all">All branches</option>
                @foreach ($branches as $b)
                    <option value="{{ $b->id }}" @selected((string)$branchId === (string)$b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-xl bg-stone-950 px-4 py-2 text-xs font-semibold text-white">Filter</button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-stone-100 text-left text-sm">
            <thead class="bg-stone-50 text-[11px] font-bold uppercase text-stone-500">
                <tr>
                    <th class="px-5 py-3.5">Customer</th>
                    <th class="px-5 py-3.5">Event</th>
                    <th class="px-5 py-3.5">Bill / Reference</th>
                    <th class="px-5 py-3.5">Branch &amp; Staff</th>
                    <th class="px-5 py-3.5 text-right">Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($transactions as $tx)
                    <tr>
                        <td class="px-5 py-3.5">
                            <p class="font-bold text-stone-900">{{ $tx->card?->customer?->name }}</p>
                            <p class="font-mono text-xs text-stone-500">{{ $tx->card?->card_code }}</p>
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $tx->type === 'reward_redeemed' ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-700' }}">
                                {{ $tx->type === 'stamp_earned' ? '+' . $tx->stamps_delta . ' Stamp' : ucwords(str_replace('_', ' ', $tx->type)) }}
                            </span>
                            <p class="mt-0.5 text-xs text-stone-500">{{ $tx->note }}</p>
                        </td>
                        <td class="px-5 py-3.5 text-xs">
                            {{ $tx->purchase_amount_inr ? '₹' . number_format((float)$tx->purchase_amount_inr, 2) : '—' }}
                            @if ($tx->purchase_reference)
                                <span class="block font-mono text-[11px] text-stone-400">Ref: {{ $tx->purchase_reference }}</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-xs text-stone-600">{{ $tx->branch?->name ?? '—' }} · {{ $tx->staff?->name ?? 'System' }}</td>
                        <td class="px-5 py-3.5 text-right text-xs text-stone-400">{{ $tx->created_at->format('M j, g:i A') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-sm text-stone-500">No recorded transactions match this filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($transactions->hasPages())
        <div class="border-t border-stone-100 px-5 py-3">{{ $transactions->links() }}</div>
    @endif
</div>
@endsection
