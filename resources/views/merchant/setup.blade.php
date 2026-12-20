@extends('layouts.dashboard')

@section('title', 'Brand Setup — TapLoop')
@section('page_title', 'Business Brand & Profile Setup')
@section('page_subtitle', 'Configure how your business appears on customer enrollment pages and digital cards.')

@section('content')
<div class="tl-card max-w-3xl p-6 sm:p-8">
    @if ($errors->any())
        <div class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('merchant.setup.update') }}" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @method('PUT')

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="tl-label">Business Name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $tenant->name) }}" required
                    class="tl-input mt-1.5">
            </div>

            <div>
                <label for="category" class="tl-label">Category</label>
                <select id="category" name="category" required class="tl-input mt-1.5">
                    @foreach (\App\Models\Tenant::categories() as $val => $label)
                        <option value="{{ $val }}" @selected(old('category', $tenant->category) === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <label for="tagline" class="tl-label">Tagline</label>
                <input id="tagline" name="tagline" type="text" value="{{ old('tagline', $tenant->tagline) }}"
                    class="tl-input mt-1.5"
                    placeholder="Small-batch espresso & artisan pastries.">
            </div>

            <div>
                <label for="primary_color" class="tl-label">Primary Brand Color</label>
                <div class="mt-1.5 flex items-center gap-2">
                    <input id="primary_color" name="primary_color" type="color" value="{{ old('primary_color', $tenant->primary_color) }}"
                        class="h-10 w-14 cursor-pointer rounded-lg border border-[#E4E9E5] bg-white p-1">
                    <span class="font-mono text-xs text-[#66736D]">{{ old('primary_color', $tenant->primary_color) }}</span>
                </div>
            </div>

            <div>
                <label for="accent_color" class="tl-label">Accent Color</label>
                <div class="mt-1.5 flex items-center gap-2">
                    <input id="accent_color" name="accent_color" type="color" value="{{ old('accent_color', $tenant->accent_color) }}"
                        class="h-10 w-14 cursor-pointer rounded-lg border border-[#E4E9E5] bg-white p-1">
                    <span class="font-mono text-xs text-[#66736D]">{{ old('accent_color', $tenant->accent_color) }}</span>
                </div>
            </div>

            <div>
                <label for="support_email" class="tl-label">Support Email</label>
                <input id="support_email" name="support_email" type="email" value="{{ old('support_email', $tenant->support_email) }}"
                    class="tl-input mt-1.5">
            </div>

            <div>
                <label for="support_phone" class="tl-label">Support Phone</label>
                <input id="support_phone" name="support_phone" type="text" value="{{ old('support_phone', $tenant->support_phone) }}"
                    class="tl-input mt-1.5">
            </div>

            <div>
                <x-ui.media-uploader name="logo_file" label="Business Logo" profile="logo" :initialUrl="$tenant->logo_url" />
            </div>

            <div>
                <x-ui.media-uploader name="cover_file" label="Storefront Cover Photo" profile="cover" :initialUrl="$tenant->cover_image_url" />
            </div>

            @if ($tenant->isHotel())
                <div class="sm:col-span-2">
                    <x-ui.media-uploader name="hotel_gallery_files" label="Property &amp; Room Photos" profile="gallery" :multiple="true" :initialGallery="$tenant->hotel_gallery ?? []" />
                </div>
            @endif
        </div>

        <div class="grid gap-4 border-t border-stone-100 pt-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-stone-700">Indian GST Billing &amp; Guest Language</h3>
                <p class="mt-0.5 text-[11px] text-stone-500">Used on GST Tax Invoices (SAC 998314) and as default language for guests scanning QR/NFC tags.</p>
            </div>
            <div>
                <label for="billing_legal_name" class="tl-label">Legal / Billing Entity Name</label>
                <input id="billing_legal_name" name="billing_legal_name" type="text" value="{{ old('billing_legal_name', $tenant->billing_legal_name) }}"
                    class="tl-input mt-1.5" placeholder="e.g. Coastal Hospitality Pvt. Ltd.">
            </div>
            <div>
                <label for="gstin" class="tl-label">GSTIN (15-Char Optional)</label>
                <input id="gstin" name="gstin" type="text" maxlength="15" value="{{ old('gstin', $tenant->gstin) }}"
                    class="tl-input mt-1.5 font-mono uppercase" placeholder="27AABCU9603R1ZM">
            </div>
            <div>
                <label for="billing_state" class="tl-label">State (GST Supply Place)</label>
                <input id="billing_state" name="billing_state" type="text" value="{{ old('billing_state', $tenant->billing_state ?? 'Maharashtra') }}"
                    class="tl-input mt-1.5" placeholder="Maharashtra / Karnataka">
            </div>
            <div>
                <label for="default_locale" class="tl-label">Default Storefront Language</label>
                <select id="default_locale" name="default_locale" class="tl-input mt-1.5">
                    <option value="en" @selected(old('default_locale', $tenant->default_locale ?? 'en') === 'en')>English</option>
                    <option value="hi" @selected(old('default_locale', $tenant->default_locale ?? 'en') === 'hi')>हिन्दी (Hindi)</option>
                    <option value="mr" @selected(old('default_locale', $tenant->default_locale ?? 'en') === 'mr')>मराठी (Marathi)</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label for="billing_address" class="tl-label">Registered Billing Address</label>
                <input id="billing_address" name="billing_address" type="text" value="{{ old('billing_address', $tenant->billing_address) }}"
                    class="tl-input mt-1.5" placeholder="Street, City, PIN Code">
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-stone-100 pt-5">
            <a href="{{ route('merchant.dashboard') }}" class="tl-btn-secondary">Cancel</a>
            <button type="submit" class="tl-btn-dark">
                <span>Save &amp; Configure Cards</span>
                <i data-lucide="arrow-right" class="h-4 w-4"></i>
            </button>
        </div>
    </form>
</div>
@endsection
