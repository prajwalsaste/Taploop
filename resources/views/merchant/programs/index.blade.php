@extends('layouts.dashboard')

@section('title', 'Loyalty Programs & Offers — TapLoop')
@section('page_title', 'Loyalty Programs & Storefront Offers')
@section('page_subtitle', 'Configure digital stamp cards and promotional offers shown on your public page.')

@section('content')
<div class="grid gap-6 lg:grid-cols-12">
    {{-- Create New Program (Owner Only) --}}
    @if (auth()->user()->isBusinessOwner())
    <div class="tl-card p-6 lg:col-span-5"
         x-data="{ name: 'VIP Espresso Card', reward: 'Free Handcrafted Drink', stamps: 8, theme: 'obsidian' }">
        <h2 class="text-base font-bold text-stone-950">Create Loyalty Card</h2>

        <div class="mt-4 rounded-xl bg-gradient-to-br p-5 text-white transition"
             :class="{
                'from-slate-950 via-slate-900 to-emerald-950': theme === 'obsidian',
                'from-emerald-950 via-emerald-900 to-teal-800': theme === 'emerald',
                'from-stone-950 via-amber-950 to-amber-800': theme === 'amber',
                'from-slate-950 via-rose-950 to-pink-900': theme === 'rose',
                'from-slate-950 via-sky-950 to-indigo-900': theme === 'ocean'
             }">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-white/75" x-text="name || 'Program Name'"></span>
                <span class="rounded-full bg-white/15 px-2.5 py-0.5 font-mono text-[11px]" x-text="stamps + ' stamps'"></span>
            </div>
            <p class="mt-2 text-sm font-bold text-emerald-300" x-text="reward || 'Reward Title'"></p>
            <div class="mt-4 grid grid-cols-5 gap-2">
                <template x-for="i in Math.min(10, Number(stamps) || 8)" :key="i">
                    <div class="flex h-8 items-center justify-center rounded-lg border text-xs"
                         :class="i <= 3 ? 'border-emerald-400/50 bg-emerald-400/20 text-emerald-200' : 'border-white/15 bg-white/5 text-white/40'">
                        ★
                    </div>
                </template>
            </div>
        </div>

        <form method="POST" action="{{ route('merchant.programs.store') }}" enctype="multipart/form-data" class="mt-5 space-y-3.5">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="tl-label">Program Name</label>
                    <input name="name" x-model="name" type="text" required class="tl-input mt-1">
                </div>
                <div>
                    <label class="tl-label">Engine Type</label>
                    <select name="program_type" class="tl-input mt-1">
                        <option value="visit_stamps">Visit Stamps</option>
                        <option value="purchase_stamps">Purchase Stamps</option>
                        <option value="spend_points">Spend Points</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="tl-label">Reward Title</label>
                <input name="reward_title" x-model="reward" type="text" required class="tl-input mt-1">
            </div>
            <div class="grid grid-cols-3 gap-2.5">
                <div>
                    <label class="tl-label">Stamps</label>
                    <input name="stamps_required" x-model="stamps" type="number" min="3" max="20" required class="tl-input mt-1">
                </div>
                <div>
                    <label class="tl-label">Min Spend ₹</label>
                    <input name="min_spend_inr" type="number" min="0" value="0" class="tl-input mt-1">
                </div>
                <div>
                    <label class="tl-label">Max / Day</label>
                    <input name="max_stamps_per_day" type="number" min="1" max="20" value="5" required class="tl-input mt-1">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold uppercase text-stone-600">Card Theme</label>
                    <select name="card_theme" x-model="theme" class="mt-1 w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2.5 text-sm">
                        <option value="obsidian">Obsidian</option>
                        <option value="emerald">Emerald</option>
                        <option value="amber">Amber Gold</option>
                        <option value="rose">Rose Velvet</option>
                        <option value="ocean">Ocean Indigo</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-stone-600">Stamp Icon</label>
                    <select name="stamp_icon" class="mt-1 w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2.5 text-sm">
                        <option value="coffee">Coffee</option>
                        <option value="sparkles">Sparkles</option>
                        <option value="star">Star</option>
                        <option value="heart">Heart</option>
                        <option value="flame">Flame</option>
                        <option value="gift">Gift</option>
                    </select>
                </div>
            </div>
            <x-ui.media-uploader name="artwork_file" label="Card Artwork Image (Optional)" profile="artwork" />
            <button type="submit" class="tl-btn-primary w-full py-2.5">
                Launch Loyalty Program
            </button>
        </form>
    </div>
    @endif

    {{-- Right: Existing Programs + Promotional Offers --}}
    <div class="space-y-6 {{ auth()->user()->isBusinessOwner() ? 'lg:col-span-7' : 'lg:col-span-12' }}">
        <div class="space-y-4">
            @forelse ($programs as $program)
                <div class="tl-card p-6">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                        <div>
                            <div class="flex items-center gap-2.5">
                                <h3 class="text-lg font-bold text-stone-950">{{ $program->name }}</h3>
                                <span class="rounded-md px-2 py-0.5 text-[11px] font-semibold {{ $program->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">
                                    {{ $program->is_active ? 'Active' : 'Paused' }}
                                </span>
                            </div>
                            <p class="mt-1 text-sm font-medium text-emerald-700">Reward: {{ $program->reward_title }}</p>
                            <p class="mt-1 text-xs text-stone-500">{{ $program->stamps_required }} stamps · Max {{ $program->max_stamps_per_day }}/day · v{{ $program->version ?? 1 }}</p>
                        </div>
                        @if (auth()->user()->isBusinessOwner())
                            <form method="POST" action="{{ route('merchant.programs.toggle', $program) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="tl-btn-secondary py-1.5 text-xs">
                                    {{ $program->is_active ? 'Pause' : 'Activate' }}
                                </button>
                            </form>
                        @endif
                    </div>
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 pt-4 text-xs">
                        <div class="flex gap-4 font-semibold text-stone-700">
                            <span>{{ $program->customer_cards_count }} cards</span>
                            <span>{{ $program->reward_vouchers_count }} rewards unlocked</span>
                        </div>
                        <a href="{{ route('join.show', $program->enrollment_qr_token) }}" target="_blank" class="inline-flex items-center gap-1.5 font-semibold text-emerald-700 hover:underline">
                            Enrollment Link <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                        </a>
                    </div>
                </div>
            @empty
                <x-ui.empty-state icon="award" title="No loyalty programs yet" description="Create your first punch card program on the left." />
            @endforelse
        </div>

        {{-- Storefront Offers --}}
        @php $offers = auth()->user()->tenant->offers()->get(); @endphp
        <div class="tl-card p-6">
            <h2 class="text-base font-bold text-stone-950">Available Storefront Offers</h2>
            <form method="POST" action="{{ route('merchant.offers.store') }}" enctype="multipart/form-data" class="mt-4 grid gap-3 sm:grid-cols-3">
                @csrf
                <input name="title" type="text" required placeholder="Offer title (e.g. 15% Off Morning Brew)" class="tl-input text-xs sm:col-span-2">
                <input name="badge_text" type="text" placeholder="Badge (e.g. WEEKDAY)" class="tl-input text-xs">
                <input name="description" type="text" placeholder="Short description" class="tl-input text-xs sm:col-span-3">
                <div class="sm:col-span-2">
                    <x-ui.media-uploader name="image_file" label="Offer Banner Image (Optional)" profile="offer" />
                </div>
                <div class="flex items-end">
                    <button type="submit" class="tl-btn-primary w-full text-xs">Add Offer</button>
                </div>
            </form>

            <div class="mt-4 space-y-2.5">
                @foreach ($offers as $offer)
                    <div class="flex items-center justify-between gap-3 rounded-2xl border border-stone-200 bg-stone-50/70 p-3.5 text-xs">
                        <div>
                            <span class="rounded bg-emerald-100 px-2 py-0.5 text-[10px] font-bold uppercase text-emerald-800">{{ $offer->badge_text ?: 'OFFER' }}</span>
                            <p class="mt-1 font-bold text-stone-900">{{ $offer->title }}</p>
                        </div>
                        <form method="POST" action="{{ route('merchant.offers.destroy', $offer) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1 font-semibold text-rose-700 hover:bg-rose-50">Remove</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
