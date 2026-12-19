@extends('layouts.dashboard')

@section('title', 'Staff QR Scanner — TapLoop')
@section('page_title', 'Counter QR Scanner & Loyalty POS')
@section('page_subtitle', 'Scan membership QR codes or search by card code/phone to issue stamps & redeem rewards.')

@section('content')
<div
    x-data="staffScanner({
        lookupUrl: '{{ route('staff.scanner.lookup') }}',
        stampUrl: '{{ route('staff.scanner.stamp') }}',
        redeemUrl: '{{ route('staff.scanner.redeem') }}',
        csrf: '{{ csrf_token() }}',
        prefill: '{{ $prefillCode }}',
        defaultBranchId: '{{ $user->branch_id ?? ($branches->first()?->id ?? '') }}'
    })"
    class="grid gap-6 lg:grid-cols-12"
>
    {{-- Left: Camera + Manual Code / Phone Search --}}
    <div class="space-y-5 lg:col-span-5">
        <div class="tl-card p-5 sm:p-6">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-stone-950">Scan or Search Member</h2>
                <div class="flex items-center gap-2 text-xs font-semibold">
                    <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-emerald-700">{{ $todayScans }} stamps today</span>
                    <span class="rounded-lg bg-amber-50 px-2.5 py-1 text-amber-800">{{ $todayRedemptions }} redeemed</span>
                </div>
            </div>

            <div class="mt-4 overflow-hidden rounded-2xl border border-stone-200 bg-stone-950">
                <div id="qr-reader" class="w-full" x-show="cameraActive"></div>
                <div x-show="!cameraActive" class="flex flex-col items-center justify-center px-4 py-7 text-center text-white">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-500/20 text-emerald-400">
                        <i data-lucide="camera" class="h-6 w-6"></i>
                    </span>
                    <p class="mt-3 text-sm font-semibold">Ready for Phone Camera or Handheld Scanner</p>
                    <p class="mt-1 text-xs text-stone-400">Scan customer QR pass, or enter card code, voucher code, or phone below.</p>
                    <button type="button" @click="toggleCamera()" class="mt-4 inline-flex items-center gap-2 rounded-xl bg-emerald-500 px-4 py-2 text-xs font-bold text-stone-950 hover:bg-emerald-400">
                        <i data-lucide="scan-line" class="h-4 w-4"></i> Start Camera Scanner
                    </button>
                </div>
                <div x-show="cameraActive" class="flex justify-center bg-stone-900 p-2">
                    <button type="button" @click="toggleCamera()" class="rounded-lg bg-white/10 px-3 py-1.5 text-xs font-semibold text-white hover:bg-white/20">Stop Camera</button>
                </div>
            </div>

            <p x-show="cameraError" x-text="cameraError" class="mt-2 text-xs text-amber-700"></p>

            <form @submit.prevent="lookup()" class="mt-4 flex gap-2">
                <input
                    type="text"
                    x-model="code"
                    placeholder="Card code, phone, or voucher QR"
                    class="tl-input min-w-0 flex-1 font-mono text-xs sm:text-sm"
                >
                <button type="submit" :disabled="loading" class="tl-btn-dark shrink-0">
                    <span x-show="!loading">Lookup</span>
                    <span x-show="loading">...</span>
                </button>
            </form>

            @if ($recentCards->isNotEmpty())
                <div class="mt-5 border-t border-stone-100 pt-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Recent Members in Workspace</p>
                    <div class="mt-2.5 grid gap-2">
                        @foreach ($recentCards as $recent)
                            <button type="button" @click="code = '{{ $recent->card_code }}'; lookup();"
                                class="flex items-center justify-between rounded-xl border border-stone-200/80 bg-stone-50/70 px-3 py-2 text-left text-xs transition hover:border-emerald-300 hover:bg-emerald-50/50">
                                <div>
                                    <span class="font-bold text-stone-900">{{ $recent->customer?->name }}</span>
                                    <span class="ml-2 font-mono text-stone-500">{{ $recent->card_code }}</span>
                                </div>
                                <span class="font-semibold text-emerald-700">{{ $recent->current_stamps }}/{{ $recent->program?->stamps_required }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Right: Scanned Card & Stamp/Redeem Engine --}}
    <div class="space-y-5 lg:col-span-7">
        <div x-show="feedback.message" x-cloak
             :class="feedback.type === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900'"
             class="flex items-start gap-3 rounded-2xl border p-4 text-sm font-medium shadow-2xs">
            <span x-text="feedback.message" class="flex-1"></span>
            <button type="button" @click="feedback.message = ''" class="opacity-60 hover:opacity-100">✕</button>
        </div>

        <div x-show="!card && !loading" class="tl-card border-dashed p-10 text-center">
            <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-lg bg-stone-100 text-stone-500">
                <i data-lucide="qr-code" class="h-5 w-5"></i>
            </span>
            <h3 class="mt-3 text-base font-bold text-stone-900">Waiting for Customer Scan</h3>
            <p class="mt-1 text-sm text-stone-500">Look up a customer card or voucher QR to award stamps or redeem rewards safely.</p>
        </div>

        <div x-show="card" x-cloak class="space-y-5">
            <div class="tl-card p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700" x-text="card?.program_name"></span>
                        <h3 class="mt-2 text-2xl font-extrabold text-stone-950" x-text="card?.customer_name"></h3>
                        <p class="text-xs text-stone-500">
                            <span x-text="card?.customer_email"></span> · <span class="font-mono font-semibold text-stone-700" x-text="card?.card_code"></span>
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="tabular-nums text-3xl font-extrabold text-emerald-600">
                            <span x-text="card?.current_stamps"></span><span class="text-lg text-stone-400"> / <span x-text="card?.stamps_required"></span></span>
                        </p>
                        <p class="text-xs text-stone-500">Lifetime: <span x-text="card?.lifetime_stamps"></span> stamps</p>
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-4 gap-2.5 sm:grid-cols-8">
                    <template x-for="slot in (card?.stamps_required || 8)" :key="slot">
                        <div class="flex h-11 items-center justify-center rounded-xl border text-xs font-bold transition"
                             :class="slot <= (card?.current_stamps || 0) ? 'border-emerald-500 bg-emerald-500 text-white shadow-2xs' : 'border-stone-200 bg-stone-50 text-stone-300'">
                            ✓
                        </div>
                    </template>
                </div>

                <template x-if="scannedVoucher && scannedVoucher.status !== 'available'">
                    <div class="mt-5 rounded-2xl border border-rose-300 bg-rose-50 p-4 text-sm text-rose-900">
                        <p class="font-bold">Voucher Already <span x-text="scannedVoucher.status.toUpperCase()"></span></p>
                        <p class="mt-0.5 text-xs">
                            Code <span class="font-mono font-semibold" x-text="scannedVoucher.voucher_code"></span>
                            was redeemed <span x-text="scannedVoucher.redeemed_at || ''"></span>. Duplicate redemption is blocked.
                        </p>
                    </div>
                </template>

                {{-- Award Stamps with Bill Amount (INR) & Purchase Reference --}}
                <div class="mt-6 border-t border-stone-100 pt-5">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-stone-500">Award Eligible Stamps</h4>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label class="tl-label">Branch</label>
                            <select x-model="branchId" @disabled(! $user->isBusinessOwner() && $user->branch_id) class="tl-input mt-1 text-xs">
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-stone-500">Purchase Ref / Bill #</label>
                            <input type="text" x-model="purchaseReference" placeholder="INV-1042"
                                class="mt-1 w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 font-mono text-xs uppercase outline-none focus:border-emerald-500">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-stone-500">Amount (INR ₹)</label>
                            <input type="number" step="0.01" min="0" x-model="purchaseAmount" placeholder="450"
                                class="mt-1 w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-xs outline-none focus:border-emerald-500">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-stone-500">Note</label>
                            <input type="text" x-model="note" placeholder="Latte + Croissant"
                                class="mt-1 w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-xs outline-none focus:border-emerald-500">
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2.5">
                        <button type="button" @click="award(1)" :disabled="submitting" class="inline-flex flex-1 items-center justify-center gap-2 rounded-2xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white shadow-sm hover:bg-emerald-700 disabled:opacity-50">
                            <span>+1 Stamp</span>
                        </button>
                        <button type="button" @click="award(2)" :disabled="submitting" class="inline-flex items-center justify-center rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-800 hover:bg-emerald-100 disabled:opacity-50">+2</button>
                        <button type="button" @click="award(3)" :disabled="submitting" class="inline-flex items-center justify-center rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-800 hover:bg-emerald-100 disabled:opacity-50">+3</button>
                    </div>
                </div>
            </div>

            <div class="tl-card p-6">
                <h4 class="text-sm font-bold text-stone-950">Available Reward Vouchers</h4>
                <template x-if="(card?.available_vouchers || []).length === 0">
                    <p class="mt-2 text-xs text-stone-500">No unlocked rewards ready on this card yet.</p>
                </template>
                <div class="mt-3 space-y-2.5">
                    <template x-for="voucher in (card?.available_vouchers || [])" :key="voucher.id">
                        <div class="flex flex-col justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50/70 p-4 sm:flex-row sm:items-center">
                            <div>
                                <p class="text-sm font-bold text-stone-950" x-text="voucher.reward_title"></p>
                                <p class="font-mono text-xs text-amber-800" x-text="voucher.voucher_code + ' · Issued ' + (voucher.issued_at || '')"></p>
                            </div>
                            <button type="button" @click="redeem(voucher.id)" :disabled="submitting"
                                class="rounded-xl bg-amber-500 px-4 py-2 text-xs font-extrabold text-stone-950 shadow-2xs hover:bg-amber-400 disabled:opacity-50">
                                Redeem Reward
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function staffScanner(config) {
    return {
        code: config.prefill || '',
        branchId: config.defaultBranchId || '',
        purchaseReference: '',
        purchaseAmount: '',
        note: '',
        loading: false,
        submitting: false,
        cameraActive: false,
        cameraError: '',
        qrInstance: null,
        card: null,
        scannedVoucher: null,
        feedback: { type: 'success', message: '' },

        init() {
            if (this.code) {
                this.lookup();
            }
        },

        async toggleCamera() {
            this.cameraError = '';
            if (this.cameraActive && this.qrInstance) {
                await this.qrInstance.stop().catch(() => {});
                this.cameraActive = false;
                return;
            }
            try {
                const QrClass = window.loadQrScanner ? await window.loadQrScanner() : window.Html5Qrcode;
                if (!QrClass) {
                    this.cameraError = 'Camera scanner library unavailable. Enter code manually below.';
                    return;
                }
                this.cameraActive = true;
                await this.$nextTick();
                this.qrInstance = new QrClass('qr-reader');
                await this.qrInstance.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 220, height: 220 } },
                    (decodedText) => {
                        this.code = decodedText;
                        this.lookup();
                        this.toggleCamera();
                    }
                );
            } catch {
                this.cameraActive = false;
                this.cameraError = 'Camera unavailable or permission denied. Use manual code or phone lookup below.';
            }
        },

        async lookup() {
            if (!this.code.trim()) return;
            this.loading = true;
            this.feedback.message = '';
            try {
                const res = await fetch(config.lookupUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': config.csrf },
                    body: JSON.stringify({ code: this.code.trim() }),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.card = null;
                    this.scannedVoucher = null;
                    this.feedback = { type: 'error', message: data.message || 'Not found.' };
                } else {
                    this.card = data.card;
                    this.scannedVoucher = data.scanned_voucher;
                }
            } catch {
                this.feedback = { type: 'error', message: 'Network error while looking up code.' };
            } finally {
                this.loading = false;
            }
        },

        async award(stamps) {
            if (!this.card || this.submitting) return;
            this.submitting = true;
            this.feedback.message = '';
            try {
                const res = await fetch(config.stampUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': config.csrf },
                    body: JSON.stringify({
                        card_id: this.card.id,
                        stamps: stamps,
                        branch_id: this.branchId || null,
                        purchase_reference: this.purchaseReference || null,
                        purchase_amount: this.purchaseAmount || null,
                        note: this.note || null,
                    }),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.feedback = { type: 'error', message: data.message || 'Could not add stamp.' };
                } else {
                    this.card = { ...this.card, ...data.card };
                    this.purchaseReference = '';
                    this.purchaseAmount = '';
                    this.note = '';
                    this.feedback = { type: 'success', message: data.message };
                }
            } catch {
                this.feedback = { type: 'error', message: 'Network error while issuing stamps.' };
            } finally {
                this.submitting = false;
            }
        },

        async redeem(voucherId) {
            if (this.submitting) return;
            this.submitting = true;
            this.feedback.message = '';
            try {
                const res = await fetch(config.redeemUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': config.csrf },
                    body: JSON.stringify({ voucher_id: voucherId, branch_id: this.branchId || null }),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.feedback = { type: 'error', message: data.message || 'Redemption blocked.' };
                } else {
                    this.card.available_vouchers = data.available_vouchers;
                    this.card.rewards_redeemed = (this.card.rewards_redeemed || 0) + 1;
                    this.scannedVoucher = null;
                    this.feedback = { type: 'success', message: data.message };
                }
            } catch {
                this.feedback = { type: 'error', message: 'Network error while redeeming voucher.' };
            } finally {
                this.submitting = false;
            }
        },
    };
}
</script>
@endpush
