<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Tenant extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'category',
        'tagline',
        'description',
        'logo_url',
        'cover_image_url',
        'hotel_gallery',
        'primary_color',
        'accent_color',
        'support_email',
        'support_phone',
        'address',
        'city',
        'state',
        'pin_code',
        'gstin',
        'billing_legal_name',
        'billing_address',
        'billing_state',
        'default_locale',
        'google_review_url',
        'wifi_ssid',
        'wifi_password',
        'wifi_security',
        'wifi_note',
        'social_links',
        'experience_config',
        'industry_config',
        'draft_experience_config',
        'previous_published_config',
        'retention_days',
        'plan',
        'status',
        'is_approved',
        'is_published',
        'winter_theme_enabled',
        'winter_starts_at',
        'winter_ends_at',
        'trial_ends_at',
        'onboarding_completed_at',
        'published_at',
        'archived_at',
        'idempotency_key',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'is_approved' => 'boolean',
            'is_published' => 'boolean',
            'winter_theme_enabled' => 'boolean',
            'winter_starts_at' => 'date',
            'winter_ends_at' => 'date',
            'trial_ends_at' => 'datetime',
            'onboarding_completed_at' => 'datetime',
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
            'social_links' => 'array',
            'hotel_gallery' => 'array',
            'experience_config' => 'array',
            'industry_config' => 'array',
            'draft_experience_config' => 'array',
            'previous_published_config' => 'array',
            'retention_days' => 'integer',
            'settings' => 'array',
        ];
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function owner(): HasOne
    {
        return $this->hasOne(User::class)->where('role', UserRole::BusinessOwner->value);
    }

    public function ownerInvitations(): HasMany
    {
        return $this->hasMany(OwnerInvitation::class)->latest();
    }

    public function loyaltyPrograms(): HasMany
    {
        return $this->hasMany(LoyaltyProgram::class);
    }

    public function qrCodes(): HasMany
    {
        return $this->hasMany(QrCode::class);
    }

    public function customerCards(): HasMany
    {
        return $this->hasMany(CustomerCard::class);
    }

    public function rewardVouchers(): HasMany
    {
        return $this->hasMany(RewardVoucher::class);
    }

    public function stampTransactions(): HasMany
    {
        return $this->hasMany(StampTransaction::class);
    }

    public function menuCategories(): HasMany
    {
        return $this->hasMany(MenuCategory::class)->orderBy('sort_order')->orderBy('id');
    }

    public function menuItems(): HasMany
    {
        return $this->hasMany(MenuItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function feedbacks(): HasMany
    {
        return $this->hasMany(Feedback::class)->latest();
    }

    public function offers(): HasMany
    {
        return $this->hasMany(BusinessOffer::class)->latest();
    }

    public function tagVisits(): HasMany
    {
        return $this->hasMany(TagVisit::class)->latest('created_at');
    }

    public function hotelStays(): HasMany
    {
        return $this->hasMany(HotelStay::class)->latest();
    }

    public function hotelRequests(): HasMany
    {
        return $this->hasMany(HotelRequest::class)->latest();
    }

    public function campaignTemplates(): HasMany
    {
        return $this->hasMany(CampaignTemplate::class)->latest();
    }

    public function menuEngagements(): HasMany
    {
        return $this->hasMany(MenuEngagementEvent::class)->latest('created_at');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(TenantSubscription::class)->withoutGlobalScope('tenant')->latest();
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(TenantSubscription::class)
            ->withoutGlobalScope('tenant')
            ->whereIn('status', ['active', 'trial'])
            ->latestOfMany();
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class)->withoutGlobalScope('tenant')->latest();
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public static function categories(): array
    {
        return [
            'cafe' => 'Cafe & Coffee Bar',
            'restaurant' => 'Restaurant & Dining',
            'hotel' => 'Hotel & Hospitality',
            'resort' => 'Resort & Retreat',
            'bakery' => 'Artisan Bakery',
            'ice_cream' => 'Ice Cream & Gelato',
            'salon' => 'Salon & Wellness',
            'retail' => 'Retail Boutique',
            'other' => 'Other Local Business',
        ];
    }

    public function categoryLabel(): string
    {
        return self::categories()[$this->category] ?? ucfirst($this->category ?? 'Local Business');
    }

    public function isHotel(): bool
    {
        return in_array($this->category, ['hotel', 'resort'], true);
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function isActive(): bool
    {
        return $this->archived_at === null
            && $this->is_approved
            && in_array($this->status, ['active', 'trial'], true);
    }

    public static function contrastTextColor(?string $hex): string
    {
        $clean = ltrim(trim((string) $hex), '#');
        if (strlen($clean) === 3) {
            $clean = $clean[0] . $clean[0] . $clean[1] . $clean[1] . $clean[2] . $clean[2];
        }
        if (strlen($clean) !== 6 || ! ctype_xdigit($clean)) {
            return '#FFFFFF';
        }

        $r = hexdec(substr($clean, 0, 2)) / 255;
        $g = hexdec(substr($clean, 2, 2)) / 255;
        $b = hexdec(substr($clean, 4, 2)) / 255;
        $luminance = (0.2126 * $r) + (0.7152 * $g) + (0.0722 * $b);

        return $luminance > 0.62 ? '#292420' : '#FFFDF9';
    }

    /**
     * Curated hospitality presets with cohesive typography & surface direction.
     *
     * @return array<string, array{label: string, subtitle: string, primary_color: string, accent_color: string, typography: string, canvas: string, surface: string, border: string}>
     */
    public static function themePresets(): array
    {
        return [
            'espresso_artisan' => [
                'label' => 'Espresso Artisan',
                'subtitle' => 'Warm coffee, cream & earthy serif typography',
                'primary_color' => '#3A2318',
                'accent_color' => '#C58A43',
                'typography' => 'playfair',
                'canvas' => '#FAF6F0',
                'surface' => '#FFFDF9',
                'border' => '#E8DFD5',
            ],
            'boutique_luxury' => [
                'label' => 'Boutique Luxury',
                'subtitle' => 'Deep forest green, ivory & refined serif headings',
                'primary_color' => '#123C32',
                'accent_color' => '#C58A43',
                'typography' => 'cormorant',
                'canvas' => '#F7F8F6',
                'surface' => '#FFFFFF',
                'border' => '#E4E9E5',
            ],
            'contemporary_cafe' => [
                'label' => 'Contemporary Cafe',
                'subtitle' => 'Modern typography, warm terracotta & editorial imagery',
                'primary_color' => '#B65A3A',
                'accent_color' => '#17221D',
                'typography' => 'dm_sans',
                'canvas' => '#FAF7F4',
                'surface' => '#FFFFFF',
                'border' => '#EAE2DA',
            ],
            'hotel_signature' => [
                'label' => 'Hotel Signature',
                'subtitle' => 'Elegant photography, navy, champagne & white',
                'primary_color' => '#16243A',
                'accent_color' => '#C9A96E',
                'typography' => 'cormorant',
                'canvas' => '#F6F7F9',
                'surface' => '#FFFFFF',
                'border' => '#E2E6EC',
            ],
        ];
    }

    /**
     * Resolve legacy or canonical theme key cleanly.
     */
    public static function resolveThemeKey(?string $key): string
    {
        return match ($key) {
            'artisan_coffee' => 'espresso_artisan',
            'modern_bistro' => 'contemporary_cafe',
            'boutique_hotel' => 'hotel_signature',
            'contemporary_luxe' => 'boutique_luxury',
            'espresso_artisan', 'boutique_luxury', 'contemporary_cafe', 'hotel_signature' => $key,
            default => 'boutique_luxury',
        };
    }

    /**
     * Derive harmonious light/dark tokens dynamically from any tenant's brand colors.
     *
     * @return array<string, string>
     */
    public function derivePalette(?array $config = null): array
    {
        $cfg = $config ?? $this->experienceConfig();
        $presetKey = self::resolveThemeKey($cfg['theme_preset'] ?? 'boutique_luxury');
        $presets = self::themePresets();
        $preset = $presets[$presetKey] ?? $presets['boutique_luxury'];

        $primary = $this->primary_color ?: $preset['primary_color'];
        $accent = $this->accent_color ?: $preset['accent_color'];

        return [
            'canvas' => $preset['canvas'],
            'surface' => $preset['surface'],
            'border' => $preset['border'],
            'ink' => '#292420',
            'muted' => '#786E65',
            'primary' => $primary,
            'primary_fg' => self::contrastTextColor($primary),
            'accent' => $accent,
            'accent_fg' => self::contrastTextColor($accent),
            'soft_tint' => $primary . '12',
            'accent_tint' => $accent . '18',
        ];
    }

    /**
     * @return array<int, array{platform: string, label: string, url: string}>
     */
    public function socialLinksList(): array
    {
        $raw = $this->social_links ?? [];
        $list = [];

        $map = [
            'instagram' => 'Instagram',
            'facebook' => 'Facebook',
            'youtube' => 'YouTube',
            'whatsapp' => 'WhatsApp',
            'website' => 'Website',
        ];

        foreach ($map as $key => $label) {
            $val = trim((string) ($raw[$key] ?? ''));
            if ($val === '') {
                continue;
            }
            if ($key === 'whatsapp' && ! str_starts_with(strtolower($val), 'http')) {
                $digits = preg_replace('/[^\d]/', '', $val) ?? '';
                if ($digits === '') {
                    continue;
                }
                $val = 'https://wa.me/' . $digits;
            }
            $list[] = ['platform' => $key, 'label' => $label, 'url' => $val];
        }

        return $list;
    }

    public function industryConfig(): array
    {
        $defaults = match ($this->category) {
            'hotel', 'resort' => [
                'breakfast_timings' => '7:00 AM – 10:30 AM (Ground Level Conservatory)',
                'checkin_time' => '2:00 PM (Early check-in subject to availability)',
                'checkout_time' => '11:00 AM (Express checkout at reception or dial 9)',
                'reception_phone' => $this->support_phone ?: '+91 22 4890 1200',
                'emergency_contact' => $this->support_phone ?: 'Dial 9 / Front Desk 24×7',
                'housekeeping_enabled' => true,
                'room_service_enabled' => true,
                'maintenance_enabled' => true,
                'facilities' => [
                    'High-speed Fiber Wi-Fi across suites & lobby',
                    '24×7 Reception, Concierge & Valet Desk',
                    'Fitness Studio & Lounge (6:00 AM – 10:00 PM)',
                ],
                'local_recommendations' => [
                    ['name' => 'House Dining & In-Room Menu', 'note' => 'Order directly or check dining timings below.'],
                    ['name' => 'Travel & Airport Transfers', 'note' => 'Ask concierge 2 hours prior for fixed-fare sedan pickup.'],
                ],
                'services_directory' => [
                    ['name' => 'Complimentary Breakfast', 'hours' => '7:00 AM – 10:30 AM', 'note' => 'Buffet & live eggs station'],
                    ['name' => '24/7 Concierge & Luggage Desk', 'hours' => '24 Hours', 'note' => 'Airport transfers & local guides'],
                    ['name' => 'Fitness Studio & Heated Pool', 'hours' => '6:00 AM – 10:00 PM', 'note' => 'Keycard access on Level 2'],
                ],
            ],
            'restaurant' => [
                'service_hours' => '12:00 PM – 11:30 PM Daily',
                'hospitality_note' => 'Browse our fresh dishes and house specials below.',
            ],
            default => [
                'service_hours' => '8:00 AM – 9:30 PM Daily',
            ],
        };

        return array_merge($defaults, $this->industry_config ?? []);
    }

    public function experienceConfig(bool $preferDraft = false): array
    {
        $defaultPreset = match ($this->category) {
            'hotel', 'resort' => 'hotel_signature',
            'restaurant' => 'contemporary_cafe',
            'salon', 'retail' => 'boutique_luxury',
            default => 'espresso_artisan',
        };
        $defaultTypo = match ($this->category) {
            'hotel', 'resort' => 'cormorant',
            'restaurant' => 'dm_sans',
            'salon', 'retail' => 'cormorant',
            default => 'playfair',
        };

        $defaults = [
            'theme_preset' => $defaultPreset,
            'typography' => $defaultTypo,
            'welcome_message' => $this->tagline ?: 'Welcome. Explore our digital experience below.',
            'button_style' => 'solid',
            'custom_links' => [],
            'show_cover' => true,
            'show_loyalty' => ! $this->isHotel(),
            'show_offers' => true,
            'show_menu' => true,
            'show_hotel_services' => $this->isHotel(),
            'show_wifi' => true,
            'show_google_review' => true,
            'show_feedback' => true,
            'show_socials' => true,
            'section_order' => $this->isHotel()
                ? ['hotel_services', 'wifi', 'menu', 'reception', 'feedback', 'reviews', 'loyalty', 'offers', 'socials']
                : ['loyalty', 'menu', 'wifi', 'feedback', 'reviews', 'hotel_services', 'offers', 'socials'],
        ];

        $raw = $preferDraft && is_array($this->draft_experience_config)
            ? $this->draft_experience_config
            : ($this->experience_config ?? []);

        $config = array_merge($defaults, $raw);
        $config['theme_preset'] = self::resolveThemeKey($config['theme_preset'] ?? $defaultPreset);

        $allowed = ['hotel_services', 'loyalty', 'offers', 'menu', 'wifi', 'reception', 'reviews', 'feedback', 'socials'];
        $order = array_values(array_intersect($config['section_order'] ?? $allowed, $allowed));
        foreach ($allowed as $key) {
            if (! in_array($key, $order, true)) {
                $order[] = $key;
            }
        }
        $config['section_order'] = $order;

        return $config;
    }

    public function isWinterThemeActive(?\Carbon\CarbonInterface $now = null): bool
    {
        if (! $this->winter_theme_enabled) {
            return false;
        }

        $today = ($now ?? now('Asia/Kolkata'))->startOfDay();
        if ($this->winter_starts_at && $today->lt($this->winter_starts_at->copy()->startOfDay())) {
            return false;
        }
        if ($this->winter_ends_at && $today->gt($this->winter_ends_at->copy()->endOfDay())) {
            return false;
        }

        return true;
    }

    public function publicUrl(): string
    {
        return route('public.business', ['slug' => $this->slug]);
    }
}
