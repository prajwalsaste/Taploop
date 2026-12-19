@extends('layouts.dashboard')

@section('title', 'Business Insights & ROI — TapLoop')
@section('page_title', 'Business Insights & Transparent ROI Calculator')
@section('page_subtitle', 'Measured MySQL activity compared separately from editable ROI modeling assumptions.')

@section('content')
<div class="space-y-6">
    {{-- Measured Database Insights --}}
    <div>
        <h2 class="text-xs font-bold uppercase tracking-wider text-stone-500">Measured Activity (From Database Records)</h2>
        <div class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-ui.stat-card label="Menu Engagement" :value="$measured['menu_views'] . ' opens'" :hint="$measured['menu_item_clicks'] . ' item interactions'" icon="utensils" tone="emerald" />
            <x-ui.stat-card label="Verified Repeat Guests" :value="$measured['verified_repeat_customers']" :hint="$measured['retention_rate'] . '% of ' . $measured['total_members'] . ' members'" icon="users" tone="emerald" />
            <x-ui.stat-card label="NFC & QR Acquisition" :value="$measured['tag_scans'] . ' scans'" :hint="$measured['stamps_issued'] . ' stamps · ' . $measured['rewards_redeemed'] . ' redemptions'" icon="radio" tone="neutral" />
            <x-ui.stat-card label="Feedback Rating" :value="($measured['avg_feedback'] ?: '—') . ' ★'" :hint="$measured['feedback_count'] . ' private reviews'" icon="star" tone="amber" />
        </div>
    </div>

    {{-- Interactive Transparent ROI Calculator --}}
    <div class="tl-card p-6"
         x-data="{
            avgBill: 350,
            repeatCustomers: {{ max(10, $measured['verified_repeat_customers']) }},
            extraVisitsPerMonth: 1.5,
            rewardCost: 120,
            monthlySubscription: {{ $defaultSubscriptionInr }},
            oldMenuPrintCost: 2500,
            get estimatedGrossIncremental() {
                return Math.round(this.repeatCustomers * this.extraVisitsPerMonth * this.avgBill);
            },
            get estimatedRewardExpense() {
                return Math.round(this.repeatCustomers * 0.4 * this.rewardCost);
            },
            get netEstimatedBenefit() {
                return this.estimatedGrossIncremental + Number(this.oldMenuPrintCost) - this.estimatedRewardExpense - Number(this.monthlySubscription);
            }
         }">
        <div class="flex flex-col justify-between gap-2 border-b border-stone-100 pb-4 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-base font-bold text-stone-950">Optional ROI Estimator (Editable Assumptions)</h2>
                <p class="text-xs text-stone-500">These projections are modeled from your inputs below—not guaranteed or claimed as TapLoop-attributed revenue.</p>
            </div>
            <span class="rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-800">Model Output (Assumptions)</span>
        </div>

        <div class="mt-5 grid gap-6 lg:grid-cols-12">
            <div class="grid gap-4 sm:grid-cols-2 lg:col-span-7">
                <div>
                    <label class="tl-label">Average Bill Value (₹)</label>
                    <input type="number" min="0" x-model.number="avgBill" class="tl-input mt-1">
                </div>
                <div>
                    <label class="tl-label">Repeat Customers Participating</label>
                    <input type="number" min="0" x-model.number="repeatCustomers" class="tl-input mt-1">
                </div>
                <div>
                    <label class="tl-label">Est. Extra Visits / Customer / Mo</label>
                    <input type="number" step="0.1" min="0" x-model.number="extraVisitsPerMonth" class="tl-input mt-1">
                </div>
                <div>
                    <label class="tl-label">Estimated Reward Cost (₹)</label>
                    <input type="number" min="0" x-model.number="rewardCost" class="tl-input mt-1">
                </div>
                <div>
                    <label class="tl-label">Monthly TapLoop Plan (₹)</label>
                    <input type="number" min="0" x-model.number="monthlySubscription" class="tl-input mt-1">
                </div>
                <div>
                    <label class="tl-label">Prior Menu Printing Spend / Mo (₹)</label>
                    <input type="number" min="0" x-model.number="oldMenuPrintCost" class="tl-input mt-1">
                </div>
            </div>

            <div class="flex flex-col justify-between rounded-xl border border-stone-200 bg-[#F7F7F5] p-5 lg:col-span-5">
                <div class="space-y-3 text-xs">
                    <div class="flex justify-between">
                        <span class="text-stone-600">Est. incremental visit billings</span>
                        <span class="font-mono font-bold text-stone-950" x-text="'₹' + estimatedGrossIncremental.toLocaleString('en-IN')"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-stone-600">Menu printing cost avoided</span>
                        <span class="font-mono font-bold text-emerald-700" x-text="'+ ₹' + Number(oldMenuPrintCost).toLocaleString('en-IN')"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-stone-600">Est. reward fulfillment cost</span>
                        <span class="font-mono font-bold text-rose-700" x-text="'- ₹' + estimatedRewardExpense.toLocaleString('en-IN')"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-stone-600">TapLoop monthly subscription</span>
                        <span class="font-mono font-bold text-stone-700" x-text="'- ₹' + Number(monthlySubscription).toLocaleString('en-IN')"></span>
                    </div>
                </div>
                <div class="mt-4 border-t border-stone-200 pt-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Estimated Monthly Net Impact</p>
                    <p class="mt-1 font-mono text-3xl font-extrabold" :class="netEstimatedBenefit >= 0 ? 'text-emerald-700' : 'text-rose-700'" x-text="'₹' + netEstimatedBenefit.toLocaleString('en-IN')"></p>
                </div>
            </div>
        </div>
    </div>

    {{-- Branch & Staff Activity --}}
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="tl-card p-5">
            <h2 class="text-sm font-bold text-stone-950">Branch Engagement Comparison</h2>
            <div class="mt-3 space-y-2.5 text-xs">
                @foreach ($branchComparison as $b)
                    <div class="flex items-center justify-between rounded-lg border border-stone-200 bg-[#F7F7F5] p-3">
                        <div>
                            <p class="font-bold text-stone-900">{{ $b->name }}</p>
                            <p class="text-stone-500">{{ $b->total_qr_tags }} tags · {{ $b->customer_cards_count }} cards</p>
                        </div>
                        <span class="font-mono font-bold text-emerald-700">{{ $b->stamp_transactions_count }} events</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="tl-card p-5">
            <h2 class="text-sm font-bold text-stone-950">Staff Counter Activity</h2>
            <div class="mt-3 space-y-2.5 text-xs">
                @forelse ($staffActivity as $row)
                    <div class="flex items-center justify-between rounded-lg border border-stone-200 bg-[#F7F7F5] p-3">
                        <div>
                            <p class="font-bold text-stone-900">{{ $row->staff?->name ?? 'Staff' }}</p>
                            <p class="text-stone-500">{{ $row->actions_count }} verified counter actions</p>
                        </div>
                        <span class="font-mono font-bold text-stone-900">{{ $row->stamps_total }} stamps</span>
                    </div>
                @empty
                    <p class="py-6 text-center text-xs text-stone-500">No staff scan activity recorded yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
