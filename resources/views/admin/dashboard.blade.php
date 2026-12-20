@extends('layouts.dashboard')

@section('title', 'Super Admin — TapLoop')
@section('page_title', 'Platform Command Center')
@section('page_subtitle', 'Multi-tenant governance, subscription revenue, system queue health, and audit log.')

@section('content')
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <x-ui.stat-card label="Businesses (Tenants)" :value="$stats['total_tenants']" :hint="$stats['active_tenants'] . ' active · ' . $stats['pending_approvals'] . ' pending'" icon="building-2" tone="emerald" />
    <x-ui.stat-card label="Subscription Revenue" :value="'₹' . number_format($stats['subscription_revenue_inr'])" hint="Recorded in tenant_subscriptions" icon="indian-rupee" tone="emerald" />
    <x-ui.stat-card label="System Queue & Jobs" :value="$stats['pending_jobs'] . ' queued'" :hint="$stats['failed_jobs'] . ' failed jobs · ' . $stats['open_tickets'] . ' tickets'" icon="activity" :tone="$stats['failed_jobs'] > 0 ? 'rose' : 'neutral'" />
    <x-ui.stat-card label="Customers & Redemptions" :value="$stats['total_customers'] . ' users'" :hint="$stats['total_stamps'] . ' stamps · ' . $stats['total_redeemed'] . ' redeemed'" icon="users" tone="amber" />
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-12">
    <div class="tl-card p-6 lg:col-span-4">
        <h2 class="text-sm font-bold text-stone-950">Subscription Plan Mix</h2>
        <div class="mt-4 h-48">
            <canvas id="adminPlanChart"></canvas>
        </div>
    </div>

    <div class="tl-card p-6 lg:col-span-4">
        <h2 class="text-sm font-bold text-[#17221D]">Business Health (30d Activity)</h2>
        <div class="mt-4 space-y-2.5 text-xs">
            @forelse ($tenantHealth as $th)
                <a href="{{ route('admin.businesses.show', $th) }}" class="flex items-center justify-between rounded-lg border border-[#E4E9E5] bg-[#F7F8F6] px-3 py-2 transition hover:border-[#176B54]/40">
                    <div>
                        <p class="font-bold text-[#17221D]">{{ $th->name }}</p>
                        <p class="text-[#66736D]">{{ $th->customer_cards_count }} {{ Str::plural('card', $th->customer_cards_count) }} · {{ strtoupper($th->plan) }}</p>
                    </div>
                    <span class="font-mono font-bold tabular-nums text-[#176B54]">{{ $th->stamps_30d }} stamps</span>
                </a>
            @empty
                <div class="rounded-lg border border-dashed border-[#E4E9E5] p-5 text-center text-[#66736D]">
                    <p>No active business activity recorded yet.</p>
                    <a href="{{ route('admin.businesses.create') }}" class="mt-2 inline-block font-semibold text-[#176B54] hover:underline">Onboard First Business →</a>
                </div>
            @endforelse
        </div>
    </div>

    <div class="tl-card p-6 lg:col-span-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-stone-950">Audit Activity</h2>
            <a href="{{ route('admin.audit') }}" class="text-xs font-semibold text-emerald-700 hover:underline">View All</a>
        </div>
        <div class="mt-3 divide-y divide-stone-100">
            @forelse ($recentLogs as $log)
                <div class="py-2 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-mono font-semibold text-emerald-700">{{ $log->action }}</span>
                        <span class="text-stone-400">{{ $log->created_at->diffForHumans() }}</span>
                    </div>
                    <p class="mt-0.5 truncate text-stone-700">{{ $log->description }}</p>
                </div>
            @empty
                <p class="py-6 text-center text-xs text-stone-500">No logs yet.</p>
            @endforelse
        </div>
    </div>
</div>

{{-- Tenants Governance Table --}}
<div class="tl-card mt-6">
    <div class="flex flex-col gap-3 border-b border-stone-100 p-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-sm font-bold text-stone-950">Business Management &amp; Approval</h2>
            <p class="text-xs text-stone-500">All governance changes are logged in the audit trail.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.businesses.index') }}" class="tl-btn-secondary text-xs">
                <i data-lucide="list" class="h-3.5 w-3.5"></i> Directory &amp; Filters
            </a>
            <a href="{{ route('admin.businesses.create') }}" class="tl-btn-primary text-xs">
                <i data-lucide="plus" class="h-3.5 w-3.5"></i> Add Business
            </a>
        </div>

        <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="{{ $search }}" placeholder="Search business..." class="tl-input w-48 py-1.5 text-xs">
            <select name="status" class="tl-input w-36 py-1.5 text-xs">
                <option value="all" @selected($statusFilter === 'all')>All statuses</option>
                <option value="active" @selected($statusFilter === 'active')>Active</option>
                <option value="trial" @selected($statusFilter === 'trial')>Trial</option>
                <option value="suspended" @selected($statusFilter === 'suspended')>Suspended</option>
                <option value="pending" @selected($statusFilter === 'pending')>Pending Approval</option>
            </select>
            <button type="submit" class="tl-btn-dark py-1.5 text-xs">Filter</button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-stone-100 text-left text-sm">
            <thead class="bg-stone-50 text-[11px] font-bold uppercase tracking-wider text-stone-500">
                <tr>
                    <th class="px-5 py-3.5">Business</th>
                    <th class="px-5 py-3.5">Scale</th>
                    <th class="px-5 py-3.5">Plan</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Governance Controls</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($tenants as $tenant)
                    <tr class="hover:bg-stone-50/70">
                        <td class="px-5 py-3.5">
                            <p class="font-bold text-stone-950">{{ $tenant->name }}</p>
                            <p class="font-mono text-xs text-stone-500">/b/{{ $tenant->slug }} · {{ $tenant->categoryLabel() }}</p>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-stone-700">
                            {{ $tenant->branches_count }} {{ Str::plural('branch', $tenant->branches_count) }} ·
                            {{ $tenant->customer_cards_count }} {{ Str::plural('card', $tenant->customer_cards_count) }}
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="rounded-md bg-emerald-50 px-2 py-0.5 text-xs font-bold uppercase text-emerald-800">{{ $tenant->plan }}</span>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-1.5 text-xs font-semibold">
                                <span class="rounded-md px-2 py-0.5 {{ $tenant->is_approved ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                                    {{ $tenant->is_approved ? 'Approved' : 'Pending' }}
                                </span>
                                <span class="rounded-md px-2 py-0.5 {{ $tenant->status === 'active' ? 'bg-stone-100 text-stone-700' : ($tenant->status === 'suspended' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                                    {{ ucfirst($tenant->status) }}
                                </span>
                            </div>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <form method="POST" action="{{ route('admin.tenants.update', $tenant) }}" class="inline-flex flex-nowrap items-center justify-end gap-2">
                                @csrf
                                @method('PATCH')
                                <select name="plan" class="rounded-lg border border-stone-200 px-2 py-1 text-xs">
                                    @foreach ($plans as $plan)
                                        <option value="{{ $plan->slug }}" @selected($tenant->plan === $plan->slug)>{{ $plan->name }}</option>
                                    @endforeach
                                </select>
                                <select name="status" class="rounded-lg border border-stone-200 px-2 py-1 text-xs">
                                    <option value="active" @selected($tenant->status === 'active')>Active</option>
                                    <option value="trial" @selected($tenant->status === 'trial')>Trial</option>
                                    <option value="suspended" @selected($tenant->status === 'suspended')>Suspended</option>
                                </select>
                                <label class="inline-flex items-center gap-1 text-xs text-stone-600">
                                    <input type="checkbox" name="is_approved" value="1" @checked($tenant->is_approved) class="rounded border-stone-300 text-emerald-600">
                                    OK
                                </label>
                                <button type="submit" class="rounded-lg bg-stone-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-stone-800">Save</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-sm text-[#66736D]">
                            No businesses found. <a href="{{ route('admin.businesses.create') }}" class="font-semibold text-[#176B54] hover:underline">Add Business</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($tenants->hasPages())
        <div class="border-t border-stone-100 px-5 py-3">{{ $tenants->links() }}</div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', async () => {
    const el = document.getElementById('adminPlanChart');
    if (!el || !window.loadChartJs) return;
    const Chart = await window.loadChartJs();
    const dist = @json($planDistribution);
    new Chart(el, {
        type: 'doughnut',
        data: {
            labels: dist.map(d => d.name),
            datasets: [{
                data: dist.map(d => d.count),
                backgroundColor: ['#a8a29e', '#059669', '#0f1714'],
                borderWidth: 0
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });
});
</script>
@endpush
