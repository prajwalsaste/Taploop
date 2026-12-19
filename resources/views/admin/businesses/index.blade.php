@extends('layouts.dashboard')

@section('title', 'Businesses — Super Admin')
@section('page_title', 'Business Directory')
@section('page_subtitle', 'Onboard new hospitality brands, verify live configurations, manage subscriptions, and control workspace access.')

@section('header_actions')
    <a href="{{ route('admin.businesses.create') }}" class="tl-btn-primary text-xs">
        <i data-lucide="plus" class="h-4 w-4"></i> Add Business
    </a>
@endsection

@section('content')
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="tl-card p-4">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Active &amp; Trial</p>
        <p class="mt-1.5 text-2xl font-bold tracking-tight text-stone-950">{{ $summary['total_active'] }}</p>
    </div>
    <div class="tl-card p-4">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Pending Approval</p>
        <p class="mt-1.5 text-2xl font-bold tracking-tight text-amber-700">{{ $summary['pending_approval'] }}</p>
    </div>
    <div class="tl-card p-4">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Suspended</p>
        <p class="mt-1.5 text-2xl font-bold tracking-tight text-rose-700">{{ $summary['suspended'] }}</p>
    </div>
    <div class="tl-card p-4">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Archived</p>
        <p class="mt-1.5 text-2xl font-bold tracking-tight text-stone-600">{{ $summary['archived'] }}</p>
    </div>
</div>

<div class="tl-card mt-6">
    <form method="GET" action="{{ route('admin.businesses.index') }}" class="border-b border-stone-100 p-4 sm:p-5">
        <div class="grid gap-3 md:grid-cols-12">
            <div class="md:col-span-4">
                <label for="search" class="sr-only">Search businesses</label>
                <div class="relative">
                    <i data-lucide="search" class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-stone-400"></i>
                    <input id="search" name="search" type="text" value="{{ $search }}"
                           placeholder="Search business, slug, city, owner email..."
                           class="tl-input pl-9 text-xs">
                </div>
            </div>
            <div class="md:col-span-2">
                <select name="category" class="tl-input text-xs">
                    <option value="">All Categories</option>
                    @foreach ($categories as $key => $label)
                        <option value="{{ $key }}" @selected($category === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <select name="status" class="tl-input text-xs">
                    <option value="">Active Directory</option>
                    <option value="active" @selected($status === 'active')>Active</option>
                    <option value="trial" @selected($status === 'trial')>Trial</option>
                    <option value="pending_approval" @selected($status === 'pending_approval')>Pending Approval</option>
                    <option value="suspended" @selected($status === 'suspended')>Suspended</option>
                    <option value="archived" @selected($status === 'archived')>Archived Only</option>
                    <option value="all" @selected($status === 'all')>Include Archived</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <select name="plan" class="tl-input text-xs">
                    <option value="">All Plans</option>
                    @foreach ($plans as $planItem)
                        <option value="{{ $planItem->slug }}" @selected($plan === $planItem->slug)>{{ $planItem->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2 md:col-span-2">
                <button type="submit" class="tl-btn-dark flex-1 text-xs">Filter</button>
                @if ($search !== '' || $category !== '' || $status !== '' || $plan !== '')
                    <a href="{{ route('admin.businesses.index') }}" class="tl-btn-secondary text-xs">Reset</a>
                @endif
            </div>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-stone-50/80 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                <tr>
                    <th class="px-5 py-3">Business</th>
                    <th class="px-4 py-3">Category &amp; Location</th>
                    <th class="px-4 py-3">Owner</th>
                    <th class="px-4 py-3">Footprint</th>
                    <th class="px-4 py-3">Plan &amp; Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($businesses as $business)
                    <tr class="hover:bg-stone-50/60">
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-3">
                                @if ($business->logo_url)
                                    <img src="{{ $business->logo_url }}" alt="{{ $business->name }}" class="h-9 w-9 shrink-0 rounded-lg border border-stone-200 object-cover">
                                @else
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-xs font-bold text-white" style="background-color: {{ $business->primary_color ?: '#183A32' }}">
                                        {{ strtoupper(substr($business->name, 0, 2)) }}
                                    </span>
                                @endif
                                <div class="min-w-0">
                                    <a href="{{ route('admin.businesses.show', $business) }}" class="font-semibold text-stone-950 hover:text-emerald-700 hover:underline">
                                        {{ $business->name }}
                                    </a>
                                    <p class="mt-0.5 truncate font-mono text-[11px] text-stone-500">/b/{{ $business->slug }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3.5 text-stone-700">
                            <p class="font-medium">{{ $business->categoryLabel() }}</p>
                            <p class="mt-0.5 text-[11px] text-stone-500">{{ trim(implode(', ', array_filter([$business->city, $business->state]))) ?: 'Location not set' }}</p>
                        </td>
                        <td class="px-4 py-3.5">
                            @if ($business->owner)
                                <p class="font-medium text-stone-900">{{ $business->owner->name }}</p>
                                <p class="mt-0.5 text-[11px] text-stone-500">{{ $business->owner->email }}</p>
                                @if (! $business->owner->is_active)
                                    <span class="mt-1 inline-block rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-medium text-amber-800">Invite Pending</span>
                                @endif
                            @else
                                <span class="text-stone-400">No owner linked</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-stone-700">
                            <p>{{ $business->branches_count }} {{ Str::plural('branch', $business->branches_count) }} · {{ $business->qr_codes_count }} tags</p>
                            <p class="mt-0.5 text-[11px] text-stone-500">{{ $business->customer_cards_count }} cards · {{ $business->staff_count }} staff</p>
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="rounded bg-stone-100 px-2 py-0.5 text-[11px] font-semibold uppercase text-stone-800">
                                    {{ $business->activeSubscription?->plan?->name ?? ucfirst($business->plan) }}
                                </span>
                                @if ($business->isArchived())
                                    <span class="rounded bg-stone-200 px-2 py-0.5 text-[11px] font-semibold text-stone-700">Archived</span>
                                @elseif (! $business->is_approved)
                                    <span class="rounded bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">Pending Approval</span>
                                @elseif ($business->status === 'suspended')
                                    <span class="rounded bg-rose-100 px-2 py-0.5 text-[11px] font-semibold text-rose-800">Suspended</span>
                                @elseif ($business->status === 'trial')
                                    <span class="rounded bg-sky-100 px-2 py-0.5 text-[11px] font-semibold text-sky-800">Trial</span>
                                @else
                                    <span class="rounded bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-800">Active</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                <a href="{{ route('admin.businesses.show', $business) }}" class="tl-btn-secondary px-2.5 py-1 text-[11px]">
                                    Manage
                                </a>
                                <a href="{{ route('admin.businesses.edit', $business) }}" class="tl-btn-secondary px-2.5 py-1 text-[11px]">
                                    Edit
                                </a>
                                @if (! $business->isArchived())
                                    @if ($business->status === 'suspended' || ! $business->is_approved)
                                        <form method="POST" action="{{ route('admin.businesses.status', $business) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="action" value="activate">
                                            <button type="submit" class="rounded-lg bg-emerald-700 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-800">Activate</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.businesses.status', $business) }}" onsubmit="return confirm('Suspend workspace {{ $business->name }}? Existing data is preserved.')">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="action" value="suspend">
                                            <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-100">Suspend</button>
                                        </form>
                                    @endif
                                @else
                                    <form method="POST" action="{{ route('admin.businesses.status', $business) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="action" value="restore">
                                        <button type="submit" class="rounded-lg border border-stone-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-stone-800 hover:bg-stone-50">Restore</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-14 text-center">
                            <div class="mx-auto max-w-sm">
                                <i data-lucide="building-2" class="mx-auto h-8 w-8 text-stone-300"></i>
                                <p class="mt-3 text-sm font-semibold text-stone-900">No businesses match your current filters</p>
                                <p class="mt-1 text-xs text-stone-500">Onboard a new cafe, restaurant, hotel, resort, bakery, or salon using the commercial wizard.</p>
                                <div class="mt-4 flex justify-center gap-2">
                                    @if ($search !== '' || $category !== '' || $status !== '' || $plan !== '')
                                        <a href="{{ route('admin.businesses.index') }}" class="tl-btn-secondary text-xs">Clear Filters</a>
                                    @endif
                                    <a href="{{ route('admin.businesses.create') }}" class="tl-btn-primary text-xs">
                                        <i data-lucide="plus" class="h-3.5 w-3.5"></i> Add Business
                                    </a>
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($businesses->hasPages())
        <div class="border-t border-stone-100 px-5 py-3.5">
            {{ $businesses->links() }}
        </div>
    @endif
</div>
@endsection
