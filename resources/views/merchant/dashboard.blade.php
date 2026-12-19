@extends('layouts.dashboard')

@section('title', $tenant->name . ' — TapLoop Overview')
@section('page_title', 'Operations Overview')
@section('page_subtitle', $tenant->name . ' · Verified visits, retention, menu engagement & branch activity')

@section('header_actions')
    <a href="{{ route('merchant.experience.edit') }}" class="tl-btn-secondary hidden py-1.5 text-xs sm:inline-flex">
        <i data-lucide="smartphone" class="h-3.5 w-3.5 text-emerald-700"></i> Experience Builder
    </a>
    <a href="{{ route('staff.scanner') }}" class="tl-btn-primary py-1.5 text-xs">
        <i data-lucide="scan-line" class="h-3.5 w-3.5"></i> Staff Scanner
    </a>
@endsection

@section('content')
<div
    x-data="{
        stats: @js($stats),
        recent: @js($recentTransactions),
        lastSynced: 'Just now',
        timer: null,
        init() {
            this.startPolling();
            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    clearInterval(this.timer);
                    this.timer = null;
                } else {
                    this.fetchLive();
                    this.startPolling();
                }
            });
        },
        startPolling() {
            if (this.timer) clearInterval(this.timer);
            this.timer = setInterval(() => {
                if (!document.hidden) this.fetchLive();
            }, 15000);
        },
        async fetchLive() {
            try {
                const url = '{{ route('merchant.live_metrics', request()->query()) }}';
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                if (data.ok) {
                    this.stats = data.stats;
                    this.recent = data.recent_transactions;
                    this.lastSynced = data.updated_at;
                }
            } catch {}
        }
    }"
    class="space-y-6"
>
    @if (!empty($setupChecklist) && !($setupComplete ?? true))
        <div class="tl-card border-emerald-200 bg-emerald-50/40 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs font-bold text-stone-950">Quick Launch Checklist — Complete your storefront in 4 steps</p>
                <span class="text-[11px] font-semibold text-emerald-800">{{ count(array_filter($setupChecklist)) }}/4 ready</span>
            </div>
            <div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-4 text-xs">
                <a href="{{ route('merchant.experience.edit') }}" class="flex items-center gap-2 rounded-lg border border-stone-200 bg-white px-3 py-2 font-semibold {{ $setupChecklist['branding'] ? 'text-emerald-700' : 'text-stone-800' }}">
                    <i data-lucide="{{ $setupChecklist['branding'] ? 'check-circle-2' : 'circle' }}" class="h-3.5 w-3.5 shrink-0"></i> 1. Branding &amp; Wi-Fi
                </a>
                <a href="{{ route('merchant.menu.index') }}" class="flex items-center gap-2 rounded-lg border border-stone-200 bg-white px-3 py-2 font-semibold {{ $setupChecklist['menu'] ? 'text-emerald-700' : 'text-stone-800' }}">
                    <i data-lucide="{{ $setupChecklist['menu'] ? 'check-circle-2' : 'circle' }}" class="h-3.5 w-3.5 shrink-0"></i> 2. Digital Menu
                </a>
                <a href="{{ route('merchant.programs.index') }}" class="flex items-center gap-2 rounded-lg border border-stone-200 bg-white px-3 py-2 font-semibold {{ $setupChecklist['program'] ? 'text-emerald-700' : 'text-stone-800' }}">
                    <i data-lucide="{{ $setupChecklist['program'] ? 'check-circle-2' : 'circle' }}" class="h-3.5 w-3.5 shrink-0"></i> 3. Loyalty Card
                </a>
                <a href="{{ route('merchant.qr.index') }}" class="flex items-center gap-2 rounded-lg border border-stone-200 bg-white px-3 py-2 font-semibold {{ $setupChecklist['qr'] ? 'text-emerald-700' : 'text-stone-800' }}">
                    <i data-lucide="{{ $setupChecklist['qr'] ? 'check-circle-2' : 'circle' }}" class="h-3.5 w-3.5 shrink-0"></i> 4. Print QR Stand
                </a>
            </div>
        </div>
    @endif

    {{-- Date Range & Branch Filters --}}
    <div class="tl-card flex flex-col gap-3 p-4 lg:flex-row lg:items-center lg:justify-between">
        <form method="GET" action="{{ route('merchant.dashboard') }}" class="flex flex-wrap items-center gap-2 text-xs">
            @foreach (['today' => 'Today', '7d' => 'Last 7 days', '30d' => 'Last 30 days', '90d' => 'Last 90 days'] as $key => $label)
                <button type="submit" name="range" value="{{ $key }}"
                    class="rounded-lg px-3 py-1.5 font-semibold transition {{ $range === $key ? 'bg-stone-900 text-white' : 'border border-stone-200 bg-white text-stone-700 hover:bg-stone-50' }}">
                    {{ $label }}
                </button>
            @endforeach

            <div class="flex items-center gap-1.5">
                <input type="date" name="start_date" value="{{ $since->format('Y-m-d') }}" class="rounded-lg border border-stone-200 px-2.5 py-1 text-xs">
                <span class="text-stone-400">to</span>
                <input type="date" name="end_date" value="{{ $until->format('Y-m-d') }}" class="rounded-lg border border-stone-200 px-2.5 py-1 text-xs">
                <button type="submit" name="range" value="custom" class="rounded-lg border border-stone-200 px-2.5 py-1 font-semibold hover:bg-stone-50">Apply</button>
            </div>

            @if (!auth()->user()->isBranchManager())
                <select name="branch_id" onchange="this.form.submit()" class="rounded-lg border border-stone-200 bg-white px-3 py-1.5 text-xs font-medium">
                    <option value="">All Branches</option>
                    @foreach ($branches as $b)
                        <option value="{{ $b->id }}" @selected((string)$branchId === (string)$b->id)>{{ $b->name }}</option>
                    @endforeach
                </select>
            @endif
        </form>

        <div class="flex items-center gap-2 text-xs text-stone-500">
            <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
            <span>Auto-syncing (<span x-text="lastSynced"></span>)</span>
        </div>
    </div>

    {{-- Operational Metric Grid (Explicitly distinguishes Public Scans vs Verified Visits) --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat-card label="Total Members" :value="$stats['total_members']" :hint="$stats['new_customers'] . ' new · ' . $stats['active_members'] . ' active in period'" icon="users" tone="emerald" />
        <x-ui.stat-card label="Repeat Retention" :value="$stats['retention_rate'] . '%'" :hint="$stats['verified_repeat'] . ' verified repeat customers (2+ stamps)'" icon="trending-up" tone="emerald" />
        <x-ui.stat-card label="Verified Visits & Stamps" :value="$stats['verified_visits'] . ' visits'" :hint="$stats['stamps_issued'] . ' stamps issued by staff'" icon="stamp" tone="neutral" />
        <x-ui.stat-card label="Rewards & Redemption" :value="$stats['rewards_redeemed'] . ' / ' . $stats['rewards_earned']" :hint="$stats['redemption_rate'] . '% lifetime redemption rate'" icon="gift" tone="amber" />
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.stat-card label="Public Tag Scans" :value="$stats['public_tag_scans']" hint="Public QR/NFC page opens (not purchases)" icon="radio" tone="neutral" />
        <x-ui.stat-card label="Menu Engagement" :value="$stats['menu_engagement']" :hint="$stats['menu_items_count'] . ' available items tracked'" icon="utensils" tone="neutral" />
        <x-ui.stat-card label="Private Feedback" :value="($stats['avg_feedback'] ?: '—') . ' ★'" :hint="$stats['feedback_count'] . ' submissions in selected window'" icon="star" tone="amber" />
    </div>

    {{-- Charts + Branch Performance --}}
    <div class="grid gap-6 lg:grid-cols-12">
        <div class="tl-card p-6 lg:col-span-8">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-stone-950">Verified Visits vs Public Tag Scans</h2>
                    <p class="text-xs text-stone-500">Staff-verified stamps compared against public NFC/QR page scans</p>
                </div>
            </div>
            <div class="mt-4 h-64">
                <canvas id="activityChart"></canvas>
            </div>
        </div>

        <div class="tl-card p-6 lg:col-span-4">
            <h2 class="text-sm font-bold text-stone-950">Branch Performance</h2>
            <p class="text-xs text-stone-500">Members &amp; verified visits per location</p>
            <div class="mt-4 space-y-2.5">
                @forelse ($branchPerformance as $b)
                    <div class="flex items-center justify-between rounded-lg border border-stone-200 bg-[#F7F7F5] px-3.5 py-2.5 text-xs">
                        <div>
                            <p class="font-bold text-stone-900">{{ $b->name }}</p>
                            <p class="text-stone-500">{{ $b->customer_cards_count }} {{ Str::plural('member', $b->customer_cards_count) }}</p>
                        </div>
                        <span class="font-mono font-bold text-emerald-700">{{ $b->verified_visits_count }} visits</span>
                    </div>
                @empty
                    <p class="text-xs text-stone-500">No active branches configured.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Recent Verified Counter Transactions --}}
    <div class="tl-card">
        <div class="flex items-center justify-between border-b border-stone-100 px-6 py-4">
            <h2 class="text-sm font-bold text-stone-950">Live Counter Activity</h2>
            <a href="{{ route('merchant.insights.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Insights &amp; ROI →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-100 text-left text-xs">
                <thead class="bg-stone-50 font-semibold uppercase tracking-wider text-stone-500">
                    <tr>
                        <th class="px-6 py-3">Member</th>
                        <th class="px-6 py-3">Event</th>
                        <th class="px-6 py-3">Branch</th>
                        <th class="px-6 py-3 text-right">Time</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    <template x-for="tx in recent" :key="tx.id">
                        <tr>
                            <td class="px-6 py-3">
                                <p class="font-bold text-stone-900" x-text="tx.member"></p>
                                <p class="font-mono text-stone-500" x-text="tx.card_code"></p>
                            </td>
                            <td class="px-6 py-3">
                                <span class="rounded-md px-2 py-0.5 font-semibold"
                                      :class="tx.type === 'reward_redeemed' ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-700'"
                                      x-text="tx.type === 'stamp_earned' ? ('+' + tx.stamps_delta + ' Stamp') : tx.type.replace('_', ' ')">
                                </span>
                            </td>
                            <td class="px-6 py-3 text-stone-600" x-text="tx.branch"></td>
                            <td class="px-6 py-3 text-right text-stone-400" x-text="tx.time"></td>
                        </tr>
                    </template>
                    <tr x-show="recent.length === 0">
                        <td colspan="4" class="px-6 py-8 text-center text-stone-500">No counter transactions recorded in this period yet.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', async () => {
    const canvas = document.getElementById('activityChart');
    if (!canvas || !window.loadChartJs) return;
    const Chart = await window.loadChartJs();
    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: @json($chartLabels),
            datasets: [
                { label: 'Verified Visits (Stamps)', data: @json($chartVisits), backgroundColor: '#047857', borderRadius: 4, barThickness: 12 },
                { label: 'Public Tag Scans', data: @json($chartScans), backgroundColor: '#d6d3d1', borderRadius: 4, barThickness: 12 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10 } } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f5f5f4' } }, x: { grid: { display: false } } }
        }
    });
});
</script>
@endpush
