@extends('layouts.dashboard')

@section('title', $tenant->name . ' — Business Profile')
@section('page_title', $tenant->name)
@section('page_subtitle', $tenant->categoryLabel() . ' · ' . $appBaseUrl . '/b/' . $tenant->slug)

@section('header_actions')
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.businesses.index') }}" class="tl-btn-secondary text-xs">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i> Businesses
        </a>
        <a href="{{ route('admin.businesses.edit', $tenant) }}" class="tl-btn-secondary text-xs">
            <i data-lucide="pencil" class="h-3.5 w-3.5"></i> Edit
        </a>
        @if ($tenant->isActive() && $tenant->is_published)
            <a href="{{ $tenant->publicUrl() }}" target="_blank" class="tl-btn-secondary text-xs">
                <i data-lucide="external-link" class="h-3.5 w-3.5"></i> Live Page
            </a>
        @endif
    </div>
@endsection

@section('content')
<div x-data="{ supportModalOpen: false, copiedInvite: false }">
    {{-- One-time Invitation Copy Banner (shown once when SMTP is not configured) --}}
    @if (session('flash_invitation_url'))
        <div class="mb-6 rounded-xl border border-amber-300 bg-amber-50 p-4 text-xs text-amber-950">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="font-bold">Copy Owner Activation Link (Shown Once)</p>
                    <p class="mt-0.5 text-amber-800">
                        Automated email delivery is not configured in this environment. Share this secure one-time link with
                        <strong>{{ session('flash_invitation_email') }}</strong> (expires {{ session('flash_invitation_expires_at') }}).
                    </p>
                    <p class="mt-2 break-all rounded-lg border border-amber-200 bg-white px-3 py-2 font-mono text-[11px] text-stone-900">
                        {{ session('flash_invitation_url') }}
                    </p>
                </div>
                <button type="button"
                        @click="navigator.clipboard.writeText(@js(session('flash_invitation_url'))); copiedInvite = true"
                        class="tl-btn-dark shrink-0 text-xs">
                    <i data-lucide="copy" class="h-3.5 w-3.5"></i>
                    <span x-text="copiedInvite ? 'Copied' : 'Copy Link'"></span>
                </button>
            </div>
        </div>
    @elseif (session('flash_invitation_sent_to'))
        <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-900">
            Owner activation invitation email dispatched to <strong>{{ session('flash_invitation_sent_to') }}</strong>.
        </div>
    @endif

    {{-- Top Summary Header Bar --}}
    <div class="tl-card p-5">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center gap-4">
                @if ($tenant->logo_url)
                    <img src="{{ $tenant->logo_url }}" alt="{{ $tenant->name }}" class="h-14 w-14 shrink-0 rounded-xl border border-stone-200 object-cover">
                @else
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl text-lg font-bold text-white" style="background-color: {{ $tenant->primary_color ?: '#183A32' }}">
                        {{ strtoupper(substr($tenant->name, 0, 2)) }}
                    </div>
                @endif
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-bold text-stone-950">{{ $tenant->name }}</h2>
                        @if ($tenant->isArchived())
                            <span class="rounded bg-stone-200 px-2 py-0.5 text-[11px] font-semibold text-stone-800">Archived</span>
                        @elseif (! $tenant->is_approved)
                            <span class="rounded bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">Pending Approval</span>
                        @elseif ($tenant->status === 'suspended')
                            <span class="rounded bg-rose-100 px-2 py-0.5 text-[11px] font-semibold text-rose-800">Suspended</span>
                        @elseif ($tenant->status === 'trial')
                            <span class="rounded bg-sky-100 px-2 py-0.5 text-[11px] font-semibold text-sky-800">Trial</span>
                        @else
                            <span class="rounded bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-800">Active</span>
                        @endif
                        <span class="rounded bg-stone-100 px-2 py-0.5 text-[11px] font-medium text-stone-700">{{ $tenant->categoryLabel() }}</span>
                    </div>
                    <p class="mt-1 text-xs text-stone-500">
                        Owner: <strong class="text-stone-800">{{ $owner?->name ?? 'Unassigned' }}</strong> ({{ $owner?->email ?? '—' }})
                        @if ($tenant->city || $tenant->state)
                            · {{ trim(implode(', ', array_filter([$tenant->city, $tenant->state]))) }}
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if (! $tenant->isArchived())
                    @if ($tenant->isActive() && $owner?->is_active)
                        <button type="button" @click="supportModalOpen = true" class="tl-btn-dark text-xs">
                            <i data-lucide="shield-check" class="h-3.5 w-3.5"></i> Support Access
                        </button>
                    @endif

                    @if (! $tenant->is_approved || $tenant->status === 'suspended')
                        <form method="POST" action="{{ route('admin.businesses.status', $tenant) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="action" value="activate">
                            <button type="submit" class="tl-btn-primary text-xs">Activate Workspace</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.businesses.status', $tenant) }}" onsubmit="return confirm('Suspend {{ $tenant->name }}? Staff login and public page will pause safely without deleting records.')">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="action" value="suspend">
                            <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100">Suspend</button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('admin.businesses.status', $tenant) }}" onsubmit="return confirm('Safely archive {{ $tenant->name }}? All transactions, customers, and audit logs remain preserved.')">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="action" value="archive">
                        <button type="submit" class="tl-btn-secondary text-xs">Archive</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.businesses.status', $tenant) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="action" value="restore">
                        <button type="submit" class="tl-btn-primary text-xs">Restore Workspace</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    {{-- 10-Tab Profile Navigation --}}
    <div class="mt-5 overflow-x-auto border-b border-stone-200">
        <nav class="flex min-w-max gap-1">
            @foreach ([
                'overview' => 'Overview',
                'branches' => 'Branches',
                'team' => 'Owner & Staff',
                'subscription' => 'Subscription',
                'loyalty' => 'Loyalty Programs',
                'menu' => 'Menu',
                'branding' => 'Branding',
                'qr' => 'QR & NFC',
                'analytics' => 'Analytics',
                'audit' => 'Audit History',
            ] as $tabKey => $tabLabel)
                <a href="{{ route('admin.businesses.show', [$tenant, 'tab' => $tabKey]) }}"
                   class="border-b-2 px-3.5 py-2.5 text-xs font-semibold transition {{ $tab === $tabKey ? 'border-emerald-700 text-emerald-800' : 'border-transparent text-stone-500 hover:border-stone-300 hover:text-stone-900' }}">
                    {{ $tabLabel }}
                </a>
            @endforeach
        </nav>
    </div>

    {{-- TAB: OVERVIEW --}}
    @if ($tab === 'overview')
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="tl-card p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Enrolled Cards</p>
                <p class="mt-1.5 text-2xl font-bold text-stone-950">{{ number_format($stats['total_cards']) }}</p>
            </div>
            <div class="tl-card p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Stamps Awarded</p>
                <p class="mt-1.5 text-2xl font-bold text-stone-950">{{ number_format($stats['stamps_awarded']) }}</p>
            </div>
            <div class="tl-card p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Rewards Redeemed</p>
                <p class="mt-1.5 text-2xl font-bold text-emerald-700">{{ number_format($stats['rewards_redeemed']) }}</p>
            </div>
            <div class="tl-card p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Tag Scans</p>
                <p class="mt-1.5 text-2xl font-bold text-stone-950">{{ number_format($stats['total_scans']) }}</p>
            </div>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <div class="tl-card p-5 lg:col-span-2">
                <h3 class="text-sm font-bold text-stone-950">Workspace Details &amp; Enabled Services</h3>
                <dl class="mt-4 grid gap-4 text-xs sm:grid-cols-2">
                    <div>
                        <dt class="text-stone-500">Public Customer Experience URL</dt>
                        <dd class="mt-0.5 font-mono text-stone-950">{{ $appBaseUrl }}/b/{{ $tenant->slug }}</dd>
                    </div>
                    <div>
                        <dt class="text-stone-500">Category</dt>
                        <dd class="mt-0.5 font-semibold text-stone-950">{{ $tenant->categoryLabel() }}</dd>
                    </div>
                    <div>
                        <dt class="text-stone-500">Contact Email &amp; Phone</dt>
                        <dd class="mt-0.5 text-stone-900">{{ $tenant->support_email ?: '—' }} · {{ $tenant->support_phone ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-stone-500">Location</dt>
                        <dd class="mt-0.5 text-stone-900">{{ trim(implode(', ', array_filter([$tenant->address, $tenant->city, $tenant->state, $tenant->pin_code]))) ?: 'Not configured' }}</dd>
                    </div>
                </dl>

                <div class="mt-5 border-t border-stone-100 pt-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Enabled Customer Modules</p>
                    <div class="mt-2.5 flex flex-wrap gap-2">
                        @foreach ([
                            'show_loyalty' => 'Loyalty Rewards',
                            'show_menu' => 'Digital Menu',
                            'show_wifi' => 'Guest Wi-Fi',
                            'show_feedback' => 'Anonymous Feedback',
                            'show_google_review' => 'Google Reviews',
                            'show_hotel_services' => 'Hotel Concierge',
                        ] as $key => $label)
                            <span class="rounded-md px-2.5 py-1 text-[11px] font-medium {{ ! empty($experienceConfig[$key]) ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-stone-100 text-stone-400' }}">
                                {{ $label }}
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="tl-card p-5">
                <h3 class="text-sm font-bold text-stone-950">Subscription Snapshot</h3>
                @if ($activeSubscription)
                    <p class="mt-3 text-xl font-extrabold text-stone-950">{{ $activeSubscription->plan?->name ?? ucfirst($tenant->plan) }}</p>
                    <p class="mt-1 text-xs text-stone-600">
                        Status: <strong class="uppercase">{{ $activeSubscription->status }}</strong>
                        @if ($activeSubscription->is_complimentary)
                            · Complimentary
                        @else
                            · ₹{{ number_format($activeSubscription->amount_inr) }}/{{ $activeSubscription->billing_cycle }}
                        @endif
                    </p>
                    <p class="mt-2 text-xs text-stone-500">
                        Ends: {{ $activeSubscription->ends_at?->timezone('Asia/Kolkata')->format('d M Y') ?? 'Ongoing' }}
                    </p>
                @else
                    <p class="mt-3 text-xs text-stone-500">No active subscription record.</p>
                @endif
                <a href="{{ route('admin.businesses.show', [$tenant, 'tab' => 'subscription']) }}" class="tl-btn-secondary mt-4 w-full text-center text-xs">
                    Manage Plan &amp; Billing
                </a>
            </div>
        </div>
    @endif

    {{-- TAB: BRANCHES --}}
    @if ($tab === 'branches')
        <div class="mt-6 grid gap-6 lg:grid-cols-12">
            <div class="tl-card lg:col-span-8">
                <div class="border-b border-stone-100 px-5 py-4">
                    <h3 class="text-sm font-bold text-stone-950">Configured Branches ({{ $branches->count() }})</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-stone-50 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                            <tr>
                                <th class="px-5 py-3">Branch &amp; Code</th>
                                <th class="px-4 py-3">Address &amp; Hours</th>
                                <th class="px-4 py-3">Activity</th>
                                <th class="px-5 py-3 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($branches as $branch)
                                <tr>
                                    <td class="px-5 py-3.5">
                                        <p class="font-semibold text-stone-950">{{ $branch->name }}</p>
                                        <p class="font-mono text-[11px] text-stone-500">{{ $branch->code }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-stone-700">
                                        <p>{{ trim(implode(', ', array_filter([$branch->address, $branch->city, $branch->state, $branch->pin_code]))) ?: 'No address recorded' }}</p>
                                        <p class="mt-0.5 text-[11px] text-stone-500">
                                            {{ ($branch->opening_hours || $branch->closing_hours) ? trim(($branch->opening_hours ?: '') . ' – ' . ($branch->closing_hours ?: '')) : 'Hours not specified' }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-3.5 text-stone-600">
                                        {{ $branch->staff_count }} staff · {{ $branch->stamp_transactions_count }} txns
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <form method="POST" action="{{ route('admin.businesses.branches.toggle', [$tenant, $branch]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border px-2.5 py-1 text-[11px] font-semibold {{ $branch->is_active ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-stone-200 bg-stone-100 text-stone-600' }}">
                                                {{ $branch->is_active ? 'Active (Pause)' : 'Paused (Enable)' }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="tl-card p-5 lg:col-span-4">
                <h3 class="text-sm font-bold text-stone-950">Add New Branch</h3>
                <form method="POST" action="{{ route('admin.businesses.branches.store', $tenant) }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Branch Name</label>
                        <input name="name" type="text" required placeholder="Bandra West Flagship" class="tl-input mt-1 text-xs">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-stone-700">Opening Hours</label>
                            <input name="opening_hours" type="text" placeholder="08:00 AM" class="tl-input mt-1 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700">Closing Hours</label>
                            <input name="closing_hours" type="text" placeholder="11:00 PM" class="tl-input mt-1 text-xs">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Phone</label>
                        <input name="phone" type="text" class="tl-input mt-1 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Address</label>
                        <input name="address" type="text" class="tl-input mt-1 text-xs">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-stone-700">City</label>
                            <input name="city" type="text" value="{{ $tenant->city }}" class="tl-input mt-1 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700">PIN Code</label>
                            <input name="pin_code" type="text" value="{{ $tenant->pin_code }}" class="tl-input mt-1 text-xs font-mono">
                        </div>
                    </div>
                    <button type="submit" class="tl-btn-primary w-full text-xs">Add Branch</button>
                </form>
            </div>
        </div>
    @endif

    {{-- TAB: OWNER & STAFF --}}
    @if ($tab === 'team')
        <div class="mt-6 grid gap-6 lg:grid-cols-12">
            <div class="tl-card lg:col-span-7">
                <div class="border-b border-stone-100 px-5 py-4">
                    <h3 class="text-sm font-bold text-stone-950">Workspace Operators &amp; Staff ({{ $teamMembers->count() }})</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-stone-50 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                            <tr>
                                <th class="px-5 py-3">User</th>
                                <th class="px-4 py-3">Role &amp; Branch</th>
                                <th class="px-5 py-3 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($teamMembers as $member)
                                <tr>
                                    <td class="px-5 py-3.5">
                                        <p class="font-semibold text-stone-950">{{ $member->name }}</p>
                                        <p class="text-[11px] text-stone-500">{{ $member->email }} {{ $member->phone ? '· ' . $member->phone : '' }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-stone-700">
                                        <p class="font-medium">{{ $member->role->label() }}</p>
                                        <p class="text-[11px] text-stone-500">{{ $member->branch?->name ?? 'All Branches' }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <span class="rounded px-2 py-0.5 text-[11px] font-semibold {{ $member->is_active ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800' }}">
                                            {{ $member->is_active ? 'Active' : 'Awaiting Activation' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="tl-card p-5 lg:col-span-5">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-stone-950">Owner Activation Invitations</h3>
                    <form method="POST" action="{{ route('admin.businesses.invite.resend', $tenant) }}">
                        @csrf
                        <button type="submit" class="tl-btn-primary px-3 py-1.5 text-[11px]">Issue New Link</button>
                    </form>
                </div>
                <p class="mt-1 text-xs text-stone-500">Owners always choose their own password through a single-use expiring link.</p>

                <div class="mt-4 space-y-2.5">
                    @forelse ($invitations as $inv)
                        <div class="rounded-lg border border-stone-200 bg-stone-50/70 p-3 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="font-semibold text-stone-900">{{ $inv->email }}</span>
                                <span class="rounded px-2 py-0.5 text-[10px] font-bold uppercase {{ $inv->statusLabel() === 'Accepted' ? 'bg-emerald-100 text-emerald-800' : ($inv->statusLabel() === 'Pending' ? 'bg-amber-100 text-amber-800' : 'bg-stone-200 text-stone-700') }}">
                                    {{ $inv->statusLabel() }}
                                </span>
                            </div>
                            <p class="mt-1 text-[11px] text-stone-500">
                                Sent {{ $inv->created_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST · Expires {{ $inv->expires_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST
                            </p>
                        </div>
                    @empty
                        <p class="text-xs text-stone-500">Owner registered directly via self-onboarding or no invitations issued yet.</p>
                    @endforelse
                </div>

                @if ($latestPendingInvite)
                    <form method="POST" action="{{ route('admin.businesses.invite.revoke', $tenant) }}" class="mt-4">
                        @csrf
                        <button type="submit" class="tl-btn-secondary w-full text-xs">Revoke Pending Invitations</button>
                    </form>
                @endif
            </div>
        </div>
    @endif

    {{-- TAB: SUBSCRIPTION --}}
    @if ($tab === 'subscription')
        <div class="mt-6 grid gap-6 lg:grid-cols-12">
            <div class="tl-card lg:col-span-7">
                <div class="border-b border-stone-100 px-5 py-4">
                    <h3 class="text-sm font-bold text-stone-950">Subscription &amp; Invoice Ledger</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-stone-50 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                            <tr>
                                <th class="px-5 py-3">Plan &amp; Invoice</th>
                                <th class="px-4 py-3">Mode &amp; Dates</th>
                                <th class="px-4 py-3 text-right">Amount (INR)</th>
                                <th class="px-5 py-3 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($subscriptions as $sub)
                                <tr>
                                    <td class="px-5 py-3.5">
                                        <p class="font-semibold text-stone-950">{{ $sub->plan?->name ?? 'Plan' }} ({{ ucfirst($sub->billing_cycle) }})</p>
                                        <p class="font-mono text-[11px] text-stone-500">{{ $sub->invoice_number ?: '—' }} {{ $sub->gateway_reference ? '· Ref ' . $sub->gateway_reference : '' }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-stone-600">
                                        <p>{{ $sub->starts_at?->timezone('Asia/Kolkata')->format('d M Y') }} → {{ $sub->ends_at?->timezone('Asia/Kolkata')->format('d M Y') ?? 'Ongoing' }}</p>
                                        <p class="text-[11px] text-stone-400">{{ $sub->notes }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-right font-semibold text-stone-900">
                                        {{ $sub->is_complimentary ? '₹0 (Comp.)' : '₹' . number_format($sub->amount_inr) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <span class="rounded bg-stone-100 px-2 py-0.5 text-[11px] font-semibold uppercase text-stone-800">{{ $sub->status }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="tl-card p-5 lg:col-span-5">
                <h3 class="text-sm font-bold text-stone-950">Update Plan / Record Payment</h3>
                <form method="POST" action="{{ route('admin.businesses.subscription.update', $tenant) }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Plan</label>
                        <select name="subscription_plan_id" class="tl-input mt-1 text-xs">
                            @foreach ($plans as $planItem)
                                <option value="{{ $planItem->id }}" @selected($activeSubscription?->subscription_plan_id === $planItem->id)>
                                    {{ $planItem->name }} (₹{{ number_format($planItem->monthly_price_inr) }}/mo)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-stone-700">Mode</label>
                            <select name="subscription_mode" class="tl-input mt-1 text-xs">
                                <option value="paid">Manual Payment</option>
                                <option value="trial">Trial Extension</option>
                                <option value="complimentary">Complimentary</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700">Cycle</label>
                            <select name="billing_cycle" class="tl-input mt-1 text-xs">
                                <option value="monthly">Monthly</option>
                                <option value="yearly">Yearly</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-stone-700">Paid Amount (INR)</label>
                            <input name="paid_amount_inr" type="number" min="0" placeholder="Plan default" class="tl-input mt-1 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700">Payment Channel</label>
                            <select name="payment_gateway" class="tl-input mt-1 text-xs">
                                <option value="manual_local">Manual / Cash</option>
                                <option value="upi">UPI Direct</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="razorpay">Razorpay Invoice</option>
                                <option value="complimentary">Complimentary</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Payment Ref / UTR</label>
                        <input name="gateway_reference" type="text" class="tl-input mt-1 font-mono text-xs">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-stone-700">Start Date</label>
                            <input name="starts_at" type="date" value="{{ now()->format('Y-m-d') }}" class="tl-input mt-1 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700">Expiry Date (Opt.)</label>
                            <input name="ends_at" type="date" class="tl-input mt-1 text-xs">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Billing Note</label>
                        <input name="notes" type="text" placeholder="Manual renewal recorded by admin" class="tl-input mt-1 text-xs">
                    </div>
                    <button type="submit" class="tl-btn-primary w-full text-xs">Save Subscription Update</button>
                </form>
            </div>
        </div>
    @endif

    {{-- TAB: LOYALTY PROGRAMS --}}
    @if ($tab === 'loyalty')
        <div class="mt-6 grid gap-4 md:grid-cols-2">
            @forelse ($loyaltyPrograms as $program)
                <div class="tl-card p-5">
                    <div class="flex items-start justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-stone-950">{{ $program->name }}</h3>
                            <p class="mt-0.5 text-xs text-stone-500">{{ ucfirst(str_replace('_', ' ', $program->program_type)) }} · {{ $program->stamps_required }} stamps required</p>
                        </div>
                        <span class="rounded px-2 py-0.5 text-[11px] font-semibold {{ $program->is_active ? 'bg-emerald-50 text-emerald-800' : 'bg-stone-100 text-stone-600' }}">
                            {{ $program->is_active ? 'Active' : 'Paused' }}
                        </span>
                    </div>
                    <p class="mt-3 text-xs font-semibold text-stone-800">Reward: {{ $program->reward_title }}</p>
                    <p class="mt-1 text-xs text-stone-500">{{ $program->customer_cards_count }} enrolled member cards</p>
                </div>
            @empty
                <div class="tl-card p-8 text-center text-xs text-stone-500 md:col-span-2">
                    No loyalty programs configured yet for this workspace.
                </div>
            @endforelse
        </div>
    @endif

    {{-- TAB: MENU --}}
    @if ($tab === 'menu')
        <div class="mt-6 space-y-4">
            @forelse ($menuCategories as $menuCat)
                <div class="tl-card p-5">
                    <div class="flex items-center justify-between border-b border-stone-100 pb-3">
                        <h3 class="text-sm font-bold text-stone-950">{{ $menuCat->name }}</h3>
                        <span class="text-xs text-stone-500">{{ $menuCat->items->count() }} items</span>
                    </div>
                    <div class="mt-3 divide-y divide-stone-100">
                        @foreach ($menuCat->items as $item)
                            <div class="flex items-center justify-between py-2.5 text-xs">
                                <div>
                                    <p class="font-semibold text-stone-900">{{ $item->name }}</p>
                                    @if ($item->description)
                                        <p class="text-[11px] text-stone-500">{{ $item->description }}</p>
                                    @endif
                                </div>
                                <div class="text-right">
                                    <p class="font-semibold text-stone-950">₹{{ number_format((float) $item->price_inr, 2) }}</p>
                                    <p class="text-[10px] text-stone-400">{{ $item->is_available ? 'Available' : 'Sold out' }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="tl-card p-8 text-center text-xs text-stone-500">
                    No menu categories added yet. Enter Support Access or let the Business Owner build their menu in `/app/menu`.
                </div>
            @endforelse
        </div>
    @endif

    {{-- TAB: BRANDING --}}
    @if ($tab === 'branding')
        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <div class="tl-card p-5">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-stone-950">Brand Identity &amp; Theme</h3>
                    <a href="{{ route('admin.businesses.edit', $tenant) }}" class="tl-btn-secondary text-xs">Edit Branding</a>
                </div>
                <dl class="mt-4 grid gap-4 text-xs sm:grid-cols-2">
                    <div>
                        <dt class="text-stone-500">Theme Preset</dt>
                        <dd class="mt-0.5 font-semibold text-stone-950">{{ $experienceConfig['theme_preset'] ?? 'artisan_coffee' }}</dd>
                    </div>
                    <div>
                        <dt class="text-stone-500">Typography</dt>
                        <dd class="mt-0.5 font-semibold text-stone-950">{{ $experienceConfig['typography'] ?? 'playfair' }}</dd>
                    </div>
                    <div>
                        <dt class="text-stone-500">Primary Swatch</dt>
                        <dd class="mt-1 flex items-center gap-2 font-mono">
                            <span class="inline-block h-4 w-4 rounded border border-black/10" style="background-color: {{ $tenant->primary_color }}"></span>
                            {{ $tenant->primary_color }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-stone-500">Accent Swatch</dt>
                        <dd class="mt-1 flex items-center gap-2 font-mono">
                            <span class="inline-block h-4 w-4 rounded border border-black/10" style="background-color: {{ $tenant->accent_color }}"></span>
                            {{ $tenant->accent_color }}
                        </dd>
                    </div>
                </dl>
                <div class="mt-4 border-t border-stone-100 pt-4 text-xs">
                    <p class="text-stone-500">Wi-Fi SSID: <strong class="font-mono text-stone-900">{{ $tenant->wifi_ssid ?: 'Not configured' }}</strong></p>
                    <p class="mt-1 text-stone-500">Google Review Link: <strong class="text-stone-900">{{ $tenant->google_review_url ?: 'Not configured' }}</strong></p>
                </div>
            </div>

            <div class="tl-card p-5">
                <h3 class="text-sm font-bold text-stone-950">Uploaded Media Preview</h3>
                <div class="mt-4 space-y-4">
                    <div>
                        <p class="text-[11px] font-semibold text-stone-500">Cover Photo</p>
                        @if ($tenant->cover_image_url)
                            <img src="{{ $tenant->cover_image_url }}" alt="Cover" class="mt-1.5 h-36 w-full rounded-xl border border-stone-200 object-cover">
                        @else
                            <div class="mt-1.5 flex h-28 items-center justify-center rounded-xl border border-dashed border-stone-300 text-xs text-stone-400">No cover uploaded</div>
                        @endif
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold text-stone-500">Logo</p>
                        @if ($tenant->logo_url)
                            <img src="{{ $tenant->logo_url }}" alt="Logo" class="mt-1.5 h-16 w-16 rounded-xl border border-stone-200 object-cover">
                        @else
                            <p class="mt-1 text-xs text-stone-400">Using initials emblem.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB: QR & NFC --}}
    @if ($tab === 'qr')
        <div class="mt-6 grid gap-6 lg:grid-cols-12">
            <div class="space-y-4 lg:col-span-8">
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-950">
                    Production Domain Verification: <strong class="font-mono">{{ $appBaseUrl }}/b/{{ $tenant->slug }}</strong>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    @forelse ($qrTags as $tag)
                        <div class="tl-card p-4">
                            <div class="flex items-start gap-3.5">
                                <img src="{{ $qrPreviews[$tag->id] }}" alt="{{ $tag->label }}" class="h-24 w-24 shrink-0 rounded-lg border border-stone-200 bg-white p-1">
                                <div class="min-w-0 flex-1 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="truncate font-bold text-stone-950">{{ $tag->label }}</p>
                                        <span class="rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase {{ $tag->is_active ? 'bg-emerald-50 text-emerald-800' : 'bg-stone-100 text-stone-500' }}">
                                            {{ $tag->is_active ? 'Active' : 'Disabled' }}
                                        </span>
                                    </div>
                                    <p class="mt-0.5 text-[11px] text-stone-500">{{ $tag->branch?->name ?? 'All Branches' }} · {{ strtoupper($tag->tag_type ?? 'qr') }}</p>
                                    @if ($tag->tag_uid)
                                        <p class="mt-0.5 font-mono text-[11px] text-stone-700">NFC UID: {{ $tag->tag_uid }}</p>
                                    @endif
                                    <p class="mt-1 truncate font-mono text-[10px] text-stone-400">{{ $appBaseUrl }}/t/{{ $tag->token }}</p>
                                    <p class="mt-1 text-[11px] text-stone-600">{{ $tag->scan_count }} scans</p>
                                </div>
                            </div>

                            <div class="mt-3 flex flex-wrap gap-2 border-t border-stone-100 pt-3">
                                <a href="{{ route('admin.businesses.qr.download', [$tenant, $tag]) }}" class="tl-btn-secondary px-2.5 py-1 text-[11px]">Download SVG</a>
                                <a href="{{ route('admin.businesses.qr.poster', [$tenant, $tag]) }}" class="tl-btn-secondary px-2.5 py-1 text-[11px]">Printable Stand</a>
                                <form method="POST" action="{{ route('admin.businesses.qr.toggle', [$tenant, $tag]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-lg border border-stone-200 px-2.5 py-1 text-[11px] font-semibold text-stone-700 hover:bg-stone-50">
                                        {{ $tag->is_active ? 'Disable' : 'Enable' }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="tl-card p-8 text-center text-xs text-stone-500 sm:col-span-2">
                            No QR or NFC tags assigned yet. Generate one using the form on the right.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="tl-card p-5 lg:col-span-4">
                <h3 class="text-sm font-bold text-stone-950">Generate QR / Assign NFC Tag</h3>
                <form method="POST" action="{{ route('admin.businesses.qr.store', $tenant) }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Tag Label</label>
                        <input name="label" type="text" required placeholder="Counter Standee #2" class="tl-input mt-1 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Location / Table / Room</label>
                        <input name="location_label" type="text" placeholder="Table 4 / Room 202" class="tl-input mt-1 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Branch</label>
                        <select name="branch_id" class="tl-input mt-1 text-xs">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-stone-700">Mode</label>
                            <select name="type" class="tl-input mt-1 text-xs">
                                <option value="branch_checkin">Experience Hub</option>
                                <option value="enrollment">Loyalty Join</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-700">Hardware</label>
                            <select name="tag_type" class="tl-input mt-1 text-xs">
                                <option value="hybrid">Hybrid NFC+QR</option>
                                <option value="qr">QR Only</option>
                                <option value="nfc">NFC Chip</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">NFC UID (Optional)</label>
                        <input name="tag_uid" type="text" placeholder="NTAG215-..." class="tl-input mt-1 font-mono text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Batch Code (Optional)</label>
                        <input name="batch_code" type="text" placeholder="PILOT-BATCH-01" class="tl-input mt-1 font-mono text-xs">
                    </div>
                    <button type="submit" class="tl-btn-primary w-full text-xs">Create &amp; Bind Tag</button>
                </form>
            </div>
        </div>
    @endif

    {{-- TAB: ANALYTICS --}}
    @if ($tab === 'analytics')
        <div class="mt-6 grid gap-4 sm:grid-cols-4">
            <div class="tl-card p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">7-Day Tag Visits</p>
                <p class="mt-1.5 text-2xl font-bold text-stone-950">{{ number_format($stats['visits_7d']) }}</p>
            </div>
            <div class="tl-card p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Feedback Entries</p>
                <p class="mt-1.5 text-2xl font-bold text-stone-950">{{ number_format($stats['feedback_count']) }}</p>
            </div>
            <div class="tl-card p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Average Rating</p>
                <p class="mt-1.5 text-2xl font-bold text-stone-950">{{ $stats['avg_rating'] }} / 5</p>
            </div>
            <div class="tl-card p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Menu Items</p>
                <p class="mt-1.5 text-2xl font-bold text-stone-950">{{ number_format($stats['menu_items_count']) }}</p>
            </div>
        </div>

        <div class="tl-card mt-6">
            <div class="border-b border-stone-100 px-5 py-4">
                <h3 class="text-sm font-bold text-stone-950">Recent Customer Feedback</h3>
            </div>
            <div class="divide-y divide-stone-100">
                @forelse ($feedbacks as $fb)
                    <div class="px-5 py-3.5 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-semibold text-stone-900">Rating: {{ $fb->rating }}/5 · {{ $fb->branch?->name ?? 'General' }}</span>
                            <span class="text-stone-400">{{ $fb->created_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</span>
                        </div>
                        @if ($fb->comment)
                            <p class="mt-1 text-stone-600">{{ $fb->comment }}</p>
                        @endif
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-xs text-stone-500">No private feedback submitted yet.</p>
                @endforelse
            </div>
        </div>
    @endif

    {{-- TAB: AUDIT HISTORY --}}
    @if ($tab === 'audit')
        <div class="tl-card mt-6">
            <div class="border-b border-stone-100 px-5 py-4">
                <h3 class="text-sm font-bold text-stone-950">Tenant Audit Trail</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-stone-50 text-[11px] font-semibold uppercase tracking-wider text-stone-500">
                        <tr>
                            <th class="px-5 py-3">Timestamp (IST)</th>
                            <th class="px-4 py-3">Actor</th>
                            <th class="px-4 py-3">Action</th>
                            <th class="px-5 py-3">Description</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @forelse ($auditLogs as $log)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-3 text-stone-500">{{ $log->created_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td>
                                <td class="px-4 py-3 font-medium text-stone-800">{{ $log->user?->email ?? 'System' }}</td>
                                <td class="px-4 py-3 font-mono text-[11px] text-stone-600">{{ $log->action }}</td>
                                <td class="px-5 py-3 text-stone-700">{{ $log->description }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-xs text-stone-500">No audit entries recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- AUDITED SUPPORT ACCESS MODAL --}}
    <div x-show="supportModalOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/50 p-4">
        <div @click.away="supportModalOpen = false" class="tl-card w-full max-w-md p-6">
            <h3 class="text-base font-bold text-stone-950">Start Audited Support Session</h3>
            <p class="mt-1 text-xs leading-relaxed text-stone-600">
                You will enter <strong>{{ $tenant->name }}</strong>'s Business Owner workspace while strictly isolated to this tenant. Every action is attributed in the Audit Trail.
            </p>
            <form method="POST" action="{{ route('admin.businesses.support_access', $tenant) }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="support_reason" class="block text-xs font-semibold text-stone-700">Audit Reason <span class="text-rose-600">*</span></label>
                    <textarea id="support_reason" name="reason" rows="2" required minlength="8"
                              placeholder="e.g. Assisting business owner with initial menu & loyalty setup verification"
                              class="tl-input mt-1 text-xs"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="supportModalOpen = false" class="tl-btn-secondary text-xs">Cancel</button>
                    <button type="submit" class="tl-btn-dark text-xs">Enter Support Workspace</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
