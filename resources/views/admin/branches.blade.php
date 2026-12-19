@extends('layouts.dashboard')

@section('title', 'Branches Overview — TapLoop Admin')
@section('page_title', 'All Storefront Branches')
@section('page_subtitle', 'Cross-tenant overview of active physical locations.')

@section('content')
<div class="rounded-3xl border border-stone-200/90 bg-white shadow-2xs">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-stone-100 text-left text-sm">
            <thead class="bg-stone-50 text-[11px] font-bold uppercase text-stone-500">
                <tr>
                    <th class="px-5 py-3.5">Branch</th>
                    <th class="px-5 py-3.5">Business</th>
                    <th class="px-5 py-3.5">City</th>
                    <th class="px-5 py-3.5">Staff / Cards</th>
                    <th class="px-5 py-3.5">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @foreach ($branches as $branch)
                    <tr>
                        <td class="px-5 py-4">
                            <p class="font-bold text-stone-950">{{ $branch->name }}</p>
                            <p class="font-mono text-xs text-stone-500">{{ $branch->code }}</p>
                        </td>
                        <td class="px-5 py-4 text-xs font-semibold text-stone-700">{{ $branch->tenant?->name }}</td>
                        <td class="px-5 py-4 text-xs text-stone-600">{{ $branch->city ?: '—' }}</td>
                        <td class="px-5 py-4 text-xs text-stone-600">{{ $branch->staff_count }} staff · {{ $branch->customer_cards_count }} cards · {{ $branch->stamp_transactions_count }} tx</td>
                        <td class="px-5 py-4">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $branch->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">
                                {{ $branch->is_active ? 'Active' : 'Paused' }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if ($branches->hasPages())
        <div class="border-t border-stone-100 px-5 py-3">{{ $branches->links() }}</div>
    @endif
</div>
@endsection
