@extends('layouts.dashboard')

@section('title', 'Edit ' . $tenant->name . ' — Super Admin')
@section('page_title', 'Edit Business: ' . $tenant->name)
@section('page_subtitle', 'Update business details, branding assets, Wi-Fi details, social links, and enabled customer modules.')

@section('header_actions')
    <a href="{{ route('admin.businesses.show', $tenant) }}" class="tl-btn-secondary text-xs">
        <i data-lucide="arrow-left" class="h-4 w-4"></i> Back to Business Profile
    </a>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.businesses.update', $tenant) }}" enctype="multipart/form-data" class="space-y-6">
    @csrf
    @method('PUT')

    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800">
            <p class="font-semibold">Please fix the following before saving:</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="tl-card p-6">
        <h2 class="text-sm font-bold text-stone-950">Business Profile &amp; Location</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label for="name" class="block text-xs font-semibold text-stone-700">Business Name</label>
                <input id="name" name="name" type="text" value="{{ old('name', $tenant->name) }}" required class="tl-input mt-1">
            </div>
            <div>
                <label for="category" class="block text-xs font-semibold text-stone-700">Category</label>
                <select id="category" name="category" required class="tl-input mt-1">
                    @foreach ($categories as $key => $label)
                        <option value="{{ $key }}" @selected(old('category', $tenant->category) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="slug" class="block text-xs font-semibold text-stone-700">Public URL Slug (/b/...)</label>
                <input id="slug" name="slug" type="text" value="{{ old('slug', $tenant->slug) }}" required class="tl-input mt-1 font-mono text-xs">
            </div>
            <div>
                <label for="support_phone" class="block text-xs font-semibold text-stone-700">Contact Number</label>
                <input id="support_phone" name="support_phone" type="text" value="{{ old('support_phone', $tenant->support_phone) }}" class="tl-input mt-1">
            </div>
            <div>
                <label for="support_email" class="block text-xs font-semibold text-stone-700">Contact Email</label>
                <input id="support_email" name="support_email" type="email" value="{{ old('support_email', $tenant->support_email) }}" class="tl-input mt-1">
            </div>
            <div>
                <label for="tagline" class="block text-xs font-semibold text-stone-700">Short Tagline</label>
                <input id="tagline" name="tagline" type="text" value="{{ old('tagline', $tenant->tagline) }}" class="tl-input mt-1">
            </div>
            <div class="sm:col-span-2 lg:col-span-3">
                <label for="description" class="block text-xs font-semibold text-stone-700">Description</label>
                <textarea id="description" name="description" rows="2" class="tl-input mt-1">{{ old('description', $tenant->description) }}</textarea>
            </div>
            <div class="sm:col-span-2 lg:col-span-3">
                <label for="address" class="block text-xs font-semibold text-stone-700">Street Address</label>
                <input id="address" name="address" type="text" value="{{ old('address', $tenant->address) }}" class="tl-input mt-1">
            </div>
            <div>
                <label for="city" class="block text-xs font-semibold text-stone-700">City</label>
                <input id="city" name="city" type="text" value="{{ old('city', $tenant->city) }}" class="tl-input mt-1">
            </div>
            <div>
                <label for="state" class="block text-xs font-semibold text-stone-700">State</label>
                <input id="state" name="state" type="text" value="{{ old('state', $tenant->state) }}" class="tl-input mt-1">
            </div>
            <div>
                <label for="pin_code" class="block text-xs font-semibold text-stone-700">PIN Code</label>
                <input id="pin_code" name="pin_code" type="text" value="{{ old('pin_code', $tenant->pin_code) }}" class="tl-input mt-1">
            </div>
        </div>
    </div>

    <div class="tl-card p-6">
        <h2 class="text-sm font-bold text-stone-950">Branding, Media &amp; Social Links</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="theme_preset" class="block text-xs font-semibold text-stone-700">Theme Preset</label>
                <select id="theme_preset" name="theme_preset" class="tl-input mt-1">
                    @foreach ($themePresets as $key => $preset)
                        <option value="{{ $key }}" @selected(old('theme_preset', $experienceConfig['theme_preset'] ?? 'artisan_coffee') === $key)>{{ $preset['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="typography" class="block text-xs font-semibold text-stone-700">Typography</label>
                <select id="typography" name="typography" class="tl-input mt-1">
                    <option value="playfair" @selected(old('typography', $experienceConfig['typography'] ?? 'playfair') === 'playfair')>Playfair Display</option>
                    <option value="cormorant" @selected(old('typography', $experienceConfig['typography'] ?? 'playfair') === 'cormorant')>Cormorant Garamond</option>
                    <option value="dm_sans" @selected(old('typography', $experienceConfig['typography'] ?? 'playfair') === 'dm_sans')>DM Sans</option>
                </select>
            </div>
            <div>
                <label for="primary_color" class="block text-xs font-semibold text-stone-700">Primary Brand Color</label>
                <input id="primary_color" name="primary_color" type="text" value="{{ old('primary_color', $tenant->primary_color ?: '#183A32') }}" required class="tl-input mt-1 font-mono text-xs">
            </div>
            <div>
                <label for="accent_color" class="block text-xs font-semibold text-stone-700">Accent Brand Color</label>
                <input id="accent_color" name="accent_color" type="text" value="{{ old('accent_color', $tenant->accent_color ?: '#C1A580') }}" required class="tl-input mt-1 font-mono text-xs">
            </div>
            <div>
                <label for="logo_file" class="block text-xs font-semibold text-stone-700">Upload New Logo</label>
                <input id="logo_file" name="logo_file" type="file" accept="image/png,image/jpeg,image/webp" class="mt-1.5 block w-full text-xs text-stone-600">
            </div>
            <div>
                <label for="cover_file" class="block text-xs font-semibold text-stone-700">Upload New Cover Photo</label>
                <input id="cover_file" name="cover_file" type="file" accept="image/png,image/jpeg,image/webp" class="mt-1.5 block w-full text-xs text-stone-600">
            </div>
            <div class="sm:col-span-2">
                <label for="cover_image_url" class="block text-xs font-semibold text-stone-700">Or Cover Image URL</label>
                <input id="cover_image_url" name="cover_image_url" type="url" value="{{ old('cover_image_url', $tenant->cover_image_url) }}" class="tl-input mt-1 text-xs">
            </div>
            <div class="sm:col-span-2">
                <label for="welcome_message" class="block text-xs font-semibold text-stone-700">Mobile Welcome Message</label>
                <input id="welcome_message" name="welcome_message" type="text" value="{{ old('welcome_message', $experienceConfig['welcome_message'] ?? '') }}" class="tl-input mt-1">
            </div>
            <div class="sm:col-span-2">
                <label for="google_review_url" class="block text-xs font-semibold text-stone-700">Google Review Link</label>
                <input id="google_review_url" name="google_review_url" type="url" value="{{ old('google_review_url', $tenant->google_review_url) }}" class="tl-input mt-1">
            </div>
            <div>
                <label for="instagram" class="block text-xs font-semibold text-stone-700">Instagram URL</label>
                <input id="instagram" name="instagram" type="url" value="{{ old('instagram', $tenant->social_links['instagram'] ?? '') }}" class="tl-input mt-1">
            </div>
            <div>
                <label for="facebook" class="block text-xs font-semibold text-stone-700">Facebook URL</label>
                <input id="facebook" name="facebook" type="url" value="{{ old('facebook', $tenant->social_links['facebook'] ?? '') }}" class="tl-input mt-1">
            </div>
            <div>
                <label for="whatsapp" class="block text-xs font-semibold text-stone-700">WhatsApp Number or Link</label>
                <input id="whatsapp" name="whatsapp" type="text" value="{{ old('whatsapp', $tenant->social_links['whatsapp'] ?? '') }}" class="tl-input mt-1">
            </div>
            <div>
                <label for="website" class="block text-xs font-semibold text-stone-700">Website URL</label>
                <input id="website" name="website" type="url" value="{{ old('website', $tenant->social_links['website'] ?? '') }}" class="tl-input mt-1">
            </div>
        </div>
    </div>

    <div class="tl-card p-6">
        <h2 class="text-sm font-bold text-stone-950">Customer Services &amp; Guest Wi-Fi</h2>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                'show_loyalty' => 'Loyalty Rewards',
                'show_menu' => 'Digital Menu',
                'show_wifi' => 'Guest Wi-Fi',
                'show_feedback' => 'Anonymous Feedback',
                'show_google_review' => 'Google Reviews',
                'show_offers' => 'Offers Showcase',
                'show_socials' => 'Social Media Links',
                'show_hotel_services' => 'Hotel & Resort Services',
            ] as $field => $label)
                <label class="flex items-center gap-2.5 rounded-lg border border-stone-200 bg-stone-50/70 px-3.5 py-2.5 text-xs font-medium text-stone-800">
                    <input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $experienceConfig[$field] ?? false)) class="h-4 w-4 rounded border-stone-300 text-emerald-700">
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>

        <div class="mt-5 grid gap-4 border-t border-stone-100 pt-5 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="wifi_ssid" class="block text-xs font-semibold text-stone-700">Wi-Fi Network Name (SSID)</label>
                <input id="wifi_ssid" name="wifi_ssid" type="text" value="{{ old('wifi_ssid', $tenant->wifi_ssid) }}" class="tl-input mt-1">
            </div>
            <div>
                <label for="wifi_password" class="block text-xs font-semibold text-stone-700">Wi-Fi Password</label>
                <input id="wifi_password" name="wifi_password" type="text" value="{{ old('wifi_password', $tenant->wifi_password) }}" class="tl-input mt-1">
            </div>
            <div>
                <label for="wifi_security" class="block text-xs font-semibold text-stone-700">Security Type</label>
                <select id="wifi_security" name="wifi_security" class="tl-input mt-1">
                    @foreach (['WPA2', 'WPA3', 'Open'] as $sec)
                        <option value="{{ $sec }}" @selected(old('wifi_security', $tenant->wifi_security ?: 'WPA2') === $sec)>{{ $sec }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="wifi_note" class="block text-xs font-semibold text-stone-700">Wi-Fi Helper Note</label>
                <input id="wifi_note" name="wifi_note" type="text" value="{{ old('wifi_note', $tenant->wifi_note) }}" class="tl-input mt-1">
            </div>
        </div>

        @if ($tenant->isHotel())
            <div class="mt-5 grid gap-4 border-t border-stone-100 pt-5 sm:grid-cols-3">
                <div>
                    <label class="block text-xs font-semibold text-stone-700">Breakfast Timings</label>
                    <input name="hotel_breakfast_timings" type="text" value="{{ old('hotel_breakfast_timings', $industryConfig['breakfast_timings'] ?? '') }}" class="tl-input mt-1">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-700">Check-out Time</label>
                    <input name="hotel_checkout_time" type="text" value="{{ old('hotel_checkout_time', $industryConfig['checkout_time'] ?? '') }}" class="tl-input mt-1">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-700">Reception Phone</label>
                    <input name="hotel_reception_phone" type="text" value="{{ old('hotel_reception_phone', $industryConfig['reception_phone'] ?? '') }}" class="tl-input mt-1">
                </div>
            </div>
        @endif
    </div>

    <div class="flex items-center justify-end gap-3">
        <a href="{{ route('admin.businesses.show', $tenant) }}" class="tl-btn-secondary text-xs">Cancel</a>
        <button type="submit" class="tl-btn-primary text-xs">Save Changes</button>
    </div>
</form>
@endsection
