@extends('layouts.dashboard')

@section('title', 'Retention Analytics — TapLoop')
@section('page_title', 'Customer Retention & Visit Analytics')
@section('page_subtitle', 'Real database metrics on repeat visits, NFC/QR traffic, and branch volume.')

@section('header_actions')
    <div class="flex gap-1.5 rounded-xl border border-stone-200 bg-white p-1 text-xs font-semibold">
        @foreach ([7 => '7D', 14 => '14D', 30 => '30D'] as $d => $lbl)
            <a href="{{ route('merchant.analytics.index', ['days' => $d]) }}" class="rounded-lg px-2.5 py-1 {{ $days === $d ? 'bg-emerald-600 text-white' : 'text-stone-600 hover:bg-stone-50' }}">{{ $lbl }}</a>
        @endforeach
    </div>
@endsection

@section('content')
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <x-ui.stat-card label="Repeat Customer Rate" :value="$repeatRate . '%'" :hint="$repeatCustomers . ' of ' . $totalCards . ' members returned'" icon="trending-up" tone="emerald" />
    <x-ui.stat-card label="New Members (" . $days . "d)" :value="$newCustomersPeriod" hint="Enrolled in selected window" icon="user-plus" tone="emerald" />
    <x-ui.stat-card label="Tag Visits & Stamps" :value="$totalTagVisits . ' / ' . $totalStamps" :hint="$totalRedemptions . ' rewards claimed'" icon="radio" tone="amber" />
    <x-ui.stat-card label="Recorded Bill Volume" :value="'₹' . number_format($totalRevenueInr, 0)" :hint="'Avg feedback: ' . ($avgFeedback ?: '—') . ' ★'" icon="indian-rupee" tone="slate" />
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-12">
    <div class="rounded-3xl border border-stone-200/90 bg-white p-6 shadow-2xs lg:col-span-8">
        <h2 class="text-base font-bold text-stone-950">Stamps, Tag Visits &amp; New Members ({{ $days }} Days)</h2>
        <div class="mt-4 h-72">
            <canvas id="analyticsTrendChart"></canvas>
        </div>
    </div>

    <div class="rounded-3xl border border-stone-200/90 bg-white p-6 shadow-2xs lg:col-span-4">
        <h2 class="text-base font-bold text-stone-950">Branch Performance</h2>
        <div class="mt-4 space-y-3">
            @foreach ($branchStats as $b)
                <div class="rounded-2xl border border-stone-200 bg-stone-50/70 p-4">
                    <div class="flex items-center justify-between">
                        <p class="font-bold text-stone-900">{{ $b->name }}</p>
                        <span class="font-mono text-xs text-stone-500">{{ $b->code }}</span>
                    </div>
                    <p class="mt-1 text-xs text-stone-600">{{ $b->customer_cards_count }} enrolled cards · {{ $b->stamp_transactions_count }} counter events</p>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', async () => {
    const el = document.getElementById('analyticsTrendChart');
    if (!el || !window.loadChartJs) return;
    const Chart = await window.loadChartJs();
    new Chart(el, {
        type: 'line',
        data: {
            labels: @json($labels),
            datasets: [
                { label: 'Stamps', data: @json($stampsSeries), borderColor: '#059669', backgroundColor: 'rgba(16,185,129,0.12)', tension: 0.35, fill: true },
                { label: 'Tag Visits', data: @json($visitsSeries), borderColor: '#d97706', tension: 0.35 },
                { label: 'New Members', data: @json($membersSeries), borderColor: '#0f172a', tension: 0.35 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
});
</script>
@endpush
