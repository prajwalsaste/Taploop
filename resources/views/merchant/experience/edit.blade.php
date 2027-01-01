@extends('layouts.dashboard')

@section('title', 'Experience Builder — TapLoop')
@section('page_title', 'Customer Experience Builder')
@section('page_subtitle', 'Configure draft & published mobile storefront layouts, branding, welcome messaging, and links.')

@section('header_actions')
    @if ($hasDraft)
        <a href="{{ route('public.business', ['slug' => $tenant->slug, 'preview' => 'draft']) }}" target="_blank" class="tl-btn-secondary py-1.5 text-xs">
            <i data-lucide="eye" class="h-3.5 w-3.5 text-amber-700"></i> Preview Draft
        </a>
    @endif
    @if ($hasPrevious)
        <form method="POST" action="{{ route('merchant.experience.restore') }}">
            @csrf
            <x-ui.confirm-button message="Restore the previously published layout?" buttonClass="tl-btn-secondary py-1.5 text-xs">
                Restore Previous
            </x-ui.confirm-button>
        </form>
    @endif
    <form method="POST" action="{{ route('merchant.experience.publish') }}">
        @csrf
        @method('PATCH')
        <button type="submit" class="tl-btn-dark py-1.5 text-xs">
            {{ $tenant->is_published ? 'Unpublish' : 'Publish Live' }}
        </button>
    </form>
@endsection

@section('content')
@if ($hasDraft)
    <div class="mb-5 flex items-center justify-between rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
        <span><strong>Unpublished Draft Active:</strong> Your live page continues showing the previous published version until you click Publish Changes.</span>
        <a href="{{ route('public.business', ['slug' => $tenant->slug, 'preview' => 'draft']) }}" target="_blank" class="font-bold underline">Open Draft Preview →</a>
    </div>
@endif

<div
    x-data="{
        previewTab: 'home',
        themePreset: @js(\App\Models\Tenant::resolveThemeKey(old('theme_preset', $config['theme_preset'] ?? 'boutique_luxury'))),
        typography: @js(old('typography', $config['typography'] ?? 'cormorant')),
        presets: @js(\App\Models\Tenant::themePresets()),
        name: @js(old('name', $tenant->name)),
        welcomeMessage: @js(old('welcome_message', $config['welcome_message'] ?? $tenant->tagline)),
        buttonStyle: @js(old('button_style', $config['button_style'] ?? 'solid')),
        primaryColor: @js(old('primary_color', $tenant->primary_color)),
        accentColor: @js(old('accent_color', $tenant->accent_color)),
        applyPreset(key) {
            const p = this.presets[key];
            if (!p) return;
            this.themePreset = key;
            this.primaryColor = p.primary_color;
            this.accentColor = p.accent_color;
            this.typography = p.typography;
        },
        wifiSsid: @js(old('wifi_ssid', $tenant->wifi_ssid)),
        googleReviewUrl: @js(old('google_review_url', $tenant->google_review_url ?? '')),
        socialInstagram: @js(old('instagram', $tenant->social_links['instagram'] ?? '')),
        socialFacebook: @js(old('facebook', $tenant->social_links['facebook'] ?? '')),
        socialYoutube: @js(old('youtube', $tenant->social_links['youtube'] ?? '')),
        socialWhatsapp: @js(old('whatsapp', $tenant->social_links['whatsapp'] ?? '')),
        socialWebsite: @js(old('website', $tenant->social_links['website'] ?? '')),
        showCover: {{ $config['show_cover'] ? 'true' : 'false' }},
        showHotelServices: {{ ($config['show_hotel_services'] ?? false) ? 'true' : 'false' }},
        showLoyalty: {{ $config['show_loyalty'] ? 'true' : 'false' }},
        showOffers: {{ $config['show_offers'] ? 'true' : 'false' }},
        showMenu: {{ $config['show_menu'] ? 'true' : 'false' }},
        showWifi: {{ $config['show_wifi'] ? 'true' : 'false' }},
        showGoogleReview: {{ $config['show_google_review'] ? 'true' : 'false' }},
        showFeedback: {{ $config['show_feedback'] ? 'true' : 'false' }},
        showSocials: {{ $config['show_socials'] ? 'true' : 'false' }},
        winterTheme: {{ old('winter_theme_enabled', $tenant->winter_theme_enabled) ? 'true' : 'false' }},
        order: @js($config['section_order']),
        labels: {
            hotel_services: 'Hotel Welcome & Services',
            loyalty: 'Digital Loyalty Card',
            offers: 'Available Offers',
            menu: 'Digital Menu',
            wifi: 'Guest Wi-Fi Card',
            reviews: 'Google Review Link',
            feedback: 'Private Feedback Form',
            socials: 'Social & Custom Links'
        },
        moveUp(i) { if (i > 0) { const c = [...this.order]; [c[i-1], c[i]] = [c[i], c[i-1]]; this.order = c; } },
        moveDown(i) { if (i < this.order.length - 1) { const c = [...this.order]; [c[i+1], c[i]] = [c[i], c[i+1]]; this.order = c; } },
        isVisible(k) {
            return ({
                hotel_services: this.showHotelServices,
                loyalty: this.showLoyalty,
                offers: this.showOffers,
                menu: this.showMenu,
                wifi: this.showWifi,
                reviews: this.showGoogleReview,
                feedback: this.showFeedback,
                socials: this.showSocials
            })[k];
        }
    }"
    class="grid gap-6 lg:grid-cols-12"
>
    <form method="POST" action="{{ route('merchant.experience.update') }}" enctype="multipart/form-data" class="space-y-5 lg:col-span-7">
        @csrf
        @method('PUT')
        <input type="hidden" name="section_order" :value="order.join(',')">
        <input type="hidden" name="theme_preset" :value="themePreset">

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700">{{ $errors->first() }}</div>
        @endif

        {{-- Curated Theme Presets & Editorial Typography --}}
        <div class="tl-card space-y-4 p-5">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-[#292420]">Curated Theme Presets &amp; Typography</h2>
                    <p class="text-[11.5px] text-[#786E65]">Choose a hospitality direction or customize individual brand colors below.</p>
                </div>
            </div>

            <div class="grid gap-2.5 sm:grid-cols-2">
                @foreach (\App\Models\Tenant::themePresets() as $presetKey => $preset)
                    <button
                        type="button"
                        @click="applyPreset('{{ $presetKey }}')"
                        :class="themePreset === '{{ $presetKey }}' ? 'border-[#292420] bg-[#F8F5EF] ring-1 ring-[#292420]' : 'border-[#E8E1D8] bg-[#FFFDF9] hover:border-[#C1A580]'"
                        class="flex items-center justify-between gap-3 rounded-[12px] border p-3 text-left transition"
                    >
                        <div class="min-w-0">
                            <p class="text-[13px] font-semibold text-[#292420]">{{ $preset['label'] }}</p>
                            <p class="truncate text-[11px] text-[#786E65]">{{ $preset['subtitle'] }}</p>
                        </div>
                        <div class="flex shrink-0 -space-x-1">
                            <span class="h-5 w-5 rounded-full border border-white shadow-2xs" style="background-color: {{ $preset['primary_color'] }}"></span>
                            <span class="h-5 w-5 rounded-full border border-white shadow-2xs" style="background-color: {{ $preset['accent_color'] }}"></span>
                        </div>
                    </button>
                @endforeach
            </div>

            <div>
                <label class="tl-label">Editorial Display Typography</label>
                <select name="typography" x-model="typography" class="tl-input mt-1 text-[13px]">
                    <option value="playfair">Playfair Display — Editorial Serif</option>
                    <option value="cormorant">Cormorant Garamond — Boutique Classic</option>
                    <option value="dm_sans">DM Sans — Modern Clean</option>
                </select>
            </div>

            <div class="rounded-[12px] border border-sky-200/70 bg-sky-50/40 p-3.5 space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-[13px] font-semibold text-[#17211D]">Winter Wonderland Theme</p>
                        <p class="text-[11px] text-[#66736D]">Subtle non-intrusive falling snowflakes on your guest page while preserving brand colors.</p>
                    </div>
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-[#123C32]">
                        <input type="checkbox" name="winter_theme_enabled" value="1" x-model="winterTheme" class="rounded border-stone-300 text-[#123C32]">
                        <span x-text="winterTheme ? 'Enabled' : 'Off'"></span>
                    </label>
                </div>
                <div x-show="winterTheme" x-cloak class="grid gap-2.5 sm:grid-cols-2">
                    <div>
                        <label class="tl-label">Auto Start Date (Optional)</label>
                        <input type="date" name="winter_starts_at" value="{{ old('winter_starts_at', $tenant->winter_starts_at?->format('Y-m-d')) }}" class="tl-input mt-1 text-xs">
                    </div>
                    <div>
                        <label class="tl-label">Auto End Date (Optional)</label>
                        <input type="date" name="winter_ends_at" value="{{ old('winter_ends_at', $tenant->winter_ends_at?->format('Y-m-d')) }}" class="tl-input mt-1 text-xs">
                    </div>
                </div>
            </div>
        </div>

        <div class="tl-card space-y-4 p-5">
            <h2 class="text-sm font-bold text-stone-950">Brand Identity, Welcome &amp; Button Style</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="tl-label">Business Name</label>
                    <input name="name" x-model="name" type="text" required class="tl-input mt-1">
                </div>
                <div>
                    <label class="tl-label">Button Appearance</label>
                    <select name="button_style" x-model="buttonStyle" class="tl-input mt-1">
                        <option value="solid">Solid Block</option>
                        <option value="pill">Pill Rounded</option>
                        <option value="outline">Minimal Outline</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="tl-label">Welcome Message</label>
                    <input name="welcome_message" x-model="welcomeMessage" type="text" class="tl-input mt-1">
                </div>
                <div class="sm:col-span-2">
                    <label class="tl-label">Tagline / Subtitle</label>
                    <input name="tagline" type="text" value="{{ old('tagline', $tenant->tagline) }}" class="tl-input mt-1">
                </div>
                <div class="sm:col-span-2">
                    <label class="tl-label">Business Description</label>
                    <textarea name="description" rows="2" class="tl-input mt-1">{{ old('description', $tenant->description) }}</textarea>
                </div>
                <div>
                    <x-ui.media-uploader name="logo_file" label="Business Logo" profile="logo" :initialUrl="$tenant->logo_url" />
                </div>
                <div>
                    <x-ui.media-uploader name="cover_file" label="Cover Photo" profile="cover" :initialUrl="$tenant->cover_image_url" />
                </div>
                @if ($tenant->isHotel())
                    <div class="sm:col-span-2">
                        <x-ui.media-uploader name="hotel_gallery_files" label="Property &amp; Room Gallery" profile="gallery" :multiple="true" :initialGallery="$tenant->hotel_gallery ?? []" />
                    </div>
                @endif
                <div>
                    <label class="tl-label">Primary Color</label>
                    <div class="mt-1 flex items-center gap-2">
                        <input name="primary_color" x-model="primaryColor" type="color" class="h-9 w-12 rounded border border-stone-300 p-0.5">
                        <span class="font-mono text-xs text-stone-500" x-text="primaryColor"></span>
                    </div>
                </div>
                <div>
                    <label class="tl-label">Accent Color</label>
                    <div class="mt-1 flex items-center gap-2">
                        <input name="accent_color" x-model="accentColor" type="color" class="h-9 w-12 rounded border border-stone-300 p-0.5">
                        <span class="font-mono text-xs text-stone-500" x-text="accentColor"></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="tl-card space-y-4 p-5">
            <h2 class="text-sm font-bold text-stone-950">Guest Wi-Fi, Reviews, Social &amp; Custom Links</h2>
            <div class="grid gap-3.5 sm:grid-cols-2">
                <div><label class="tl-label">Wi-Fi SSID</label><input name="wifi_ssid" x-model="wifiSsid" type="text" class="tl-input mt-1"></div>
                <div><label class="tl-label">Wi-Fi Password</label><input name="wifi_password" type="text" value="{{ old('wifi_password', $tenant->wifi_password) }}" class="tl-input mt-1"></div>
                <div>
                    <label class="tl-label">Security</label>
                    <select name="wifi_security" class="tl-input mt-1">
                        <option value="WPA2" @selected($tenant->wifi_security === 'WPA2')>WPA2</option>
                        <option value="WPA3" @selected($tenant->wifi_security === 'WPA3')>WPA3</option>
                        <option value="Open" @selected($tenant->wifi_security === 'Open')>Open</option>
                    </select>
                </div>
                <div><label class="tl-label">Google Review URL</label><input name="google_review_url" x-model="googleReviewUrl" type="url" class="tl-input mt-1 text-xs"></div>
                <div><label class="tl-label">Instagram URL</label><input name="instagram" x-model="socialInstagram" type="url" placeholder="https://instagram.com/..." class="tl-input mt-1 text-xs"></div>
                <div><label class="tl-label">Facebook URL</label><input name="facebook" x-model="socialFacebook" type="url" placeholder="https://facebook.com/..." class="tl-input mt-1 text-xs"></div>
                <div><label class="tl-label">YouTube URL</label><input name="youtube" x-model="socialYoutube" type="url" placeholder="https://youtube.com/@..." class="tl-input mt-1 text-xs"></div>
                <div><label class="tl-label">WhatsApp Number / Link</label><input name="whatsapp" x-model="socialWhatsapp" type="text" placeholder="919876543210 or https://wa.me/..." class="tl-input mt-1 text-xs"></div>
                <div><label class="tl-label">Website URL</label><input name="website" x-model="socialWebsite" type="url" placeholder="https://..." class="tl-input mt-1 text-xs"></div>
                <div><label class="tl-label">Custom Link 1 Label</label><input name="custom_link_label_1" type="text" value="{{ old('custom_link_label_1', $config['custom_links'][0]['label'] ?? '') }}" placeholder="Book a Table" class="tl-input mt-1 text-xs"></div>
                <div><label class="tl-label">Custom Link 1 URL</label><input name="custom_link_url_1" type="url" value="{{ old('custom_link_url_1', $config['custom_links'][0]['url'] ?? '') }}" placeholder="https://..." class="tl-input mt-1 text-xs"></div>
            </div>
        </div>

        <div class="tl-card space-y-4 p-5">
            <h2 class="text-sm font-bold text-stone-950">Module Visibility &amp; Ordering</h2>
            <div class="grid grid-cols-2 gap-2 text-xs font-medium text-stone-700 sm:grid-cols-3">
                <label class="flex items-center gap-2 rounded-lg border border-stone-200 p-2"><input type="checkbox" name="show_cover" value="1" x-model="showCover"> Cover Image</label>
                <label class="flex items-center gap-2 rounded-lg border border-stone-200 p-2"><input type="checkbox" name="show_hotel_services" value="1" x-model="showHotelServices"> Hotel Services</label>
                <label class="flex items-center gap-2 rounded-lg border border-stone-200 p-2"><input type="checkbox" name="show_loyalty" value="1" x-model="showLoyalty"> Loyalty Card</label>
                <label class="flex items-center gap-2 rounded-lg border border-stone-200 p-2"><input type="checkbox" name="show_offers" value="1" x-model="showOffers"> Offers</label>
                <label class="flex items-center gap-2 rounded-lg border border-stone-200 p-2"><input type="checkbox" name="show_menu" value="1" x-model="showMenu"> Digital Menu</label>
                <label class="flex items-center gap-2 rounded-lg border border-stone-200 p-2"><input type="checkbox" name="show_wifi" value="1" x-model="showWifi"> Guest Wi-Fi</label>
                <label class="flex items-center gap-2 rounded-lg border border-stone-200 p-2"><input type="checkbox" name="show_google_review" value="1" x-model="showGoogleReview"> Google Review</label>
                <label class="flex items-center gap-2 rounded-lg border border-stone-200 p-2"><input type="checkbox" name="show_feedback" value="1" x-model="showFeedback"> Feedback</label>
                <label class="flex items-center gap-2 rounded-lg border border-stone-200 p-2"><input type="checkbox" name="show_socials" value="1" x-model="showSocials"> Links</label>
            </div>

            <div class="space-y-1.5">
                <template x-for="(key, idx) in order" :key="key">
                    <div class="flex items-center justify-between rounded-lg border border-stone-200 bg-[#F7F7F5] px-3 py-2 text-xs">
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-stone-400" x-text="idx + 1"></span>
                            <span class="font-semibold text-stone-900" x-text="labels[key]"></span>
                            <span x-show="!isVisible(key)" class="rounded bg-stone-200 px-1.5 py-0.5 text-[10px] text-stone-600">Hidden</span>
                        </div>
                        <div class="flex gap-1">
                            <button type="button" @click="moveUp(idx)" class="rounded border border-stone-300 bg-white px-2 py-0.5 hover:bg-stone-50">↑</button>
                            <button type="button" @click="moveDown(idx)" class="rounded border border-stone-300 bg-white px-2 py-0.5 hover:bg-stone-50">↓</button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="flex flex-col gap-2.5 pt-2 sm:flex-row">
                <button type="submit" name="action" value="save_draft" class="tl-btn-secondary flex-1">Save Draft</button>
                <button type="submit" name="action" value="publish" class="tl-btn-primary flex-1">Publish Changes Live</button>
            </div>
        </div>
    </form>

    {{-- Authentic Live Mobile Preview (shared customer component) --}}
    <div class="lg:col-span-5">
        <div class="sticky top-20 mx-auto max-w-[380px]">
            <div class="mb-2.5 flex items-center justify-between gap-1 rounded-[12px] border border-[#E8E1D8] bg-[#FFFDF9] p-1 text-[11px] font-semibold">
                @foreach (['home' => 'Home', 'launch' => 'Launch', 'rewards' => 'Rewards', 'menu' => 'Menu', 'wifi' => 'Wi-Fi', 'feedback' => 'Feedback'] as $tabKey => $tabLabel)
                    <button
                        type="button"
                        @click="previewTab = '{{ $tabKey }}'"
                        :class="previewTab === '{{ $tabKey }}' ? 'bg-[#292420] text-[#FFFDF9]' : 'text-[#786E65] hover:text-[#292420]'"
                        class="flex-1 whitespace-nowrap rounded-[8px] px-1.5 py-1.5 text-center transition"
                    >{{ $tabLabel }}</button>
                @endforeach
            </div>

            <div class="overflow-hidden rounded-[26px] border-[6px] border-[#292420] bg-[#F8F5EF] shadow-xl">
                <div class="flex items-center justify-between bg-[#292420] px-4 py-2 font-mono text-[10px] text-[#FFFDF9]/70">
                    <span>taploop.in/b/{{ $tenant->slug }}</span>
                    <span>375px Live</span>
                </div>
                <div class="relative h-[660px] overflow-y-auto bg-[#F8F5EF]">
                    <x-customer.storefront-shell
                        :tenant="$tenant"
                        :config="$config"
                        :industry-config="$tenant->industryConfig()"
                        :program="$program"
                        :categories="$categories"
                        :offers="$offers"
                        :is-preview="true"
                    />
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
