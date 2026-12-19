@extends('layouts.dashboard')

@section('title', 'Add Business — Super Admin')
@section('page_title', 'Add Business')
@section('page_subtitle', 'Guided 7-step commercial onboarding wizard with owner invitation, multi-branch setup, branding preview, and QR/NFC provisioning.')

@section('header_actions')
    <a href="{{ route('admin.businesses.index') }}" class="tl-btn-secondary text-xs">
        <i data-lucide="arrow-left" class="h-4 w-4"></i> Back to Directory
    </a>
@endsection

@section('content')
@php
    $initialBranches = old('branches', [[
        'name' => 'Main Branch',
        'code' => 'MAIN',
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
        } elseif ($hasPrefix(['owner_'])) {
            $errorStep = 2;
        } elseif ($hasPrefix(['branches'])) {
            $errorStep = 3;
        } elseif ($hasPrefix(['subscription_', 'billing_cycle', 'trial_days', 'starts_at', 'ends_at', 'paid_amount', 'gateway_', 'workspace_status'])) {
            $errorStep = 4;
        } elseif ($hasPrefix(['theme_', 'typography', 'primary_color', 'accent_color', 'logo_file', 'cover_', 'google_review', 'instagram', 'facebook', 'youtube', 'whatsapp', 'website', 'welcome_message'])) {
            $errorStep = 5;
        } elseif ($hasPrefix(['loyalty_', 'wifi_', 'hotel_', 'show_'])) {
            $errorStep = 6;
        } else {
            $errorStep = 7;
        }
    }
@endphp

<div x-data="businessOnboardingWizard({
        initialStep: {{ $errorStep }},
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
        initialTagline: @js(old('tagline', '')),
        initialOwnerEmail: @js(old('owner_email', '')),
        initialPreset: @js(old('theme_preset', 'artisan_coffee')),
        initialPrimary: @js(old('primary_color', '#183A32')),
        initialAccent: @js(old('accent_color', '#C1A580')),
        initialTypography: @js(old('typography', 'playfair')),
        initialMode: @js(old('subscription_mode', 'trial')),
        initialCycle: @js(old('billing_cycle', 'monthly')),
        initialShowLoyalty: @js((bool) old('show_loyalty', true)),
        initialShowMenu: @js((bool) old('show_menu', true)),
        initialShowWifi: @js((bool) old('show_wifi', true)),
        initialShowFeedback: @js((bool) old('show_feedback', true)),
        initialShowGoogleReview: @js((bool) old('show_google_review', true)),
        initialShowHotelServices: @js((bool) old('show_hotel_services', false)),
        initialShowOffers: @js((bool) old('show_offers', true)),
        initialShowSocials: @js((bool) old('show_socials', true))
    })">

    {{-- Step Indicator Rail --}}
    <div class="tl-card mb-6 p-3 sm:p-4">
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-7">
            @foreach ([
                1 => 'Business Info',
                2 => 'Owner Access',
                3 => 'Branches',
                4 => 'Subscription',
                5 => 'Branding',
                6 => 'Services',
                7 => 'QR & NFC',
            ] as $stepNum => $stepTitle)
                <button type="button"
                        @click="goTo({{ $stepNum }})"
                        :class="step === {{ $stepNum }} ? 'border-emerald-700 bg-emerald-50 text-emerald-950' : (step > {{ $stepNum }} ? 'border-stone-200 bg-stone-50 text-stone-800' : 'border-stone-100 bg-white text-stone-500 hover:border-stone-200')"
                        class="flex items-center gap-2 rounded-lg border px-3 py-2 text-left text-xs transition">
                    <span :class="step === {{ $stepNum }} ? 'bg-emerald-700 text-white' : (step > {{ $stepNum }} ? 'bg-emerald-100 text-emerald-800' : 'bg-stone-100 text-stone-600')"
                          class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] font-bold">
                        {{ $stepNum }}
                    </span>
                    <span class="truncate font-semibold">{{ $stepTitle }}</span>
                </button>
            @endforeach
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800">
            <p class="font-semibold">Please resolve the validation issue(s) highlighted below:</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.businesses.store') }}" enctype="multipart/form-data">
        @csrf

        {{-- STEP 1: BUSINESS INFORMATION --}}
        <div x-show="step === 1" class="tl-card p-6">
            <div class="border-b border-stone-100 pb-4">
                <h2 class="text-base font-bold text-stone-950">Step 1 · Business Information</h2>
                <p class="mt-0.5 text-xs text-stone-500">Define identity, category, public TapLoop URL slug, and address details.</p>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label for="biz_name" class="block text-xs font-semibold text-stone-700">Business Name <span class="text-rose-600">*</span></label>
                    <input id="biz_name" name="name" type="text" x-model="bizName" @input="syncSlugFromName()" required
                           placeholder="e.g. Verve Espresso House" class="tl-input mt-1">
                </div>

                <div>
                    <label for="biz_category" class="block text-xs font-semibold text-stone-700">Business Category <span class="text-rose-600">*</span></label>
                    <select id="biz_category" name="category" x-model="category" @change="onCategoryChange()" required class="tl-input mt-1">
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="biz_slug" class="block text-xs font-semibold text-stone-700">Unique Business Slug</label>
                    <div class="mt-1 flex rounded-lg border border-stone-300 bg-white focus-within:border-emerald-600 focus-within:ring-1 focus-within:ring-emerald-600">
                        <span class="inline-flex items-center border-r border-stone-200 bg-stone-50 px-2.5 font-mono text-[11px] text-stone-500">/b/</span>
                        <input id="biz_slug" name="slug" type="text" x-model="slug" @input="slugTouched = true"
                               placeholder="verve-espresso" class="w-full rounded-r-lg px-3 py-2 font-mono text-xs text-stone-900 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="support_phone" class="block text-xs font-semibold text-stone-700">Contact Number</label>
                    <input id="support_phone" name="support_phone" type="text" value="{{ old('support_phone') }}"
                           placeholder="+91 98200 11223" class="tl-input mt-1">
                </div>

                <div>
                    <label for="support_email" class="block text-xs font-semibold text-stone-700">Public Contact Email</label>
                    <input id="support_email" name="support_email" type="email" value="{{ old('support_email') }}"
                           placeholder="hello@business.in" class="tl-input mt-1">
                </div>

                <div>
                    <label for="biz_tagline" class="block text-xs font-semibold text-stone-700">Short Tagline</label>
                    <input id="biz_tagline" name="tagline" type="text" x-model="tagline"
                           placeholder="Specialty coffee & artisan sourdough." class="tl-input mt-1">
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="biz_description" class="block text-xs font-semibold text-stone-700">Business Description</label>
                    <textarea id="biz_description" name="description" rows="2" placeholder="Describe the guest experience, specialty dishes, or property highlights." class="tl-input mt-1">{{ old('description') }}</textarea>
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="biz_address" class="block text-xs font-semibold text-stone-700">Primary Street Address</label>
                    <input id="biz_address" name="address" type="text" value="{{ old('address') }}" placeholder="Plot 14, Lane 7, Koregaon Park" class="tl-input mt-1">
                </div>

                <div>
                    <label for="biz_city" class="block text-xs font-semibold text-stone-700">City</label>
                    <input id="biz_city" name="city" type="text" value="{{ old('city') }}" placeholder="Pune" class="tl-input mt-1">
                </div>

                <div>
                    <label for="biz_state" class="block text-xs font-semibold text-stone-700">State</label>
                    <input id="biz_state" name="state" type="text" value="{{ old('state', 'Maharashtra') }}" class="tl-input mt-1">
                </div>

                <div>
                    <label for="biz_pin" class="block text-xs font-semibold text-stone-700">PIN Code</label>
                    <input id="biz_pin" name="pin_code" type="text" value="{{ old('pin_code') }}" placeholder="411001" class="tl-input mt-1 font-mono text-xs">
                </div>
            </div>
        </div>

        {{-- STEP 2: BUSINESS OWNER --}}
        <div x-show="step === 2" class="tl-card p-6">
            <div class="border-b border-stone-100 pb-4">
                <h2 class="text-base font-bold text-stone-950">Step 2 · Business Owner &amp; Activation Invitation</h2>
                <p class="mt-0.5 text-xs text-stone-500">TapLoop never uses default or hardcoded passwords. The owner receives a single-use 72-hour activation link to set their own credentials.</p>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="owner_name" class="block text-xs font-semibold text-stone-700">Owner Full Name <span class="text-rose-600">*</span></label>
                    <input id="owner_name" name="owner_name" type="text" value="{{ old('owner_name') }}" required placeholder="Aarav Mehta" class="tl-input mt-1">
                </div>

                <div>
                    <label for="owner_phone" class="block text-xs font-semibold text-stone-700">Owner Mobile Number <span class="text-rose-600">*</span></label>
                    <input id="owner_phone" name="owner_phone" type="text" value="{{ old('owner_phone') }}" required placeholder="+91 98200 12345" class="tl-input mt-1">
                </div>

                <div class="sm:col-span-2">
                    <label for="owner_email" class="block text-xs font-semibold text-stone-700">Owner Email Address <span class="text-rose-600">*</span></label>
                    <div class="mt-1 flex flex-col gap-2 sm:flex-row">
                        <input id="owner_email" name="owner_email" type="email" x-model="ownerEmail" @blur="checkOwnerEmail()" required
                               placeholder="owner@business.in" class="tl-input flex-1">
                        <button type="button" @click="checkOwnerEmail()" class="tl-btn-secondary shrink-0 text-xs">
                            <span x-show="!checkingEmail">Check Email Policy</span>
                            <span x-show="checkingEmail">Checking...</span>
                        </button>
                    </div>

                    <template x-if="emailStatusMsg">
                        <div :class="emailAvailable ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-800'"
                             class="mt-2.5 rounded-lg border px-3.5 py-2.5 text-xs">
                            <span x-text="emailStatusMsg"></span>
                        </div>
                    </template>
                </div>

                <div class="sm:col-span-2 rounded-xl border border-stone-200 bg-stone-50 p-4 text-xs text-stone-700">
                    <p class="font-semibold text-stone-900">Existing Owner Account &amp; Isolation Policy</p>
                    <p class="mt-1 leading-relaxed text-stone-600">
                        To maintain strict multi-tenant workspace isolation, each Business Owner email maps to one independent workspace. If email delivery (SMTP) is not configured, you will receive a one-time copyable expiring invitation link right after onboarding.
                    </p>
                </div>
            </div>
        </div>

        {{-- STEP 3: BRANCH SETUP --}}
        <div x-show="step === 3" class="tl-card p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 pb-4">
                <div>
                    <h2 class="text-base font-bold text-stone-950">Step 3 · Branch Setup</h2>
                    <p class="mt-0.5 text-xs text-stone-500">
                        Configure one or multiple branches. Selected plan allows up to
                        <span class="font-semibold text-stone-900" x-text="selectedPlan()?.max_branches ?? 1"></span> branch(es).
                    </p>
                </div>
                <button type="button" @click="addBranch()"
                        :disabled="branches.length >= (selectedPlan()?.max_branches ?? 1)"
                        class="tl-btn-secondary text-xs disabled:opacity-50">
                    <i data-lucide="plus" class="h-3.5 w-3.5"></i> Add Another Branch
                </button>
            </div>

            <div class="mt-5 space-y-4">
                <template x-for="(branch, idx) in branches" :key="idx">
                    <div class="rounded-xl border border-stone-200 bg-stone-50/50 p-4">
                        <div class="mb-3 flex items-center justify-between">
                            <p class="text-xs font-bold text-stone-900" x-text="'Branch #' + (idx + 1) + (idx === 0 ? ' (Primary)' : '')"></p>
                            <button type="button" x-show="branches.length > 1" @click="removeBranch(idx)" class="text-xs font-semibold text-rose-600 hover:underline">
                                Remove
                            </button>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <label class="block text-[11px] font-semibold text-stone-700">Branch Name <span class="text-rose-600">*</span></label>
                                <input :name="'branches[' + idx + '][name]'" type="text" x-model="branch.name" required class="tl-input mt-1 text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-stone-700">Branch Code</label>
                                <input :name="'branches[' + idx + '][code]'" type="text" x-model="branch.code" placeholder="AUTO" class="tl-input mt-1 font-mono text-xs uppercase">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-stone-700">Opening Hours</label>
                                <input :name="'branches[' + idx + '][opening_hours]'" type="text" x-model="branch.opening_hours" placeholder="08:00 AM" class="tl-input mt-1 text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-stone-700">Closing Hours</label>
                                <input :name="'branches[' + idx + '][closing_hours]'" type="text" x-model="branch.closing_hours" placeholder="10:30 PM" class="tl-input mt-1 text-xs">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-semibold text-stone-700">Location / Street Address</label>
                                <input :name="'branches[' + idx + '][address]'" type="text" x-model="branch.address" class="tl-input mt-1 text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-stone-700">Branch Contact Phone</label>
                                <input :name="'branches[' + idx + '][phone]'" type="text" x-model="branch.phone" class="tl-input mt-1 text-xs">
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[11px] font-semibold text-stone-700">City</label>
                                    <input :name="'branches[' + idx + '][city]'" type="text" x-model="branch.city" class="tl-input mt-1 text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-stone-700">PIN</label>
                                    <input :name="'branches[' + idx + '][pin_code]'" type="text" x-model="branch.pin_code" class="tl-input mt-1 text-xs font-mono">
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- STEP 4: SUBSCRIPTION PLAN --}}
        <div x-show="step === 4" class="tl-card p-6">
            <div class="border-b border-stone-100 pb-4">
                <h2 class="text-base font-bold text-stone-950">Step 4 · Commercial Subscription &amp; Billing</h2>
                <p class="mt-0.5 text-xs text-stone-500">Choose a live subscription plan, trial period, manual payment, or complimentary enterprise grant.</p>
            </div>

            <div class="mt-5 grid gap-4 md:grid-cols-3">
                @foreach ($plans as $planItem)
                    <label @click="selectPlan({{ $planItem->id }})"
                           :class="Number(planId) === {{ $planItem->id }} ? 'border-emerald-700 bg-emerald-50/40 ring-1 ring-emerald-700' : 'border-stone-200 bg-white hover:border-stone-300'"
                           class="cursor-pointer rounded-xl border p-4 transition">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-sm font-bold text-stone-950">{{ $planItem->name }}</p>
                                <p class="mt-0.5 text-xs text-stone-500">{{ $planItem->max_branches }} {{ Str::plural('branch', $planItem->max_branches) }} · {{ $planItem->max_staff }} staff</p>
                            </div>
                            <input type="radio" name="subscription_plan_id" value="{{ $planItem->id }}" x-model="planId" class="mt-1 h-4 w-4 text-emerald-700">
                        </div>
                        <p class="mt-3 text-lg font-extrabold text-stone-950">
                            ₹{{ number_format($planItem->monthly_price_inr) }}<span class="text-xs font-medium text-stone-500">/mo</span>
                        </p>
                        <p class="text-[11px] text-stone-500">Annual ₹{{ number_format($planItem->yearly_price_inr) }}/yr · {{ $planItem->trial_days }}d default trial</p>
                    </label>
                @endforeach
            </div>

            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="subscription_mode" class="block text-xs font-semibold text-stone-700">Provisioning Mode</label>
                    <select id="subscription_mode" name="subscription_mode" x-model="subMode" class="tl-input mt-1">
                        <option value="trial">Free Trial</option>
                        <option value="paid">Manual Payment Recorded</option>
                        <option value="complimentary">Complimentary Grant (₹0)</option>
                    </select>
                </div>

                <div>
                    <label for="billing_cycle" class="block text-xs font-semibold text-stone-700">Billing Cycle</label>
                    <select id="billing_cycle" name="billing_cycle" x-model="billingCycle" class="tl-input mt-1">
                        <option value="monthly">Monthly</option>
                        <option value="yearly">Yearly</option>
                    </select>
                </div>

                <div x-show="subMode === 'trial'">
                    <label for="trial_days" class="block text-xs font-semibold text-stone-700">Trial Duration (Days)</label>
                    <input id="trial_days" name="trial_days" type="number" min="1" max="90" value="{{ old('trial_days', 14) }}" class="tl-input mt-1">
                </div>

                <div x-show="subMode === 'paid'">
                    <label for="paid_amount_inr" class="block text-xs font-semibold text-stone-700">Amount Collected (INR)</label>
                    <input id="paid_amount_inr" name="paid_amount_inr" type="number" min="0" value="{{ old('paid_amount_inr') }}" :placeholder="suggestedAmount()" class="tl-input mt-1">
                </div>

                <div>
                    <label for="workspace_status" class="block text-xs font-semibold text-stone-700">Initial Workspace Status</label>
                    <select id="workspace_status" name="workspace_status" class="tl-input mt-1">
                        <option value="active" @selected(old('workspace_status', 'active') === 'active')>Active &amp; Published</option>
                        <option value="trial" @selected(old('workspace_status') === 'trial')>Trial Mode</option>
                        <option value="pending_approval" @selected(old('workspace_status') === 'pending_approval')>Pending Approval</option>
                    </select>
                </div>

                <div>
                    <label for="starts_at" class="block text-xs font-semibold text-stone-700">Start Date</label>
                    <input id="starts_at" name="starts_at" type="date" value="{{ old('starts_at', now()->format('Y-m-d')) }}" class="tl-input mt-1">
                </div>

                <div>
                    <label for="ends_at" class="block text-xs font-semibold text-stone-700">Expiry Date (Optional Override)</label>
                    <input id="ends_at" name="ends_at" type="date" value="{{ old('ends_at') }}" class="tl-input mt-1">
                </div>

                <div>
                    <label for="payment_gateway" class="block text-xs font-semibold text-stone-700">Payment Channel</label>
                    <select id="payment_gateway" name="payment_gateway" class="tl-input mt-1">
                        <option value="manual_local">Manual / Cash / Cheque</option>
                        <option value="upi">UPI Direct</option>
                        <option value="bank_transfer">NEFT / RTGS Bank Transfer</option>
                        <option value="razorpay">Razorpay Invoice</option>
                        <option value="complimentary">Complimentary</option>
                    </select>
                </div>

                <div>
                    <label for="gateway_reference" class="block text-xs font-semibold text-stone-700">Payment / UTR Reference</label>
                    <input id="gateway_reference" name="gateway_reference" type="text" value="{{ old('gateway_reference') }}" placeholder="UTR / Receipt #" class="tl-input mt-1 font-mono text-xs">
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="subscription_notes" class="block text-xs font-semibold text-stone-700">Billing Notes</label>
                    <input id="subscription_notes" name="subscription_notes" type="text" value="{{ old('subscription_notes') }}" placeholder="Commercial pilot onboarding notes" class="tl-input mt-1">
                </div>

                <div class="flex items-end">
                    <label class="flex w-full items-center gap-2.5 rounded-lg border border-stone-200 bg-stone-50 px-3.5 py-2 text-xs font-medium text-stone-800">
                        <input type="checkbox" name="auto_renew" value="1" @checked(old('auto_renew')) class="h-4 w-4 rounded border-stone-300 text-emerald-700">
                        <span>Renewal Reminder Active</span>
                    </label>
                </div>
            </div>
        </div>

        {{-- STEP 5: BUSINESS BRANDING + LIVE MOBILE PREVIEW --}}
        <div x-show="step === 5" class="tl-card p-6">
            <div class="border-b border-stone-100 pb-4">
                <h2 class="text-base font-bold text-stone-950">Step 5 · Business Branding &amp; Live Mobile Preview</h2>
                <p class="mt-0.5 text-xs text-stone-500">Select an editorial theme preset, upload branding photography, and preview the mobile experience side by side.</p>
            </div>

            <div class="mt-5 grid gap-6 lg:grid-cols-12">
                <div class="space-y-4 lg:col-span-7">
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($themePresets as $key => $preset)
                            <button type="button" @click="applyPreset('{{ $key }}')"
                                    :class="themePreset === '{{ $key }}' ? 'border-emerald-700 bg-emerald-50/50 ring-1 ring-emerald-700' : 'border-stone-200 bg-white hover:border-stone-300'"
                                    class="rounded-xl border p-3 text-left transition">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-stone-950">{{ $preset['label'] }}</span>
                                    <span class="flex gap-1">
                                        <span class="h-3.5 w-3.5 rounded-full border border-black/10" style="background-color: {{ $preset['primary_color'] }}"></span>
                                        <span class="h-3.5 w-3.5 rounded-full border border-black/10" style="background-color: {{ $preset['accent_color'] }}"></span>
                                    </span>
                                </div>
                                <p class="mt-1 text-[11px] text-stone-500">{{ $preset['subtitle'] }}</p>
                            </button>
                        @endforeach
                    </div>
                    <input type="hidden" name="theme_preset" :value="themePreset">

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="typography" class="block text-xs font-semibold text-stone-700">Typography</label>
                            <select id="typography" name="typography" x-model="typography" class="tl-input mt-1">
                                <option value="playfair">Playfair Display</option>
                                <option value="cormorant">Cormorant Garamond</option>
                                <option value="dm_sans">DM Sans</option>
                            </select>
                        </div>
                        <div>
                            <label for="primary_color" class="block text-xs font-semibold text-stone-700">Primary Color</label>
                            <div class="mt-1 flex items-center gap-2">
                                <input type="color" x-model="primaryColor" class="h-9 w-10 cursor-pointer rounded border border-stone-200 bg-white p-0.5">
                                <input id="primary_color" name="primary_color" type="text" x-model="primaryColor" required class="tl-input font-mono text-xs">
                            </div>
                        </div>
                        <div>
                            <label for="accent_color" class="block text-xs font-semibold text-stone-700">Accent Color</label>
                            <div class="mt-1 flex items-center gap-2">
                                <input type="color" x-model="accentColor" class="h-9 w-10 cursor-pointer rounded border border-stone-200 bg-white p-0.5">
                                <input id="accent_color" name="accent_color" type="text" x-model="accentColor" required class="tl-input font-mono text-xs">
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="logo_file" class="block text-xs font-semibold text-stone-700">Business Logo (PNG/JPG/WEBP)</label>
                            <input id="logo_file" name="logo_file" type="file" accept="image/png,image/jpeg,image/webp" @change="previewLogo($event)" class="mt-1.5 block w-full text-xs text-stone-600">
                        </div>
                        <div>
                            <label for="cover_file" class="block text-xs font-semibold text-stone-700">Cover Photo (PNG/JPG/WEBP)</label>
                            <input id="cover_file" name="cover_file" type="file" accept="image/png,image/jpeg,image/webp" @change="previewCover($event)" class="mt-1.5 block w-full text-xs text-stone-600">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="cover_image_url" class="block text-xs font-semibold text-stone-700">Or Cover Photography URL</label>
                            <input id="cover_image_url" name="cover_image_url" type="url" x-model="coverUrlInput" value="{{ old('cover_image_url') }}" placeholder="https://images.unsplash.com/..." class="tl-input mt-1 text-xs">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="welcome_message" class="block text-xs font-semibold text-stone-700">Customer Greeting Headline</label>
                            <input id="welcome_message" name="welcome_message" type="text" value="{{ old('welcome_message') }}" placeholder="Tap below to explore our menu & rewards." class="tl-input mt-1">
                        </div>
                    </div>

                    <div class="grid gap-3 border-t border-stone-100 pt-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="google_review_url" class="block text-xs font-semibold text-stone-700">Google Review Link</label>
                            <input id="google_review_url" name="google_review_url" type="url" value="{{ old('google_review_url') }}" placeholder="https://g.page/r/..." class="tl-input mt-1 text-xs">
                        </div>
                        <div>
                            <label for="instagram" class="block text-xs font-semibold text-stone-700">Instagram URL</label>
                            <input id="instagram" name="instagram" type="url" value="{{ old('instagram') }}" placeholder="https://instagram.com/..." class="tl-input mt-1 text-xs">
                        </div>
                        <div>
                            <label for="facebook" class="block text-xs font-semibold text-stone-700">Facebook URL</label>
                            <input id="facebook" name="facebook" type="url" value="{{ old('facebook') }}" placeholder="https://facebook.com/..." class="tl-input mt-1 text-xs">
                        </div>
                        <div>
                            <label for="whatsapp" class="block text-xs font-semibold text-stone-700">WhatsApp Number or Link</label>
                            <input id="whatsapp" name="whatsapp" type="text" value="{{ old('whatsapp') }}" placeholder="919820012345" class="tl-input mt-1 text-xs">
                        </div>
                        <div>
                            <label for="website" class="block text-xs font-semibold text-stone-700">Website URL</label>
                            <input id="website" name="website" type="url" value="{{ old('website') }}" placeholder="https://..." class="tl-input mt-1 text-xs">
                        </div>
                    </div>
                </div>

                {{-- LIVE MOBILE PREVIEW --}}
                <div class="flex flex-col items-center lg:col-span-5">
                    <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-stone-500">Live 390px Customer Mobile Preview</p>
                    <div class="w-full max-w-[300px] overflow-hidden rounded-[2rem] border-4 border-stone-900 bg-[#FAF9F5] shadow-sm">
                        <div class="relative h-32 w-full bg-stone-200" :style="'background-color:' + primaryColor">
                            <template x-if="coverPreview || coverUrlInput">
                                <img :src="coverPreview || coverUrlInput" alt="Cover preview" class="h-full w-full object-cover">
                            </template>
                        </div>
                        <div class="px-4 pb-5">
                            <div class="-mt-6 flex items-end gap-3">
                                <div class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border-2 border-white shadow-sm" :style="'background-color:' + primaryColor">
                                    <template x-if="logoPreview">
                                        <img :src="logoPreview" alt="Logo preview" class="h-full w-full object-cover">
                                    </template>
                                    <template x-if="!logoPreview">
                                        <span class="text-sm font-bold text-white" x-text="(bizName || 'TL').substring(0, 2).toUpperCase()"></span>
                                    </template>
                                </div>
                            </div>
                            <h3 class="mt-2.5 text-base font-bold text-stone-950" x-text="bizName || 'Your Business Name'"></h3>
                            <p class="mt-0.5 text-[11px] text-stone-600" x-text="tagline || 'Welcome. Explore our digital experience below.'"></p>

                            <div class="mt-4 divide-y divide-stone-200/80 rounded-xl border border-stone-200 bg-white">
                                <div x-show="showLoyalty" class="flex items-center justify-between px-3 py-2.5 text-xs font-semibold text-stone-900">
                                    <span>Earn Rewards</span>
                                    <span class="text-stone-400">→</span>
                                </div>
                                <div x-show="showMenu" class="flex items-center justify-between px-3 py-2.5 text-xs font-semibold text-stone-900">
                                    <span>View Menu</span>
                                    <span class="text-stone-400">→</span>
                                </div>
                                <div x-show="showHotelServices" class="flex items-center justify-between px-3 py-2.5 text-xs font-semibold text-stone-900">
                                    <span>Hotel &amp; Concierge Services</span>
                                    <span class="text-stone-400">→</span>
                                </div>
                                <div x-show="showWifi" class="flex items-center justify-between px-3 py-2.5 text-xs font-semibold text-stone-900">
                                    <span>Guest Wi-Fi</span>
                                    <span class="text-stone-400">→</span>
                                </div>
                                <div x-show="showFeedback" class="flex items-center justify-between px-3 py-2.5 text-xs font-semibold text-stone-900">
                                    <span>Share Feedback</span>
                                    <span class="text-stone-400">→</span>
                                </div>
                            </div>

                            <div x-show="showGoogleReview" class="mt-3 rounded-xl border border-stone-200 bg-white px-3 py-2 text-center text-[11px] font-semibold text-stone-700">
                                Review us on Google
                            </div>

                            <p class="mt-4 text-center text-[10px] text-stone-400">Powered by TapLoop</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- STEP 6: CUSTOMER SERVICES --}}
        <div x-show="step === 6" class="tl-card p-6">
            <div class="border-b border-stone-100 pb-4">
                <h2 class="text-base font-bold text-stone-950">Step 6 · Customer Services &amp; Hospitality Modules</h2>
                <p class="mt-0.5 text-xs text-stone-500">Enable or disable customer-facing modules and prefill loyalty, Wi-Fi, or hotel stay defaults.</p>
            </div>

            <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <label class="flex items-center gap-2.5 rounded-lg border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-xs font-medium text-stone-900">
                    <input type="checkbox" name="show_loyalty" value="1" x-model="showLoyalty" class="h-4 w-4 rounded border-stone-300 text-emerald-700">
                    <span>Loyalty Rewards</span>
                </label>
                <label class="flex items-center gap-2.5 rounded-lg border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-xs font-medium text-stone-900">
                    <input type="checkbox" name="show_menu" value="1" x-model="showMenu" class="h-4 w-4 rounded border-stone-300 text-emerald-700">
                    <span>Digital Menu</span>
                </label>
                <label class="flex items-center gap-2.5 rounded-lg border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-xs font-medium text-stone-900">
                    <input type="checkbox" name="show_wifi" value="1" x-model="showWifi" class="h-4 w-4 rounded border-stone-300 text-emerald-700">
                    <span>Guest Wi-Fi</span>
                </label>
                <label class="flex items-center gap-2.5 rounded-lg border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-xs font-medium text-stone-900">
                    <input type="checkbox" name="show_feedback" value="1" x-model="showFeedback" class="h-4 w-4 rounded border-stone-300 text-emerald-700">
                    <span>Anonymous Feedback</span>
                </label>
                <label class="flex items-center gap-2.5 rounded-lg border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-xs font-medium text-stone-900">
                    <input type="checkbox" name="show_google_review" value="1" x-model="showGoogleReview" class="h-4 w-4 rounded border-stone-300 text-emerald-700">
                    <span>Google Reviews</span>
                </label>
                <label class="flex items-center gap-2.5 rounded-lg border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-xs font-medium text-stone-900">
                    <input type="checkbox" name="show_offers" value="1" x-model="showOffers" class="h-4 w-4 rounded border-stone-300 text-emerald-700">
                    <span>Promotional Offers</span>
                </label>
                <label class="flex items-center gap-2.5 rounded-lg border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-xs font-medium text-stone-900">
                    <input type="checkbox" name="show_socials" value="1" x-model="showSocials" class="h-4 w-4 rounded border-stone-300 text-emerald-700">
                    <span>Social Links Row</span>
                </label>
                <label class="flex items-center gap-2.5 rounded-lg border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-xs font-medium text-stone-900">
                    <input type="checkbox" name="show_hotel_services" value="1" x-model="showHotelServices" class="h-4 w-4 rounded border-stone-300 text-emerald-700">
                    <span>Hotel &amp; Resort Guest Services</span>
                </label>
            </div>

            <div x-show="showLoyalty" class="mt-5 grid gap-4 border-t border-stone-100 pt-5 sm:grid-cols-3">
                <div>
                    <label for="loyalty_program_name" class="block text-xs font-semibold text-stone-700">Default Loyalty Program Name</label>
                    <input id="loyalty_program_name" name="loyalty_program_name" type="text" value="{{ old('loyalty_program_name') }}" placeholder="Rewards Club" class="tl-input mt-1">
                </div>
                <div>
                    <label for="loyalty_reward_title" class="block text-xs font-semibold text-stone-700">Reward Title</label>
                    <input id="loyalty_reward_title" name="loyalty_reward_title" type="text" value="{{ old('loyalty_reward_title') }}" placeholder="Complimentary Signature Beverage" class="tl-input mt-1">
                </div>
                <div>
                    <label for="loyalty_stamps_required" class="block text-xs font-semibold text-stone-700">Stamps Required</label>
                    <input id="loyalty_stamps_required" name="loyalty_stamps_required" type="number" min="2" max="20" value="{{ old('loyalty_stamps_required', 8) }}" class="tl-input mt-1">
                </div>
            </div>

            <div x-show="showWifi" class="mt-5 grid gap-4 border-t border-stone-100 pt-5 sm:grid-cols-4">
                <div>
                    <label for="wifi_ssid" class="block text-xs font-semibold text-stone-700">Guest Wi-Fi SSID</label>
                    <input id="wifi_ssid" name="wifi_ssid" type="text" value="{{ old('wifi_ssid') }}" placeholder="Business_Guest_5G" class="tl-input mt-1">
                </div>
                <div>
                    <label for="wifi_password" class="block text-xs font-semibold text-stone-700">Wi-Fi Password</label>
                    <input id="wifi_password" name="wifi_password" type="text" value="{{ old('wifi_password') }}" class="tl-input mt-1">
                </div>
                <div>
                    <label for="wifi_security" class="block text-xs font-semibold text-stone-700">Security Protocol</label>
                    <select id="wifi_security" name="wifi_security" class="tl-input mt-1">
                        <option value="WPA2">WPA2</option>
                        <option value="WPA3">WPA3</option>
                        <option value="Open">Open</option>
                    </select>
                </div>
                <div>
                    <label for="wifi_note" class="block text-xs font-semibold text-stone-700">Guest Instructions</label>
                    <input id="wifi_note" name="wifi_note" type="text" value="{{ old('wifi_note') }}" placeholder="Ask counter for help if needed" class="tl-input mt-1">
                </div>
            </div>

            <div x-show="category === 'hotel' || category === 'resort' || showHotelServices" class="mt-5 border-t border-stone-100 pt-5">
                <p class="mb-3 text-xs font-bold uppercase tracking-wider text-stone-500">Hotel &amp; Resort Stay Services</p>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Breakfast Timings</label>
                        <input name="hotel_breakfast_timings" type="text" value="{{ old('hotel_breakfast_timings', '7:00 AM – 10:30 AM') }}" class="tl-input mt-1">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Check-out Time</label>
                        <input name="hotel_checkout_time" type="text" value="{{ old('hotel_checkout_time', '11:00 AM') }}" class="tl-input mt-1">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Reception / Concierge Phone</label>
                        <input name="hotel_reception_phone" type="text" value="{{ old('hotel_reception_phone') }}" class="tl-input mt-1">
                    </div>
                </div>
                <div class="mt-3 flex flex-wrap gap-4 text-xs font-medium text-stone-700">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="hotel_housekeeping" value="1" checked class="h-4 w-4 rounded border-stone-300 text-emerald-700"> Housekeeping Requests
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="hotel_room_service" value="1" checked class="h-4 w-4 rounded border-stone-300 text-emerald-700"> Room Service Requests
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="hotel_maintenance" value="1" checked class="h-4 w-4 rounded border-stone-300 text-emerald-700"> Maintenance Requests
                    </label>
                </div>
            </div>
        </div>

        {{-- STEP 7: QR & NFC PROVISIONING --}}
        <div x-show="step === 7" class="tl-card p-6">
            <div class="border-b border-stone-100 pb-4">
                <h2 class="text-base font-bold text-stone-950">Step 7 · QR Codes, NFC Inventory &amp; Production URL Check</h2>
                <p class="mt-0.5 text-xs text-stone-500">Verify the configured production URL, auto-generate branch QR standees, and bind physical NFC hardware UIDs.</p>
            </div>

            <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 text-xs text-emerald-950">
                <p class="font-semibold">Configured Production Base URL Verification</p>
                <p class="mt-1 font-mono text-emerald-800" x-text="appBaseUrl + '/b/' + (slug || 'business-slug')"></p>
                <p class="mt-1 text-emerald-800">All QR codes and NFC programming links generated for this tenant resolve directly against your active <code class="font-mono">APP_URL</code> ({{ $appBaseUrl }}).</p>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div class="flex items-center">
                    <label class="flex w-full items-center gap-2.5 rounded-lg border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-xs font-medium text-stone-900">
                        <input type="checkbox" name="generate_branch_qrs" value="1" @checked(old('generate_branch_qrs', true)) class="h-4 w-4 rounded border-stone-300 text-emerald-700">
                        <span>Auto-generate smart standee QR/NFC per branch</span>
                    </label>
                </div>

                <div>
                    <label for="default_tag_type" class="block text-xs font-semibold text-stone-700">Standee Tag Type</label>
                    <select id="default_tag_type" name="default_tag_type" class="tl-input mt-1">
                        <option value="hybrid" @selected(old('default_tag_type', 'hybrid') === 'hybrid')>Hybrid (NFC + QR)</option>
                        <option value="qr" @selected(old('default_tag_type') === 'qr')>QR Only</option>
                        <option value="nfc" @selected(old('default_tag_type') === 'nfc')>NFC Only</option>
                    </select>
                </div>

                <div>
                    <label for="nfc_batch_code" class="block text-xs font-semibold text-stone-700">NFC Batch Code (Optional)</label>
                    <input id="nfc_batch_code" name="nfc_batch_code" type="text" value="{{ old('nfc_batch_code') }}" placeholder="PILOT-2026-B1" class="tl-input mt-1 font-mono text-xs">
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="nfc_tag_uids" class="block text-xs font-semibold text-stone-700">Assign Physical NFC Chip UIDs (Comma or newline separated)</label>
                    <textarea id="nfc_tag_uids" name="nfc_tag_uids" rows="2" placeholder="NTAG215-CAFE-001, NTAG215-CAFE-002" class="tl-input mt-1 font-mono text-xs">{{ old('nfc_tag_uids') }}</textarea>
                </div>

                @if ($stockNfcTags->isNotEmpty())
                    <div class="sm:col-span-2 lg:col-span-3">
                        <p class="text-xs font-semibold text-stone-700">Or Assign Unallocated In-Stock NFC Inventory Tags</p>
                        <div class="mt-2 grid gap-2 sm:grid-cols-3">
                            @foreach ($stockNfcTags as $stockTag)
                                <label class="flex items-center gap-2 rounded-lg border border-stone-200 px-3 py-2 text-xs text-stone-700">
                                    <input type="checkbox" name="assign_stock_tag_ids[]" value="{{ $stockTag->id }}" class="h-4 w-4 rounded border-stone-300 text-emerald-700">
                                    <span class="font-mono">{{ $stockTag->tag_uid ?: $stockTag->token }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="mt-6 rounded-xl border border-stone-200 bg-stone-50 p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-stone-500">Onboarding Summary</p>
                <div class="mt-2 grid gap-2 text-xs text-stone-700 sm:grid-cols-3">
                    <div>Business: <strong class="text-stone-950" x-text="bizName || 'Not entered'"></strong></div>
                    <div>Owner: <strong class="text-stone-950" x-text="ownerEmail || 'Not entered'"></strong></div>
                    <div>Branches: <strong class="text-stone-950" x-text="branches.length"></strong></div>
                </div>
            </div>
        </div>

        {{-- Navigation Controls --}}
        <div class="mt-6 flex items-center justify-between gap-3">
            <button type="button" x-show="step > 1" @click="step--" class="tl-btn-secondary text-xs">
                <i data-lucide="arrow-left" class="h-4 w-4"></i> Previous Step
            </button>
            <div x-show="step === 1"></div>

            <div class="flex items-center gap-3">
                <button type="button" x-show="step < 7" @click="nextStep()" class="tl-btn-dark text-xs">
                    Continue <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </button>
                <button type="submit" x-show="step === 7" class="tl-btn-primary text-xs">
                    <i data-lucide="check-circle-2" class="h-4 w-4"></i> Create Business &amp; Issue Invitation
                </button>
            </div>
        </div>
    </form>
</div>

<script>
function businessOnboardingWizard(cfg) {
    return {
        step: cfg.initialStep || 1,
        plans: cfg.plans || [],
        presets: cfg.presets || {},
        categories: cfg.categories || {},
        appBaseUrl: cfg.appBaseUrl || '',
        checkEmailUrl: cfg.checkEmailUrl || '',
        branches: cfg.initialBranches || [],
        planId: cfg.initialPlanId,
        bizName: cfg.initialName || '',
        slug: cfg.initialSlug || '',
        slugTouched: Boolean(cfg.initialSlug),
        category: cfg.initialCategory || 'cafe',
        tagline: cfg.initialTagline || '',
        ownerEmail: cfg.initialOwnerEmail || '',
        checkingEmail: false,
        emailAvailable: true,
        emailStatusMsg: '',
        subMode: cfg.initialMode || 'trial',
        billingCycle: cfg.initialCycle || 'monthly',
        themePreset: cfg.initialPreset || 'artisan_coffee',
        primaryColor: cfg.initialPrimary || '#183A32',
        accentColor: cfg.initialAccent || '#C1A580',
        typography: cfg.initialTypography || 'playfair',
        logoPreview: '',
        coverPreview: '',
        coverUrlInput: '',
        showLoyalty: cfg.initialShowLoyalty,
        showMenu: cfg.initialShowMenu,
        showWifi: cfg.initialShowWifi,
        showFeedback: cfg.initialShowFeedback,
        showGoogleReview: cfg.initialShowGoogleReview,
        showHotelServices: cfg.initialShowHotelServices,
        showOffers: cfg.initialShowOffers,
        showSocials: cfg.initialShowSocials,

        goTo(target) {
            this.step = target;
        },
        nextStep() {
            if (this.step < 7) {
                this.step++;
            }
        },
        selectedPlan() {
            return this.plans.find(p => Number(p.id) === Number(this.planId)) || this.plans[0];
        },
        selectPlan(id) {
            this.planId = id;
        },
        suggestedAmount() {
            const p = this.selectedPlan();
            if (!p) return 0;
            return this.billingCycle === 'yearly' ? p.yearly_price_inr : p.monthly_price_inr;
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
                this.applyPreset('boutique_hotel');
                this.showLoyalty = false;
            } else if (this.category === 'restaurant') {
                this.applyPreset('modern_bistro');
                this.showLoyalty = true;
            } else if (['salon', 'retail'].includes(this.category)) {
                this.applyPreset('contemporary_luxe');
                this.showLoyalty = true;
            } else {
                this.applyPreset('artisan_coffee');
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
                state: 'Maharashtra',
                pin_code: '',
            });
        },
        removeBranch(index) {
            if (this.branches.length > 1) {
                this.branches.splice(index, 1);
            }
        },
        previewLogo(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            this.logoPreview = URL.createObjectURL(file);
        },
        previewCover(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            this.coverPreview = URL.createObjectURL(file);
        },
        async checkOwnerEmail() {
            if (!this.ownerEmail || !this.ownerEmail.includes('@')) {
                this.emailStatusMsg = '';
                return;
            }
            this.checkingEmail = true;
            try {
                const res = await fetch(this.checkEmailUrl + '?email=' + encodeURIComponent(this.ownerEmail));
                const data = await res.json();
                this.emailAvailable = Boolean(data.available);
                this.emailStatusMsg = data.message || '';
            } catch (e) {
                this.emailStatusMsg = 'Unable to verify owner email availability right now.';
                this.emailAvailable = false;
            } finally {
                this.checkingEmail = false;
            }
        },
    };
}
</script>
@endsection
