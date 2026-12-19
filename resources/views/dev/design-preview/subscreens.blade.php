{{-- Dedicated Working Feature Screens for Design Preview Variations --}}

{{-- 1. VIEW MENU --}}
<div x-show="screen === 'menu'" x-cloak class="tl-screen-enter min-h-screen pb-10" style="background-color: var(--dp-surface);">
    <div class="sticky top-0 z-20 flex h-14 items-center justify-between px-4 shadow-xs" style="background-color: var(--dp-hero-bg); color: var(--dp-hero-fg);">
        <button type="button" @click="back()" class="flex items-center gap-1.5 text-[13px] font-semibold opacity-90 transition hover:opacity-100 active:scale-95">
            <i data-lucide="arrow-left" class="h-[18px] w-[18px]"></i>
            <span>Back</span>
        </button>
        <span class="{{ $fontClass }} text-[20px] font-semibold">Menu</span>
        <span class="text-[11px] font-medium opacity-80">INR &#8377;</span>
    </div>

    <div class="space-y-4 p-4">
        <div class="relative">
            <i data-lucide="search" class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 opacity-50"></i>
            <input type="search" x-model="menuQuery" placeholder="Search dishes, coffees..." class="w-full rounded-[12px] border px-10 py-2.5 text-[13.5px] outline-none" style="border-color: var(--dp-border); background-color: var(--dp-surface-alt);">
        </div>

        <div class="flex gap-2 overflow-x-auto pb-1 text-[12px] font-semibold">
            <button type="button" @click="activeCat = 'all'" :style="activeCat === 'all' ? { backgroundColor: 'var(--dp-hero-bg)', color: 'var(--dp-hero-fg)', borderColor: 'transparent' } : { borderColor: 'var(--dp-border)', color: 'var(--dp-muted)' }" class="shrink-0 rounded-full border px-4 py-1.5 transition">All</button>
            @foreach ($categories as $cat)
                <button type="button" @click="activeCat = '{{ $cat->id }}'" :style="activeCat === '{{ $cat->id }}' ? { backgroundColor: 'var(--dp-hero-bg)', color: 'var(--dp-hero-fg)', borderColor: 'transparent' } : { borderColor: 'var(--dp-border)', color: 'var(--dp-muted)' }" class="shrink-0 rounded-full border px-4 py-1.5 transition">{{ $cat->name }}</button>
            @endforeach
        </div>

        @forelse ($categories as $cat)
            <div x-show="activeCat === 'all' || activeCat === '{{ $cat->id }}'" class="space-y-1.5">
                <h3 class="{{ $fontClass }} border-b pb-1.5 text-[20px] font-semibold" style="border-color: var(--dp-border);">{{ $cat->name }}</h3>
                <div class="divide-y" style="border-color: var(--dp-border);">
                    @foreach ($cat->items as $item)
                        <div x-show="!menuQuery.trim() || @js(strtolower($item->name . ' ' . ($item->description ?? ''))).includes(menuQuery.trim().toLowerCase())" class="flex items-center gap-3.5 py-3">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-3 w-3 shrink-0 items-center justify-center rounded-[3px] border {{ $item->diet_type === 'non_veg' ? 'border-rose-700' : 'border-[#2E6B47]' }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $item->diet_type === 'non_veg' ? 'bg-rose-700' : 'bg-[#2E6B47]' }}"></span>
                                    </span>
                                    <p class="truncate text-[14.5px] font-semibold">{{ $item->name }}</p>
                                </div>
                                @if ($item->description)
                                    <p class="mt-0.5 line-clamp-2 text-[12px] leading-snug" style="color: var(--dp-muted);">{{ $item->description }}</p>
                                @endif
                                <p class="mt-1 font-mono text-[13px] font-bold">&#8377;{{ number_format((float) $item->price_inr, 0) }}</p>
                            </div>
                            @if ($item->image_url)
                                <img src="{{ $item->image_url }}" alt="{{ $item->name }}" class="h-16 w-16 shrink-0 rounded-[12px] border object-cover" style="border-color: var(--dp-border); background-color: var(--dp-surface-alt);">
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <p class="py-6 text-center text-[13px]" style="color: var(--dp-muted);">No menu items published yet.</p>
        @endforelse
    </div>
</div>

{{-- 2. EARN REWARDS (COLLECTIBLE DIGITAL MEMBERSHIP CARD + GUEST OTP SWITCHER) --}}
<div x-show="screen === 'rewards'" x-cloak class="tl-screen-enter min-h-screen pb-8" style="background-color: var(--dp-surface);">
    <div class="sticky top-0 z-20 flex h-14 items-center justify-between px-4 shadow-xs" style="background-color: var(--dp-hero-bg); color: var(--dp-hero-fg);">
        <button type="button" @click="back()" class="flex items-center gap-1.5 text-[13px] font-semibold opacity-90 transition hover:opacity-100 active:scale-95">
            <i data-lucide="arrow-left" class="h-[18px] w-[18px]"></i>
            <span>Back</span>
        </button>
        <span class="{{ $fontClass }} text-[20px] font-semibold">Earn Rewards</span>
        <span class="w-12"></span>
    </div>

    <div
        class="space-y-4 p-4"
        x-data="{
            rewardsTab: @js($initialRewardsTab ?? ($previewCard ? 'card' : 'otp')),
            simStamps: @js($previewCard->current_stamps ?? 0),
            simRequired: @js($previewCard->stamps_required ?? 8),
            simUnlocked: @js($previewCard->unlocked_count ?? 0),
            stampPop: false,
            addDemoStamp() {
                const next = this.simStamps + 1;
                if (next >= this.simRequired) {
                    this.simStamps = this.simRequired;
                    this.simUnlocked += 1;
                } else {
                    this.simStamps = next;
                }
                this.stampPop = true;
                setTimeout(() => { this.stampPop = false; }, 900);
            },
            resetDemo() {
                this.simStamps = @js($previewCard->current_stamps ?? 0);
                this.simUnlocked = @js($previewCard->unlocked_count ?? 0);
            }
        }"
    >
        @if ($program)
            @if ($previewCard)
                <div class="grid grid-cols-2 rounded-[12px] border p-1 text-[12px] font-semibold" style="border-color: var(--dp-border); background-color: var(--dp-surface-alt);">
                    <button type="button" @click="rewardsTab = 'card'" :style="rewardsTab === 'card' ? { backgroundColor: 'var(--dp-ink)', color: 'var(--dp-surface)' } : { color: 'var(--dp-muted)' }" class="rounded-[9px] py-1.5 transition">
                        Loyalty Card
                    </button>
                    <button type="button" @click="rewardsTab = 'otp'" :style="rewardsTab === 'otp' ? { backgroundColor: 'var(--dp-ink)', color: 'var(--dp-surface)' } : { color: 'var(--dp-muted)' }" class="rounded-[9px] py-1.5 transition">
                        OTP Registration
                    </button>
                </div>

                {{-- COLLECTIBLE MEMBERSHIP CARD --}}
                <div x-show="rewardsTab === 'card'" class="space-y-3.5">
                    @if ($previewCard->is_synthetic)
                        <div class="rounded-[10px] border px-3 py-1.5 text-center text-[11px] font-medium" style="border-color: var(--dp-border); background-color: var(--dp-surface-alt); color: var(--dp-muted);">
                            Sample preview using synthetic member data — sign in to access your real card &amp; QR.
                        </div>
                    @endif

                    <div
                        class="relative overflow-hidden rounded-[20px] p-5 shadow-lg transition"
                        :class="{ 'tl-reward-glow': simUnlocked > 0 }"
                        style="background-color: var(--dp-hero-bg); color: var(--dp-hero-fg);"
                    >
                        {{-- Foil-style hairline inner border & subtle emblem watermark --}}
                        <div class="pointer-events-none absolute inset-2.5 rounded-[14px] border border-current/20"></div>
                        <span class="{{ $fontClass }} pointer-events-none absolute -right-4 -bottom-6 select-none text-[130px] font-bold leading-none opacity-[0.07]">
                            {{ strtoupper(substr($tenant->name, 0, 1)) }}
                        </span>

                        <div class="relative flex items-start justify-between gap-2">
                            <div class="flex items-center gap-3">
                                @if ($tenant->logo_url)
                                    <img src="{{ $tenant->logo_url }}" alt="{{ $tenant->name }}" class="h-10 w-10 rounded-[11px] border border-white/30 bg-white object-cover">
                                @else
                                    <div class="{{ $fontClass }} flex h-10 w-10 items-center justify-center rounded-[11px] border border-current/25 bg-black/15 text-[18px] font-bold">
                                        {{ strtoupper(substr($tenant->name, 0, 1)) }}
                                    </div>
                                @endif
                                <div>
                                    <p class="text-[9.5px] font-bold uppercase tracking-[0.18em] opacity-80">{{ $tenant->name }}</p>
                                    <h2 class="{{ $fontClass }} text-[21px] font-semibold leading-tight">{{ $previewCard->program_name }}</h2>
                                </div>
                            </div>

                            <div class="rounded-[10px] border border-current/25 bg-black/15 px-2.5 py-1 text-right">
                                <span class="block font-mono text-[13.5px] font-bold" x-text="simStamps + '/' + simRequired"></span>
                                <span class="block text-[8.5px] uppercase tracking-[0.14em] opacity-80">Stamps</span>
                            </div>
                        </div>

                        <p class="relative mt-3 text-[12px] opacity-90">
                            Member: <strong class="font-semibold">{{ $previewCard->customer_name }}</strong>
                        </p>

                        {{-- Visual Progress Bar --}}
                        <div class="relative mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-black/20">
                            <div class="h-full rounded-full bg-current transition-all duration-300" :style="{ width: Math.min(100, Math.round((simStamps / simRequired) * 100)) + '%' }"></div>
                        </div>

                        {{-- Tactile Stamp Medallions --}}
                        <div class="relative mt-3.5 grid grid-cols-4 gap-2">
                            <template x-for="slot in Array.from({ length: simRequired }, (_, k) => k + 1)" :key="slot">
                                <div
                                    :class="[
                                        slot <= simStamps ? 'border-current/70 bg-white/20 shadow-xs' : 'border-dashed border-current/30 bg-black/10 opacity-50',
                                        (stampPop && slot === simStamps) ? 'tl-stamp-pop' : ''
                                    ]"
                                    class="flex h-11 items-center justify-center rounded-[11px] border transition"
                                >
                                    <span x-show="slot <= simStamps" class="text-[15px] font-bold">&#10003;</span>
                                    <span x-show="slot > simStamps" class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                </div>
                            </template>
                        </div>

                        <div class="relative mt-4 flex items-center justify-between border-t border-current/20 pt-3 text-[12px]">
                            <div>
                                <p class="font-semibold">{{ $previewCard->reward_title }}</p>
                                <p class="text-[11px] opacity-85" x-text="simStamps >= simRequired ? 'Reward unlocked & ready!' : (simRequired - simStamps) + ' more visit(s) to unlock'"></p>
                            </div>
                            <span class="shrink-0 whitespace-nowrap font-mono text-[11px] opacity-90">{{ $previewCard->card_code }}</span>
                        </div>
                    </div>

                    {{-- Reward Unlocked Celebration Banner --}}
                    <div x-show="simUnlocked > 0" x-cloak class="tl-stamp-pop rounded-[14px] border-2 p-3.5 text-center" style="border-color: var(--dp-accent); background-color: var(--dp-surface-alt);">
                        <p class="text-[11px] font-bold uppercase tracking-[0.14em]" style="color: var(--dp-hero-bg);">Reward Unlocked</p>
                        <p class="mt-0.5 text-[14px] font-semibold">{{ $previewCard->reward_title }}</p>
                        <p class="text-[11.5px]" style="color: var(--dp-muted);">Present your pass below to redeem at the counter.</p>
                    </div>

                    {{-- Interactive Preview Controls (strictly dev preview) --}}
                    @if ($previewCard->is_synthetic)
                        <div class="flex items-center justify-center gap-2 text-[11.5px] font-semibold">
                            <button type="button" @click="addDemoStamp()" class="rounded-full px-3.5 py-1.5 transition active:scale-95" style="background-color: var(--dp-ink); color: var(--dp-surface);">
                                + Preview Stamp Animation
                            </button>
                            <button type="button" @click="resetDemo()" class="rounded-full border px-3 py-1.5 transition hover:opacity-80" style="border-color: var(--dp-border); color: var(--dp-muted);">
                                Reset
                            </button>
                        </div>
                    @endif

                    {{-- High-Contrast Scannable QR Pass --}}
                    @if ($cardQrUri)
                        <div class="rounded-[18px] border p-4 text-center" style="border-color: var(--dp-border); background-color: var(--dp-surface-alt);">
                            <p class="text-[11.5px] font-semibold uppercase tracking-[0.08em]" style="color: var(--dp-muted);">
                                {{ $previewCard->is_synthetic ? 'Sample QR (Non-Redeemable)' : 'Show Counter Staff' }}
                            </p>
                            <div class="mx-auto mt-2.5 inline-block rounded-[14px] border-2 bg-white p-3 shadow-xs" style="border-color: var(--dp-border);">
                                <img src="{{ $cardQrUri }}" alt="Member QR {{ $previewCard->card_code }}" class="h-36 w-36">
                            </div>
                            <p class="mt-2 font-mono text-[13px] font-bold tracking-wider">{{ $previewCard->card_code }}</p>
                        </div>
                    @endif
                </div>

                {{-- OTP REGISTRATION TAB --}}
                <div x-show="rewardsTab === 'otp'" class="space-y-3.5">
                    <div class="rounded-[18px] p-4 shadow-sm" style="background-color: var(--dp-hero-bg); color: var(--dp-hero-fg);">
                        <p class="text-[10px] font-bold uppercase tracking-[0.16em] opacity-80">{{ $tenant->name }}</p>
                        <h2 class="{{ $fontClass }} mt-0.5 text-[22px] font-semibold">{{ $program->name }}</h2>
                        <p class="mt-1 text-[13px] opacity-90">Collect <strong>{{ $program->stamps_required }}</strong> stamps &rarr; <strong>{{ $program->reward_title }}</strong></p>
                    </div>

                    <x-customer.otp-flow
                        :join-token="$program->enrollment_qr_token"
                        :tenant-slug="$tenant->slug"
                        :tenant-name="$tenant->name"
                        :show-recovery="false"
                    />
                </div>
            @endif
        @else
            <p class="py-8 text-center text-[13px]" style="color: var(--dp-muted);">Loyalty club is not enabled on this workspace.</p>
        @endif
    </div>
</div>

{{-- 3. CONNECT TO WI-FI --}}
<div x-show="screen === 'wifi'" x-cloak class="tl-screen-enter min-h-screen pb-8" style="background-color: var(--dp-surface);">
    <div class="sticky top-0 z-20 flex h-14 items-center justify-between px-4 shadow-xs" style="background-color: var(--dp-hero-bg); color: var(--dp-hero-fg);">
        <button type="button" @click="back()" class="flex items-center gap-1.5 text-[13px] font-semibold opacity-90 transition hover:opacity-100 active:scale-95">
            <i data-lucide="arrow-left" class="h-[18px] w-[18px]"></i>
            <span>Back</span>
        </button>
        <span class="{{ $fontClass }} text-[20px] font-semibold">Guest Wi-Fi</span>
        <span class="w-12"></span>
    </div>

    <div class="p-4">
        <div class="rounded-[18px] border p-5" style="border-color: var(--dp-border); background-color: var(--dp-surface-alt);">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-full" style="background-color: var(--dp-ink); color: var(--dp-surface);">
                    <i data-lucide="wifi" class="h-[18px] w-[18px]"></i>
                </span>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider" style="color: var(--dp-muted);">Complimentary Guest Access</p>
                    <p class="text-[13px] font-semibold">Security: {{ $tenant->wifi_security ?: 'WPA2' }}</p>
                </div>
            </div>

            <div class="mt-4 rounded-[12px] border bg-white/80 p-3.5" style="border-color: var(--dp-border);">
                <p class="text-[10.5px] font-bold uppercase tracking-wider" style="color: var(--dp-muted);">Network Name (SSID)</p>
                <p class="mt-0.5 font-mono text-[16px] font-bold">{{ $tenant->wifi_ssid ?: 'Guest_Network' }}</p>
            </div>

            @if ($tenant->wifi_password)
                <div class="mt-3 flex items-center justify-between gap-3 rounded-[12px] border bg-white/80 p-3.5" style="border-color: var(--dp-border);">
                    <div class="min-w-0">
                        <p class="text-[10.5px] font-bold uppercase tracking-wider" style="color: var(--dp-muted);">Password</p>
                        <p class="mt-0.5 truncate font-mono text-[16px] font-bold">{{ $tenant->wifi_password }}</p>
                    </div>
                    <button type="button" onclick="window.copyTextToClipboard && window.copyTextToClipboard('{{ $tenant->wifi_password }}', 'Wi-Fi password copied!')" class="shrink-0 rounded-[10px] px-4 py-2 text-[12.5px] font-semibold transition active:scale-95" style="background-color: var(--dp-ink); color: var(--dp-surface);">
                        Copy
                    </button>
                </div>
            @endif
            <p class="mt-4 text-[12px] leading-relaxed" style="color: var(--dp-muted);">
                Copy the password and join manually from your phone’s Wi-Fi settings.
            </p>
        </div>
    </div>
</div>

{{-- 4. SHARE FEEDBACK --}}
<div x-show="screen === 'feedback'" x-cloak class="tl-screen-enter min-h-screen pb-8" style="background-color: var(--dp-surface);">
    <div class="sticky top-0 z-20 flex h-14 items-center justify-between px-4 shadow-xs" style="background-color: var(--dp-hero-bg); color: var(--dp-hero-fg);">
        <button type="button" @click="back()" class="flex items-center gap-1.5 text-[13px] font-semibold opacity-90 transition hover:opacity-100 active:scale-95">
            <i data-lucide="arrow-left" class="h-[18px] w-[18px]"></i>
            <span>Back</span>
        </button>
        <span class="{{ $fontClass }} text-[20px] font-semibold">Share Feedback</span>
        <span class="w-12"></span>
    </div>

    <div class="p-4">
        <form method="POST" action="{{ route('public.feedback', $tenant->slug) }}" x-data="{ rating: 5, anon: false }" class="space-y-4 rounded-[18px] border p-5" style="border-color: var(--dp-border); background-color: var(--dp-surface-alt);">
            @csrf
            <input type="hidden" name="rating" :value="rating">
            <div>
                <h2 class="{{ $fontClass }} text-[21px] font-semibold">How was your visit?</h2>
                <p class="mt-0.5 text-[12px]" style="color: var(--dp-muted);">Sent privately to {{ $tenant->name }} management — never gated or rewarded.</p>
            </div>
            <div class="flex gap-2">
                <template x-for="s in 5" :key="s">
                    <button type="button" @click="rating = s" :style="s <= rating ? { backgroundColor: 'var(--dp-hero-bg)', color: 'var(--dp-hero-fg)', borderColor: 'transparent' } : { borderColor: 'var(--dp-border)', backgroundColor: 'rgba(255,255,255,0.65)' }" class="h-11 w-11 rounded-[11px] border text-[18px] font-bold transition active:scale-95">&#9733;</button>
                </template>
            </div>
            <textarea name="comment" rows="3" placeholder="Tell us what stood out or how we can improve..." class="w-full rounded-[12px] border bg-white/85 p-3 text-[13px] outline-none" style="border-color: var(--dp-border);"></textarea>
            <label class="flex items-center gap-2 text-[12px]" style="color: var(--dp-muted);">
                <input type="checkbox" name="is_anonymous" value="1" x-model="anon" class="rounded">
                <span>Submit anonymously</span>
            </label>
            <button type="submit" class="w-full rounded-[12px] py-3 text-[13.5px] font-semibold transition active:scale-[0.985]" style="background-color: var(--dp-ink); color: var(--dp-surface);">Send Private Feedback</button>
        </form>
    </div>
</div>
