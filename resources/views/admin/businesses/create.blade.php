@extends('layouts.dashboard')

@section('title', 'Add Business — Super Admin')
@section('page_title', 'Onboard New Business')
@section('page_subtitle', 'Launch a verified workspace, owner invitation, branded mobile storefront, and QR/NFC hub in four clear steps.')

@section('header_actions')
    <a href="{{ route('admin.businesses.index') }}" class="tl-btn-secondary text-xs">
        <i data-lucide="arrow-left" class="h-4 w-4"></i> Back to Businesses
    </a>
@endsection

@section('content')
@php
    $initialBranches = old('branches', [[
        'name' => 'Main Branch',
        'code' => '',
        'opening_hours' => '08:00 AM',
        'closing_hours' => '10:00 PM',
        'phone' => '',
        'address' => '',
        'city' => '',
        'state' => 'Maharashtra',
        'pin_code' => '',
    ]]);

    $plansJson = $plans->map(fn ($p) => [
        'id' => $p->id,
        'slug' => $p->slug,
        'name' => $p->name,
        'tagline' => $p->tagline,
        'monthly_price_inr' => $p->monthly_price_inr,
        'yearly_price_inr' => $p->yearly_price_inr,
        'trial_days' => $p->trial_days,
        'max_branches' => $p->max_branches,
        'max_staff' => $p->max_staff,
    ])->values();

    $defaultPlanId = old('subscription_plan_id', $plans->firstWhere('slug', 'growth')?->id ?? $plans->first()?->id);

    $errorStep = 1;
    if ($errors->any()) {
        $keys = $errors->keys();
        $hasPrefix = fn (array $prefixes) => collect($keys)->contains(fn ($k) => collect($prefixes)->contains(fn ($p) => str_starts_with($k, $p)));
        if ($hasPrefix(['name', 'category', 'slug', 'tagline', 'description', 'support_', 'address', 'city', 'state', 'pin_code'])) {
            $errorStep = 1;
        } elseif ($hasPrefix(['owner_', 'branches'])) {
            $errorStep = 2;
        } elseif ($hasPrefix(['theme_', 'typography', 'primary_color', 'accent_color', 'logo_file', 'cover_', 'hotel_gallery', 'google_review', 'instagram', 'facebook', 'youtube', 'whatsapp', 'website', 'welcome_message', 'loyalty_', 'wifi_', 'hotel_', 'show_'])) {
            $errorStep = 3;
        } else {
            $errorStep = 4;
        }
    }

    $idempotencyKey = old('idempotency_key', (string) \Illuminate\Support\Str::uuid());
@endphp

<div
    x-data="businessOnboardingWizard({
        initialStep: {{ $errorStep }},
        hasServerErrors: @js($errors->any()),
        plans: @js($plansJson),
        presets: @js($themePresets),
        categories: @js($categories),
        appBaseUrl: @js($appBaseUrl),
        checkEmailUrl: @js(route('admin.businesses.check_owner_email')),
        initialBranches: @js(array_values($initialBranches)),
        initialPlanId: {{ (int) $defaultPlanId }},
        initialName: @js(old('name', '')),
        initialSlug: @js(old('slug', '')),
        initialCategory: @js(old('category', 'cafe')),
        initialPhone: @js(old('support_phone', '')),
        initialEmail: @js(old('support_email', '')),
        initialAddress: @js(old('address', '')),
        initialCity: @js(old('city', '')),
        initialState: @js(old('state', 'Maharashtra')),
        initialTagline: @js(old('tagline', '')),
        initialOwnerName: @js(old('owner_name', '')),
        initialOwnerEmail: @js(old('owner_email', '')),
        initialOwnerPhone: @js(old('owner_phone', '')),
        initialPreset: @js(old('theme_preset', 'boutique_luxury')),
        initialPrimary: @js(old('primary_color', '#123C32')),
        initialAccent: @js(old('accent_color', '#C58A43')),
        initialTypography: @js(old('typography', 'cormorant')),
        initialMode: @js(old('subscription_mode', 'trial')),
        initialCycle: @js(old('billing_cycle', 'monthly')),
        initialTrialDays: @js(old('trial_days', 14)),
        initialShowLoyalty: @js((bool) old('show_loyalty', true)),
        initialShowMenu: @js((bool) old('show_menu', true)),
        initialShowWifi: @js((bool) old('show_wifi', true)),
        initialShowFeedback: @js((bool) old('show_feedback', true)),
        initialShowGoogleReview: @js((bool) old('show_google_review', true)),
        initialShowHotelServices: @js((bool) old('show_hotel_services', false)),
        initialShowOffers: @js((bool) old('show_offers', true)),
        initialShowSocials: @js((bool) old('show_socials', true))
    })"
    @taploop-media-changed.window="onMediaChanged($event.detail)"
>
    {{-- Clean 4-Step Progress Rail --}}
    <div class="tl-card mb-6 p-3 sm:p-4">
        <div class="grid grid-cols-2 gap-2.5 lg:grid-cols-4">
            @foreach ([
                1 => ['title' => 'Business Details', 'sub' => 'Name, category & address'],
                2 => ['title' => 'Owner & Branch', 'sub' => 'Admin invite & hours'],
                3 => ['title' => 'Branding & Services', 'sub' => 'Media, colors & modules'],
                4 => ['title' => 'Review & Activate', 'sub' => 'Plan, QR tags & launch'],
            ] as $stepNum => $meta)
                <button type="button"
                        @click="goTo({{ $stepNum }})"
                        :class="step === {{ $stepNum }} ? 'border-[#123C32] bg-[#123C32]/5 text-[#17221D]' : (step > {{ $stepNum }} ? 'border-[#E4E9E5] bg-[#F7F8F6] text-[#17221D]' : 'border-[#E4E9E5] bg-white text-[#66736D] hover:bg-[#F7F8F6]/60')"
                        class="flex items-center gap-3 rounded-lg border px-3.5 py-2.5 text-left transition">
                    <span :class="step === {{ $stepNum }} ? 'bg-[#123C32] text-white' : (step > {{ $stepNum }} ? 'bg-[#176B54] text-white' : 'bg-[#F7F8F6] text-[#66736D]')"
                          class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold">
                        {{ $stepNum }}
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-xs font-bold">{{ $meta['title'] }}</p>
                        <p class="hidden truncate text-[11px] text-[#66736D] sm:block">{{ $meta['sub'] }}</p>
                    </div>
                </button>
            @endforeach
        </div>
    </div>

    <div x-show="draftRestoredNotice" x-cloak class="mb-5 flex items-center justify-between gap-3 rounded-xl border border-[#C58A43]/40 bg-[#C58A43]/10 px-4 py-2.5 text-xs text-[#17221D]">
        <span>Unsaved onboarding progress restored locally.</span>
        <button type="button" @click="clearDraft(true)" class="font-semibold text-[#123C32] underline">Clear Draft</button>
    </div>

    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800">
            <p class="font-bold">Could not create business yet. Please review:</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div x-show="stepError" x-cloak class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800" x-text="stepError"></div>

    <form method="POST" action="{{ route('admin.businesses.store') }}" enctype="multipart/form-data" novalidate @submit.prevent="submitForm($event)">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

        {{-- STEP 1: BUSINESS DETAILS --}}
        <div x-show="step === 1" class="tl-card p-6">
            <div class="border-b border-[#E4E9E5] pb-4">
                <h2 class="text-base font-bold text-[#17221D]">Step 1 · Business Details</h2>
                <p class="mt-0.5 text-xs text-[#66736D]">Essential business details. Advanced settings can also be updated anytime later.</p>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label for="biz_name" class="tl-label">Business Name <span class="text-rose-600">*</span></label>
                    <input id="biz_name" name="name" type="text" x-model="bizName" @input="syncSlugFromName(); saveDraft()"
                           placeholder="e.g. Verve Espresso House" class="tl-input mt-1.5">
                </div>

                <div>
                    <label for="biz_category" class="tl-label">Business Category <span class="text-rose-600">*</span></label>
                    <select id="biz_category" name="category" x-model="category" @change="onCategoryChange(); saveDraft()" class="tl-input mt-1.5">
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="biz_slug" class="tl-label">Public URL Slug</label>
                    <div class="mt-1.5 flex rounded-lg border border-[#E4E9E5] bg-white focus-within:border-[#176B54] focus-within:ring-2 focus-within:ring-[#176B54]/15">
                        <span class="inline-flex items-center border-r border-[#E4E9E5] bg-[#F7F8F6] px-2.5 font-mono text-[11px] text-[#66736D]">/b/</span>
                        <input id="biz_slug" name="slug" type="text" x-model="slug" @input="slugTouched = true; saveDraft()"
                               placeholder="auto-generated" class="w-full rounded-r-lg px-3 py-2 font-mono text-xs text-[#17221D] focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="support_phone" class="tl-label">Business Mobile / Contact</label>
                    <input id="support_phone" name="support_phone" type="text" x-model="supportPhone" @input="saveDraft()"
                           placeholder="+91 98200 11223" class="tl-input mt-1.5">
                </div>

                <div>
                    <label for="support_email" class="tl-label">Business Contact Email</label>
                    <input id="support_email" name="support_email" type="email" x-model="supportEmail" @input="saveDraft()"
                           placeholder="hello@business.in" class="tl-input mt-1.5">
                </div>

                <div>
                    <label for="biz_tagline" class="tl-label">Short Tagline (Optional)</label>
                    <input id="biz_tagline" name="tagline" type="text" x-model="tagline" @input="saveDraft()"
                           placeholder="Specialty coffee & artisan bakes" class="tl-input mt-1.5">
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="biz_address" class="tl-label">Street Address</label>
                    <input id="biz_address" name="address" type="text" x-model="address" @input="saveDraft()"
                           placeholder="Plot 14, Lane 7, Koregaon Park" class="tl-input mt-1.5">
                </div>

                <div>
                    <label for="biz_city" class="tl-label">City</label>
                    <input id="biz_city" name="city" type="text" x-model="city" @input="saveDraft()" placeholder="Pune" class="tl-input mt-1.5">
                </div>

                <div>
                    <label for="biz_state" class="tl-label">State</label>
                    <input id="biz_state" name="state" type="text" x-model="stateName" @input="saveDraft()" placeholder="Maharashtra" class="tl-input mt-1.5">
                </div>

                <div>
                    <label for="biz_pin" class="tl-label">PIN Code (Optional)</label>
                    <input id="biz_pin" name="pin_code" type="text" value="{{ old('pin_code') }}" placeholder="411001" class="tl-input mt-1.5 font-mono text-xs">
                </div>
            </div>
        </div>

        {{-- STEP 2: OWNER & BRANCH --}}
        <div x-show="step === 2" class="tl-card p-6">
            <div class="border-b border-[#E4E9E5] pb-4">
                <h2 class="text-base font-bold text-[#17221D]">Step 2 · Owner Access &amp; Default Branch</h2>
                <p class="mt-0.5 text-xs text-[#66736D]">The owner sets their own password via a 72-hour single-use link—no default passwords are ever created.</p>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="owner_name" class="tl-label">Owner Full Name <span class="text-rose-600">*</span></label>
                    <input id="owner_name" name="owner_name" type="text" x-model="ownerName" @input="saveDraft()" placeholder="Aarav Mehta" class="tl-input mt-1.5">
                </div>

                <div>
                    <label for="owner_mobile" class="tl-label">Owner Mobile Number</label>
                    <input id="owner_mobile" name="owner_phone" type="text" x-model="ownerPhone" @input="saveDraft()" placeholder="+91 98200 12345" class="tl-input mt-1.5">
                </div>

                <div>
                    <label for="owner_email" class="tl-label">Owner Email Address <span class="text-rose-600">*</span></label>
                    <div class="mt-1.5 flex gap-1.5">
                        <input id="owner_email" name="owner_email" type="email" x-model="ownerEmail" @blur="checkOwnerEmail()" @input="saveDraft()"
                               placeholder="owner@business.in" class="tl-input">
                        <button type="button" @click="checkOwnerEmail()" class="tl-btn-secondary shrink-0 px-3 text-xs">Check</button>
                    </div>
                </div>
            </div>

            <template x-if="emailStatusMsg">
                <div :class="emailAvailable ? 'border-emerald-200 bg-emerald-50 text-[#123C32]' : 'border-rose-200 bg-rose-50 text-rose-800'"
                     class="mt-3 rounded-lg border px-3.5 py-2.5 text-xs font-medium" x-text="emailStatusMsg"></div>
            </template>

            <div class="mt-6 border-t border-[#E4E9E5] pt-5">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-[#17221D]">Branches &amp; Operating Hours</h3>
                        <p class="text-[11px] text-[#66736D]">Selected plan supports up to <strong x-text="selectedPlan()?.max_branches ?? 1"></strong> branch(es).</p>
                    </div>
                    <button type="button" @click="addBranch()"
                            :disabled="branches.length >= (selectedPlan()?.max_branches ?? 1)"
                            class="tl-btn-secondary px-3 py-1.5 text-xs disabled:opacity-40">
                        <i data-lucide="plus" class="h-3.5 w-3.5"></i> Add Extra Branch
                    </button>
                </div>

                <div class="space-y-3">
                    <template x-for="(branch, idx) in branches" :key="idx">
                        <div class="rounded-lg border border-[#E4E9E5] bg-[#F7F8F6]/70 p-4">
                            <div class="mb-2.5 flex items-center justify-between">
                                <span class="text-xs font-bold text-[#17221D]" x-text="idx === 0 ? 'Default Branch' : 'Branch #' + (idx + 1)"></span>
                                <button type="button" x-show="branches.length > 1" @click="removeBranch(idx)" class="text-xs font-semibold text-rose-600 hover:underline">Remove</button>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                <div class="lg:col-span-2">
                                    <label class="tl-label">Branch Name <span class="text-rose-600">*</span></label>
                                    <input :name="'branches[' + idx + '][name]'" type="text" x-model="branch.name" class="tl-input mt-1 text-xs">
                                </div>
                                <div>
                                    <label class="tl-label">Opening Time</label>
                                    <input :name="'branches[' + idx + '][opening_hours]'" type="text" x-model="branch.opening_hours" placeholder="08:00 AM" class="tl-input mt-1 text-xs">
                                </div>
                                <div>
                                    <label class="tl-label">Closing Time</label>
                                    <input :name="'branches[' + idx + '][closing_hours]'" type="text" x-model="branch.closing_hours" placeholder="10:30 PM" class="tl-input mt-1 text-xs">
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- STEP 3: BRANDING & SERVICES --}}
        <div x-show="step === 3" class="tl-card p-6">
            <div class="border-b border-[#E4E9E5] pb-4">
                <h2 class="text-base font-bold text-[#17221D]">Step 3 · Branding, Media &amp; Customer Services</h2>
                <p class="mt-0.5 text-xs text-[#66736D]">Upload compressed photos straight from your computer or phone gallery and preview the mobile experience live.</p>
            </div>

            <div class="mt-5 grid gap-6 lg:grid-cols-12">
                <div class="space-y-5 lg:col-span-7">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.media-uploader name="logo_file" label="Business Logo" profile="logo" hint="Square or transparent PNG/WebP (auto-sized 512×512)" />
                        <x-ui.media-uploader name="cover_file" label="Cover Photo" profile="cover" hint="Banner photo auto-compressed under 400 KB" />
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($themePresets as $key => $preset)
                            <button type="button" @click="applyPreset('{{ $key }}')"
                                    :class="themePreset === '{{ $key }}' ? 'border-[#123C32] bg-[#123C32]/5 ring-1 ring-[#123C32]' : 'border-[#E4E9E5] bg-white hover:bg-[#F7F8F6]'"
                                    class="flex items-center justify-between rounded-lg border p-3 text-left transition">
                                <div class="min-w-0 pr-2">
                                    <p class="text-xs font-bold text-[#17221D]">{{ $preset['label'] }}</p>
                                    <p class="truncate text-[11px] text-[#66736D]">{{ $preset['subtitle'] }}</p>
                                </div>
                                <div class="flex shrink-0 -space-x-1">
                                    <span class="h-4 w-4 rounded-full border border-white" style="background-color: {{ $preset['primary_color'] }}"></span>
                                    <span class="h-4 w-4 rounded-full border border-white" style="background-color: {{ $preset['accent_color'] }}"></span>
                                </div>
                            </button>
                        @endforeach
                    </div>
                    <input type="hidden" name="theme_preset" :value="themePreset">
                    <input type="hidden" name="typography" :value="typography">

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="primary_color" class="tl-label">Primary Brand Color</label>
                            <div class="mt-1.5 flex items-center gap-2">
                                <input type="color" x-model="primaryColor" class="h-9 w-10 cursor-pointer rounded border border-[#E4E9E5] bg-white p-0.5">
                                <input id="primary_color" name="primary_color" type="text" x-model="primaryColor" class="tl-input font-mono text-xs">
                            </div>
                        </div>
                        <div>
                            <label for="accent_color" class="tl-label">Accent Color</label>
                            <div class="mt-1.5 flex items-center gap-2">
                                <input type="color" x-model="accentColor" class="h-9 w-10 cursor-pointer rounded border border-[#E4E9E5] bg-white p-0.5">
                                <input id="accent_color" name="accent_color" type="text" x-model="accentColor" class="tl-input font-mono text-xs">
                            </div>
                        </div>
                    </div>

                    <div>
                        <p class="tl-label mb-2.5">Enabled Customer Services</p>
                        <div class="grid gap-2.5 sm:grid-cols-2">
                            <label class="flex items-center gap-2.5 rounded-lg border border-[#E4E9E5] bg-[#F7F8F6]/60 px-3 py-2 text-xs font-medium text-[#17221D]">
                                <input type="checkbox" name="show_loyalty" value="1" x-model="showLoyalty" class="h-4 w-4 rounded border-[#E4E9E5] text-[#123C32]">
                                <span>Loyalty Rewards</span>
                            </label>
                            <label class="flex items-center gap-2.5 rounded-lg border border-[#E4E9E5] bg-[#F7F8F6]/60 px-3 py-2 text-xs font-medium text-[#17221D]">
                                <input type="checkbox" name="show_menu" value="1" x-model="showMenu" class="h-4 w-4 rounded border-[#E4E9E5] text-[#123C32]">
                                <span>Digital Menu</span>
                            </label>
                            <label class="flex items-center gap-2.5 rounded-lg border border-[#E4E9E5] bg-[#F7F8F6]/60 px-3 py-2 text-xs font-medium text-[#17221D]">
                                <input type="checkbox" name="show_wifi" value="1" x-model="showWifi" class="h-4 w-4 rounded border-[#E4E9E5] text-[#123C32]">
                                <span>Guest Wi-Fi</span>
                            </label>
                            <label class="flex items-center gap-2.5 rounded-lg border border-[#E4E9E5] bg-[#F7F8F6]/60 px-3 py-2 text-xs font-medium text-[#17221D]">
                                <input type="checkbox" name="show_feedback" value="1" x-model="showFeedback" class="h-4 w-4 rounded border-[#E4E9E5] text-[#123C32]">
                                <span>Share Feedback</span>
                            </label>
                            <label class="flex items-center gap-2.5 rounded-lg border border-[#E4E9E5] bg-[#F7F8F6]/60 px-3 py-2 text-xs font-medium text-[#17221D]">
                                <input type="checkbox" name="show_google_review" value="1" x-model="showGoogleReview" class="h-4 w-4 rounded border-[#E4E9E5] text-[#123C32]">
                                <span>Google Review Link</span>
                            </label>
                            <label class="flex items-center gap-2.5 rounded-lg border border-[#E4E9E5] bg-[#F7F8F6]/60 px-3 py-2 text-xs font-medium text-[#17221D]">
                                <input type="checkbox" name="show_hotel_services" value="1" x-model="showHotelServices" class="h-4 w-4 rounded border-[#E4E9E5] text-[#123C32]">
                                <span>Hotel &amp; Resort Services</span>
                            </label>
                            <input type="hidden" name="show_offers" value="1">
                            <input type="hidden" name="show_socials" value="1">
                            <input type="hidden" name="generate_branch_qrs" value="1">
                        </div>
                    </div>

                    <div x-show="showWifi" class="grid gap-3 rounded-lg border border-[#E4E9E5] bg-[#F7F8F6]/60 p-3.5 sm:grid-cols-2">
                        <div>
                            <label class="tl-label">Guest Wi-Fi SSID (Optional)</label>
                            <input name="wifi_ssid" type="text" value="{{ old('wifi_ssid') }}" placeholder="Guest_5G" class="tl-input mt-1 text-xs">
                        </div>
                        <div>
                            <label class="tl-label">Wi-Fi Password (Optional)</label>
                            <input name="wifi_password" type="text" value="{{ old('wifi_password') }}" class="tl-input mt-1 text-xs">
                        </div>
                    </div>

                    <div x-show="category === 'hotel' || category === 'resort' || showHotelServices" class="grid gap-3 rounded-lg border border-[#E4E9E5] bg-[#F7F8F6]/60 p-3.5 sm:grid-cols-2">
                        <div>
                            <label class="tl-label">Breakfast Timings</label>
                            <input name="hotel_breakfast_timings" type="text" value="{{ old('hotel_breakfast_timings', '7:00 AM – 10:30 AM') }}" class="tl-input mt-1 text-xs">
                        </div>
                        <div>
                            <label class="tl-label">Check-out Time</label>
                            <input name="hotel_checkout_time" type="text" value="{{ old('hotel_checkout_time', '11:00 AM') }}" class="tl-input mt-1 text-xs">
                        </div>
                    </div>
                </div>

                {{-- LIVE MOBILE PREVIEW --}}
                <div class="flex flex-col items-center lg:col-span-5">
                    <p class="tl-label mb-2.5">Live Mobile Storefront Preview</p>
                    <div class="w-full max-w-[300px] overflow-hidden rounded-[2rem] border-4 border-[#17221D] bg-[#F7F8F6] shadow-sm">
                        <div class="relative h-32 w-full" :style="'background-color:' + primaryColor">
                            <template x-if="coverPreview">
                                <img :src="coverPreview" alt="Cover preview" class="h-full w-full object-cover">
                            </template>
                        </div>
                        <div class="relative z-10 px-4 pb-5">
                            <div class="-mt-6 flex items-end gap-3">
                                <div class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border-2 border-white bg-white shadow-xs" :style="'background-color:' + primaryColor">
                                    <template x-if="logoPreview">
                                        <img :src="logoPreview" alt="Logo preview" class="h-full w-full object-contain p-0.5">
                                    </template>
                                    <template x-if="!logoPreview">
                                        <span class="text-sm font-bold text-white" x-text="(bizName || 'TL').substring(0, 2).toUpperCase()"></span>
                                    </template>
                                </div>
                            </div>
                            <h3 class="mt-2.5 text-base font-bold text-[#17221D]" x-text="bizName || 'Your Business Name'"></h3>
                            <p class="mt-0.5 text-[11px] text-[#66736D]" x-text="tagline || 'Welcome. Explore our digital experience below.'"></p>

                            <div class="mt-4 divide-y divide-[#E4E9E5] rounded-xl border border-[#E4E9E5] bg-white">
                                <div x-show="showLoyalty" class="flex items-center justify-between px-3 py-2.5 text-xs font-semibold text-[#17221D]">
                                    <span>Earn Rewards</span>
                                    <span class="text-[#66736D]">→</span>
                                </div>
                                <div x-show="showMenu" class="flex items-center justify-between px-3 py-2.5 text-xs font-semibold text-[#17221D]">
                                    <span>View Menu</span>
                                    <span class="text-[#66736D]">→</span>
                                </div>
                                <div x-show="showHotelServices" class="flex items-center justify-between px-3 py-2.5 text-xs font-semibold text-[#17221D]">
                                    <span>Hotel Guest Services</span>
                                    <span class="text-[#66736D]">→</span>
                                </div>
                                <div x-show="showWifi" class="flex items-center justify-between px-3 py-2.5 text-xs font-semibold text-[#17221D]">
                                    <span>Guest Wi-Fi</span>
                                    <span class="text-[#66736D]">→</span>
                                </div>
                                <div x-show="showFeedback" class="flex items-center justify-between px-3 py-2.5 text-xs font-semibold text-[#17221D]">
                                    <span>Share Feedback</span>
                                    <span class="text-[#66736D]">→</span>
                                </div>
                            </div>

                            <div x-show="showGoogleReview" class="mt-3 rounded-xl border border-[#E4E9E5] bg-white px-3 py-2 text-center text-[11px] font-semibold text-[#17221D]">
                                Review us on Google
                            </div>

                            <p class="mt-4 text-center text-[10px] text-[#66736D]">Powered by TapLoop</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- STEP 4: REVIEW & ACTIVATE --}}
        <div x-show="step === 4" class="tl-card p-6">
            <div class="border-b border-[#E4E9E5] pb-4">
                <h2 class="text-base font-bold text-[#17221D]">Step 4 · Subscription Plan &amp; Final Review</h2>
                <p class="mt-0.5 text-xs text-[#66736D]">Choose subscription plan, configure trial or manual billing, and review everything before launching.</p>
            </div>

            <div class="mt-5 grid gap-4 md:grid-cols-3">
                @foreach ($plans as $planItem)
                    <label @click="planId = {{ $planItem->id }}"
                           :class="Number(planId) === {{ $planItem->id }} ? 'border-[#123C32] bg-[#123C32]/5 ring-1 ring-[#123C32]' : 'border-[#E4E9E5] bg-white hover:bg-[#F7F8F6]'"
                           class="cursor-pointer rounded-xl border p-4 transition">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-sm font-bold text-[#17221D]">{{ $planItem->name }}</p>
                                <p class="mt-0.5 text-xs text-[#66736D]">{{ $planItem->max_branches }} {{ Str::plural('branch', $planItem->max_branches) }} · {{ $planItem->max_staff }} staff</p>
                            </div>
                            <input type="radio" name="subscription_plan_id" value="{{ $planItem->id }}" x-model="planId" class="mt-1 h-4 w-4 text-[#123C32]">
                        </div>
                        <p class="mt-3 text-lg font-extrabold tabular-nums text-[#17221D]">
                            ₹{{ number_format($planItem->monthly_price_inr) }}<span class="text-xs font-medium text-[#66736D]">/mo</span>
                        </p>
                    </label>
                @endforeach
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="subscription_mode" class="tl-label">Activation Mode</label>
                    <select id="subscription_mode" name="subscription_mode" x-model="subMode" class="tl-input mt-1.5">
                        <option value="trial">Free Trial</option>
                        <option value="paid">Manual Payment Recorded</option>
                        <option value="complimentary">Complimentary Grant (₹0)</option>
                    </select>
                </div>

                <div>
                    <label for="billing_cycle" class="tl-label">Billing Cycle</label>
                    <select id="billing_cycle" name="billing_cycle" x-model="billingCycle" class="tl-input mt-1.5">
                        <option value="monthly">Monthly</option>
                        <option value="yearly">Yearly</option>
                    </select>
                </div>

                <div x-show="subMode === 'trial'">
                    <label for="trial_days" class="tl-label">Trial Duration (Days)</label>
                    <input id="trial_days" name="trial_days" type="number" min="1" max="90" x-model="trialDays" class="tl-input mt-1.5">
                </div>

                <div x-show="subMode === 'paid'">
                    <label for="paid_amount_inr" class="tl-label">Amount Collected (INR)</label>
                    <input id="paid_amount_inr" name="paid_amount_inr" type="number" min="0" value="{{ old('paid_amount_inr') }}" class="tl-input mt-1.5">
                </div>

                <div>
                    <label for="workspace_status" class="tl-label">Workspace Status</label>
                    <select id="workspace_status" name="workspace_status" class="tl-input mt-1.5">
                        <option value="active">Active &amp; Published</option>
                        <option value="pending_approval">Pending Approval</option>
                    </select>
                </div>
            </div>

            <div class="mt-6 rounded-xl border border-[#E4E9E5] bg-[#F7F8F6] p-4">
                <p class="tl-label">Summary Verification</p>
                <dl class="mt-3 grid gap-3 text-xs sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <dt class="text-[#66736D]">Business &amp; URL</dt>
                        <dd class="mt-0.5 font-semibold text-[#17221D]" x-text="(bizName || '—') + ' (/b/' + (slug || 'auto') + ')'"></dd>
                    </div>
                    <div>
                        <dt class="text-[#66736D]">Owner Invitation</dt>
                        <dd class="mt-0.5 font-semibold text-[#17221D]" x-text="(ownerName || '—') + ' · ' + (ownerEmail || '—')"></dd>
                    </div>
                    <div>
                        <dt class="text-[#66736D]">Default Branch</dt>
                        <dd class="mt-0.5 font-semibold text-[#17221D]" x-text="(branches[0]?.name || 'Main Branch') + ' (' + branches.length + ' branch)'"></dd>
                    </div>
                    <div>
                        <dt class="text-[#66736D]">Plan &amp; QR Tag</dt>
                        <dd class="mt-0.5 font-semibold text-[#17221D]" x-text="(selectedPlan()?.name || 'Growth') + ' · Auto QR/NFC standee'"></dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- Navigation Buttons --}}
        <div class="mt-6 flex items-center justify-between gap-3">
            <button type="button" x-show="step > 1" @click="stepError = ''; step--" class="tl-btn-secondary text-xs">
                <i data-lucide="arrow-left" class="h-4 w-4"></i> Back
            </button>
            <div x-show="step === 1"></div>

            <div class="flex items-center gap-3">
                <button type="button" x-show="step < 4" @click="nextStep()" class="tl-btn-dark text-xs">
                    Next Step <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </button>
                <button type="submit" x-show="step === 4" :disabled="submitting" class="tl-btn-primary text-xs">
                    <span x-show="!submitting">Create Business</span>
                    <span x-show="submitting">Creating Workspace...</span>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
function businessOnboardingWizard(cfg) {
    const STORAGE_KEY = 'taploop_admin_onboarding_draft_v2';
    return {
        step: cfg.initialStep || 1,
        plans: cfg.plans || [],
        presets: cfg.presets || {},
        appBaseUrl: cfg.appBaseUrl || '',
        checkEmailUrl: cfg.checkEmailUrl || '',
        branches: cfg.initialBranches || [],
        planId: cfg.initialPlanId,
        bizName: cfg.initialName || '',
        slug: cfg.initialSlug || '',
        slugTouched: Boolean(cfg.initialSlug),
        category: cfg.initialCategory || 'cafe',
        supportPhone: cfg.initialPhone || '',
        supportEmail: cfg.initialEmail || '',
        address: cfg.initialAddress || '',
        city: cfg.initialCity || '',
        stateName: cfg.initialState || 'Maharashtra',
        tagline: cfg.initialTagline || '',
        ownerName: cfg.initialOwnerName || '',
        ownerEmail: cfg.initialOwnerEmail || '',
        ownerPhone: cfg.initialOwnerPhone || '',
        emailAvailable: true,
        emailStatusMsg: '',
        subMode: cfg.initialMode || 'trial',
        billingCycle: cfg.initialCycle || 'monthly',
        trialDays: cfg.initialTrialDays || 14,
        themePreset: cfg.initialPreset || 'boutique_luxury',
        primaryColor: cfg.initialPrimary || '#123C32',
        accentColor: cfg.initialAccent || '#C58A43',
        typography: cfg.initialTypography || 'cormorant',
        logoPreview: '',
        coverPreview: '',
        showLoyalty: cfg.initialShowLoyalty,
        showMenu: cfg.initialShowMenu,
        showWifi: cfg.initialShowWifi,
        showFeedback: cfg.initialShowFeedback,
        showGoogleReview: cfg.initialShowGoogleReview,
        showHotelServices: cfg.initialShowHotelServices,
        stepError: '',
        submitting: false,
        draftRestoredNotice: false,

        init() {
            if (!cfg.hasServerErrors && !this.bizName && !this.ownerEmail) {
                try {
                    const raw = sessionStorage.getItem(STORAGE_KEY);
                    if (raw) {
                        const d = JSON.parse(raw);
                        if (d && (d.bizName || d.ownerEmail)) {
                            this.bizName = d.bizName || '';
                            this.slug = d.slug || '';
                            this.category = d.category || 'cafe';
                            this.supportPhone = d.supportPhone || '';
                            this.supportEmail = d.supportEmail || '';
                            this.address = d.address || '';
                            this.city = d.city || '';
                            this.stateName = d.stateName || 'Maharashtra';
                            this.ownerName = d.ownerName || '';
                            this.ownerEmail = d.ownerEmail || '';
                            this.ownerPhone = d.ownerPhone || '';
                            this.draftRestoredNotice = true;
                        }
                    }
                } catch {}
            }
            this.$nextTick(() => window.refreshLucideIcons && window.refreshLucideIcons());
        },

        saveDraft() {
            try {
                sessionStorage.setItem(STORAGE_KEY, JSON.stringify({
                    bizName: this.bizName,
                    slug: this.slug,
                    category: this.category,
                    supportPhone: this.supportPhone,
                    supportEmail: this.supportEmail,
                    address: this.address,
                    city: this.city,
                    stateName: this.stateName,
                    ownerName: this.ownerName,
                    ownerEmail: this.ownerEmail,
                    ownerPhone: this.ownerPhone,
                }));
            } catch {}
        },

        clearDraft(resetFields = false) {
            try { sessionStorage.removeItem(STORAGE_KEY); } catch {}
            this.draftRestoredNotice = false;
            if (resetFields) {
                this.bizName = '';
                this.slug = '';
                this.ownerName = '';
                this.ownerEmail = '';
                this.ownerPhone = '';
            }
        },

        onMediaChanged(detail) {
            if (!detail) return;
            if (detail.name === 'logo_file') this.logoPreview = detail.previewUrl || '';
            if (detail.name === 'cover_file') this.coverPreview = detail.previewUrl || '';
        },

        validateStep(s) {
            this.stepError = '';
            if (s === 1) {
                if (!this.bizName.trim() || this.bizName.trim().length < 2) {
                    this.stepError = 'Enter a Business Name (minimum 2 characters).';
                    return false;
                }
            }
            if (s === 2) {
                if (!this.ownerName.trim() || this.ownerName.trim().length < 2) {
                    this.stepError = 'Enter the Business Owner full name.';
                    return false;
                }
                if (!this.ownerEmail.trim() || !this.ownerEmail.includes('@')) {
                    this.stepError = 'Enter a valid Owner Email address to issue the invitation.';
                    return false;
                }
                if (!this.branches.length || !String(this.branches[0].name || '').trim()) {
                    this.stepError = 'Enter a Default Branch name.';
                    return false;
                }
            }
            return true;
        },

        goTo(target) {
            if (target > this.step) {
                for (let s = this.step; s < target; s++) {
                    if (!this.validateStep(s)) return;
                }
            }
            this.stepError = '';
            this.step = target;
        },

        nextStep() {
            if (this.validateStep(this.step) && this.step < 4) {
                this.step++;
            }
        },

        submitForm(event) {
            if (this.submitting) return;
            if (!this.validateStep(1)) { this.step = 1; return; }
            if (!this.validateStep(2)) { this.step = 2; return; }
            this.submitting = true;
            this.clearDraft(false);
            event.target.submit();
        },

        selectedPlan() {
            return this.plans.find(p => Number(p.id) === Number(this.planId)) || this.plans[0];
        },

        syncSlugFromName() {
            if (this.slugTouched) return;
            this.slug = this.bizName
                .toLowerCase()
                .replace(/[^a-z0-9\s-]/g, '')
                .trim()
                .replace(/\s+/g, '-')
                .replace(/-+/g, '-');
        },

        onCategoryChange() {
            const isHotel = ['hotel', 'resort'].includes(this.category);
            this.showHotelServices = isHotel;
            if (isHotel) {
                this.applyPreset('hotel_signature');
                this.showLoyalty = false;
            } else if (this.category === 'restaurant') {
                this.applyPreset('contemporary_cafe');
                this.showLoyalty = true;
            } else if (['salon', 'retail'].includes(this.category)) {
                this.applyPreset('boutique_luxury');
                this.showLoyalty = true;
            } else {
                this.applyPreset('espresso_artisan');
                this.showLoyalty = true;
            }
        },

        applyPreset(key) {
            this.themePreset = key;
            const p = this.presets[key];
            if (p) {
                this.primaryColor = p.primary_color;
                this.accentColor = p.accent_color;
                this.typography = p.typography;
            }
        },

        addBranch() {
            const limit = this.selectedPlan()?.max_branches ?? 1;
            if (this.branches.length >= limit) return;
            this.branches.push({
                name: 'Branch ' + (this.branches.length + 1),
                code: '',
                opening_hours: '09:00 AM',
                closing_hours: '10:00 PM',
                phone: '',
                address: '',
                city: '',
                state: this.stateName || 'Maharashtra',
                pin_code: '',
            });
        },

        removeBranch(index) {
            if (this.branches.length > 1) {
                this.branches.splice(index, 1);
            }
        },

        async checkOwnerEmail() {
            if (!this.ownerEmail || !this.ownerEmail.includes('@')) {
                this.emailStatusMsg = '';
                return;
            }
            try {
                const res = await fetch(this.checkEmailUrl + '?email=' + encodeURIComponent(this.ownerEmail));
                const data = await res.json();
                this.emailAvailable = Boolean(data.available);
                this.emailStatusMsg = data.message || '';
            } catch {
                this.emailStatusMsg = '';
            }
        },
    };
}
</script>
@endsection
