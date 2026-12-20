@extends('layouts.dashboard')

@section('title', 'Businesses — Super Admin')
@section('page_title', 'Businesses Directory')
@section('page_subtitle', 'Onboard hospitality workspaces, monitor activity & plan expiries, and control tenant access.')

@section('header_actions')
    <a href="{{ route('admin.businesses.create') }}" class="tl-btn-primary text-xs">
        <i data-lucide="plus" class="h-4 w-4"></i> Add Business
    </a>
@endsection

@section('content')
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="tl-card p-4">
        <p class="tl-label">Active &amp; Trial</p>
        <p class="mt-1.5 text-2xl font-bold tabular-nums text-[#17221D]">{{ $summary['total_active'] }}</p>
    </div>
    <div class="tl-card p-4">
        <p class="tl-label">Pending Approval</p>
        <p class="mt-1.5 text-2xl font-bold tabular-nums text-[#C58A43]">{{ $summary['pending_approval'] }}</p>
    </div>
    <div class="tl-card p-4">
        <p class="tl-label">Suspended</p>
        <p class="mt-1.5 text-2xl font-bold tabular-nums text-rose-700">{{ $summary['suspended'] }}</p>
    </div>
    <div class="tl-card p-4">
        <p class="tl-label">Safely Archived</p>
        <p class="mt-1.5 text-2xl font-bold tabular-nums text-[#66736D]">{{ $summary['archived'] }}</p>
    </div>
</div>

<div class="tl-card mt-6">
    <form method="GET" action="{{ route('admin.businesses.index') }}" class="border-b border-[#E4E9E5] p-4 sm:p-5">
        <div class="grid gap-3 md:grid-cols-12">
            <div class="md:col-span-4">
                <label for="search" class="sr-only">Search businesses</label>
                <div class="relative">
                    <i data-lucide="search" class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-[#66736D]"></i>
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
            <thead class="bg-[#F7F8F6] text-[11px] font-semibold uppercase tracking-wider text-[#66736D]">
                <tr>
                    <th class="px-5 py-3">Business &amp; Category</th>
                    <th class="px-4 py-3">Owner &amp; Contact</th>
                    <th class="px-4 py-3">Branches &amp; Tags</th>
                    <th class="px-4 py-3">Subscription &amp; Expiry</th>
                    <th class="px-4 py-3">Status &amp; Activity</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#E4E9E5]">
                @forelse ($businesses as $business)
                    @php
                        $primaryTag = $business->qrCodes->first();
                        $lastAct = $business->last_activity_at ? \Illuminate\Support\Carbon::parse($business->last_activity_at)->diffForHumans() : $business->updated_at?->diffForHumans();
                    @endphp
                    <tr class="hover:bg-[#F7F8F6]/60">
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-3">
                                @if ($business->logo_url)
                                    <img src="{{ $business->logo_url }}" alt="{{ $business->name }}" class="h-9 w-9 shrink-0 rounded-lg border border-[#E4E9E5] object-cover">
                                @else
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-xs font-bold text-white" style="background-color: {{ $business->primary_color ?: '#123C32' }}">
                                        {{ strtoupper(substr($business->name, 0, 2)) }}
                                    </span>
                                @endif
                                <div class="min-w-0">
                                    <a href="{{ route('admin.businesses.show', $business) }}" class="font-semibold text-[#17221D] hover:text-[#176B54] hover:underline">
                                        {{ $business->name }}
                                    </a>
                                    <p class="mt-0.5 text-[11px] text-[#66736D]">{{ $business->categoryLabel() }} · <span class="font-mono">/b/{{ $business->slug }}</span></p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3.5">
                            @if ($business->owner)
                                <p class="font-medium text-[#17221D]">{{ $business->owner->name }}</p>
                                <p class="mt-0.5 text-[11px] text-[#66736D]">{{ $business->owner->email }}</p>
                                <p class="text-[11px] text-[#66736D]">{{ $business->owner->phone ?: ($business->support_phone ?: 'No phone') }}</p>
                            @else
                                <span class="text-[#66736D]">No owner linked</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 tabular-nums text-[#17221D]">
                            <p>{{ $business->branches_count }} {{ Str::plural('branch', $business->branches_count) }} · {{ $business->qr_codes_count }} tags</p>
                            <p class="mt-0.5 text-[11px] text-[#66736D]">{{ $business->customer_cards_count }} cards · {{ $business->staff_count }} staff</p>
                        </td>
                        <td class="px-4 py-3.5">
                            <p class="font-semibold text-[#17221D]">{{ $business->activeSubscription?->plan?->name ?? ucfirst($business->plan) }}</p>
                            <p class="mt-0.5 text-[11px] tabular-nums text-[#66736D]">
                                Exp: {{ $business->activeSubscription?->ends_at?->timezone('Asia/Kolkata')->format('d M Y') ?? ($business->trial_ends_at?->timezone('Asia/Kolkata')->format('d M Y') ?? 'Open') }}
                            </p>
                        </td>
                        <td class="px-4 py-3.5">
                            @if ($business->isArchived())
                                <span class="rounded bg-stone-200 px-2 py-0.5 text-[11px] font-semibold text-stone-700">Archived</span>
                            @elseif (! $business->is_approved)
                                <span class="rounded bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">Pending</span>
                            @elseif ($business->status === 'suspended')
                                <span class="rounded bg-rose-100 px-2 py-0.5 text-[11px] font-semibold text-rose-800">Suspended</span>
                            @elseif ($business->status === 'trial')
                                <span class="rounded bg-sky-100 px-2 py-0.5 text-[11px] font-semibold text-sky-800">Trial</span>
                            @else
                                <span class="rounded bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-[#123C32]">Active</span>
                            @endif
                            <p class="mt-1 text-[11px] text-[#66736D]">{{ $lastAct ?: 'Just created' }}</p>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <div x-data="{ open: false }" class="relative inline-block text-left">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.businesses.show', $business) }}" class="tl-btn-secondary px-2.5 py-1 text-[11px]">View</a>
                                    <button type="button" @click="open = !open" @click.away="open = false" class="rounded-lg border border-[#E4E9E5] bg-white p-1.5 text-[#17221D] hover:bg-[#F7F8F6]" aria-label="More business actions">
                                        <i data-lucide="more-vertical" class="h-3.5 w-3.5"></i>
                                    </button>
                                </div>

                                <div x-show="open" x-cloak class="absolute right-0 z-30 mt-1.5 w-52 rounded-xl border border-[#E4E9E5] bg-white p-1.5 text-left shadow-lg">
                                    <a href="{{ route('admin.businesses.show', $business) }}" class="block rounded-lg px-3 py-1.5 text-xs font-medium text-[#17221D] hover:bg-[#F7F8F6]">View Business Profile</a>
                                    <a href="{{ route('admin.businesses.edit', $business) }}" class="block rounded-lg px-3 py-1.5 text-xs font-medium text-[#17221D] hover:bg-[#F7F8F6]">Edit Details &amp; Branding</a>
                                    <a href="{{ route('admin.businesses.show', [$business, 'tab' => 'subscription']) }}" class="block rounded-lg px-3 py-1.5 text-xs font-medium text-[#17221D] hover:bg-[#F7F8F6]">Manage Subscription</a>
                                    <a href="{{ route('admin.businesses.show', [$business, 'tab' => 'branches']) }}" class="block rounded-lg px-3 py-1.5 text-xs font-medium text-[#17221D] hover:bg-[#F7F8F6]">Manage Branches</a>
                                    <a href="{{ route('admin.businesses.show', [$business, 'tab' => 'loyalty']) }}" class="block rounded-lg px-3 py-1.5 text-xs font-medium text-[#17221D] hover:bg-[#F7F8F6]">Configure Loyalty</a>
                                    <a href="{{ route('admin.businesses.show', [$business, 'tab' => 'qr']) }}" class="block rounded-lg px-3 py-1.5 text-xs font-medium text-[#17221D] hover:bg-[#F7F8F6]">Assign NFC / QR Tags</a>
                                    @if ($primaryTag)
                                        <a href="{{ route('admin.businesses.qr.download', [$business, $primaryTag]) }}" class="block rounded-lg px-3 py-1.5 text-xs font-medium text-[#17221D] hover:bg-[#F7F8F6]">Download Primary QR</a>
                                    @endif
                                    <form method="POST" action="{{ route('admin.businesses.invite.resend', $business) }}">
                                        @csrf
                                        <button type="submit" class="w-full rounded-lg px-3 py-1.5 text-left text-xs font-medium text-[#17221D] hover:bg-[#F7F8F6]">Regenerate Owner Invite</button>
                                    </form>
                                    <div class="my-1 border-t border-[#E4E9E5]"></div>
                                    @if (! $business->isArchived())
                                        @if ($business->status === 'suspended' || ! $business->is_approved)
                                            <form method="POST" action="{{ route('admin.businesses.status', $business) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="action" value="activate">
                                                <button type="submit" class="w-full rounded-lg px-3 py-1.5 text-left text-xs font-semibold text-[#176B54] hover:bg-[#F7F8F6]">Reactivate Business</button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.businesses.status', $business) }}" onsubmit="return confirm('Suspend {{ $business->name }}?')">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="action" value="suspend">
                                                <button type="submit" class="w-full rounded-lg px-3 py-1.5 text-left text-xs font-semibold text-rose-700 hover:bg-rose-50">Suspend Business</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('admin.businesses.status', $business) }}" onsubmit="return confirm('Safely archive {{ $business->name }}?')">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="action" value="archive">
                                            <button type="submit" class="w-full rounded-lg px-3 py-1.5 text-left text-xs font-medium text-[#66736D] hover:bg-[#F7F8F6]">Archive Business</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.businesses.status', $business) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="action" value="restore">
                                            <button type="submit" class="w-full rounded-lg px-3 py-1.5 text-left text-xs font-semibold text-[#176B54] hover:bg-[#F7F8F6]">Restore Business</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-14 text-center">
                            <div class="mx-auto max-w-sm">
                                <i data-lucide="building-2" class="mx-auto h-8 w-8 text-[#66736D]/50"></i>
                                <p class="mt-3 text-sm font-semibold text-[#17221D]">No businesses match your current filters</p>
                                <p class="mt-1 text-xs text-[#66736D]">Onboard a new cafe, restaurant, hotel, resort, bakery, or salon in four clear steps.</p>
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
        <div class="border-t border-[#E4E9E5] px-5 py-3.5">
            {{ $businesses->links() }}
        </div>
    @endif
</div>
@endsection
