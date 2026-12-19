<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BusinessOffer;
use App\Models\CustomerCard;
use App\Models\LoyaltyProgram;
use App\Models\MenuCategory;
use App\Models\Tenant;
use App\Services\QrCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DevDesignPreviewController extends Controller
{
    /**
     * @return array<string, array<string, string>>
     */
    public static function themes(): array
    {
        return [
            'bold_artisan' => [
                'name' => 'Bold Artisan',
                'tagline' => 'Burnt orange, dark chocolate & warm cream',
                'hero_bg' => '#C94A21',
                'hero_fg' => '#FAF3E8',
                'hero_muted' => 'rgba(250, 243, 232, 0.80)',
                'surface' => '#FAF3E8',
                'surface_alt' => '#F2E7D6',
                'ink' => '#231511',
                'muted' => '#6E554B',
                'accent' => '#E56D3E',
                'border' => 'rgba(35, 21, 17, 0.14)',
                'font' => 'fraunces',
                'photo' => 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=1000&q=85',
            ],
            'contemporary_coffee' => [
                'name' => 'Contemporary Coffee',
                'tagline' => 'Muted yellow, espresso brown & ivory',
                'hero_bg' => '#D6A438',
                'hero_fg' => '#241914',
                'hero_muted' => 'rgba(36, 25, 20, 0.78)',
                'surface' => '#FAF6EE',
                'surface_alt' => '#F0E9DA',
                'ink' => '#2A1F1A',
                'muted' => '#6F6056',
                'accent' => '#8B5A2B',
                'border' => 'rgba(42, 31, 26, 0.14)',
                'font' => 'playfair',
                'photo' => 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=1000&q=85',
            ],
            'boutique_luxury' => [
                'name' => 'Boutique Luxury',
                'tagline' => 'Deep burgundy, champagne & warm white',
                'hero_bg' => '#541B25',
                'hero_fg' => '#FCF9F4',
                'hero_muted' => 'rgba(252, 249, 244, 0.80)',
                'surface' => '#FCF9F4',
                'surface_alt' => '#F3ECE2',
                'ink' => '#2D1015',
                'muted' => '#765B60',
                'accent' => '#D6BE9B',
                'border' => 'rgba(84, 27, 37, 0.14)',
                'font' => 'cormorant',
                'photo' => 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?auto=format&fit=crop&w=1000&q=85',
            ],
            'modern_social' => [
                'name' => 'Modern Social',
                'tagline' => 'Cobalt blue, soft cream & charcoal',
                'hero_bg' => '#1C44C8',
                'hero_fg' => '#F7F3EA',
                'hero_muted' => 'rgba(247, 243, 234, 0.82)',
                'surface' => '#F7F3EA',
                'surface_alt' => '#ECE6D8',
                'ink' => '#1A1918',
                'muted' => '#5F5C56',
                'accent' => '#E6C260',
                'border' => 'rgba(26, 25, 24, 0.14)',
                'font' => 'bricolage',
                'photo' => 'https://images.unsplash.com/photo-1554118811-1e0d58224f24?auto=format&fit=crop&w=1000&q=85',
            ],
        ];
    }

    public function index(Request $request): View
    {
        abort_unless(app()->environment(['local', 'testing']), 404);

        $slug = (string) $request->query('slug', 'verve-roasters');
        $tenants = Tenant::orderBy('id')->get(['id', 'slug', 'name', 'category']);
        $tenant = Tenant::where('slug', $slug)->first() ?? Tenant::firstOrFail();

        $themes = self::themes();
        $activeTheme = (string) $request->query('theme', '');
        $activeScreen = (string) $request->query('screen', 'home');
        if (! in_array($activeScreen, ['home', 'menu', 'rewards', 'otp', 'wifi', 'feedback'], true)) {
            $activeScreen = 'home';
        }

        return view('dev.design-preview.index', compact('tenant', 'tenants', 'themes', 'activeTheme', 'activeScreen'));
    }

    public function frame(Request $request, string $variant): View
    {
        abort_unless(app()->environment(['local', 'testing']), 404);
        abort_unless(in_array($variant, ['v1', 'v2', 'v3', 'v4'], true), 404);

        $slug = (string) $request->query('slug', 'verve-roasters');
        $tenant = Tenant::where('slug', $slug)->first() ?? Tenant::firstOrFail();

        $defaultThemeForVariant = match ($variant) {
            'v1', 'v4' => 'bold_artisan',
            'v2' => 'boutique_luxury',
            'v3' => 'contemporary_coffee',
        };

        $themes = self::themes();
        $themeKey = (string) $request->query('theme', $defaultThemeForVariant);
        if (! isset($themes[$themeKey])) {
            $themeKey = $defaultThemeForVariant;
        }
        $theme = $themes[$themeKey];

        $branch = Branch::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->first();

        $program = LoyaltyProgram::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->first();

        $categories = MenuCategory::withoutGlobalScope('tenant')
            ->with(['items' => fn ($q) => $q->withoutGlobalScope('tenant')->where('is_available', true)->orderBy('sort_order')])
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $offers = BusinessOffer::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->get();

        // Use real Unsplash cover when present; allow studio photography preview when local headshot is set unless real_cover=1
        $dbCover = $tenant->cover_image_url;
        $useStudio = ! $request->boolean('real_cover') && (! $dbCover || str_starts_with($dbCover, '/storage/'));
        $heroPhoto = $useStudio ? $theme['photo'] : $dbCover;

        $socials = collect($tenant->socialLinksList())->pluck('url', 'platform')->all();
        // Ensure preview demonstrates social brand icons cleanly if tenant has partial socials only when demo mode
        if ($request->boolean('all_socials')) {
            $socials = array_merge([
                'instagram' => 'https://instagram.com/' . $tenant->slug,
                'facebook' => 'https://facebook.com/' . $tenant->slug,
                'whatsapp' => 'https://wa.me/919876543210',
                'youtube' => 'https://youtube.com/@' . $tenant->slug,
            ], $socials);
        }

        $fontClass = match ($theme['font']) {
            'fraunces' => 'font-dp-fraunces',
            'cormorant' => 'font-dp-cormorant',
            'bricolage' => 'font-dp-bricolage',
            default => 'font-dp-playfair',
        };

        $initialScreen = (string) $request->query('screen', 'home');
        if (! in_array($initialScreen, ['home', 'menu', 'rewards', 'otp', 'wifi', 'feedback'], true)) {
            $initialScreen = 'home';
        }
        $initialRewardsTab = $initialScreen === 'otp' ? 'otp' : 'card';
        $resolvedScreen = $initialScreen === 'otp' ? 'rewards' : $initialScreen;

        // Security rule: unauthenticated design previews NEVER expose real private customer cards or usable QR tokens.
        $previewCard = null;
        $cardQrUri = null;
        $qrSvc = app(QrCodeService::class);

        if ($program && Auth::check() && Auth::user()->isCustomer()) {
            $realCard = CustomerCard::withoutGlobalScope('tenant')
                ->with([
                    'customer',
                    'program',
                    'availableVouchers' => fn ($q) => $q->withoutGlobalScope('tenant'),
                ])
                ->where('tenant_id', $tenant->id)
                ->where('loyalty_program_id', $program->id)
                ->where('user_id', Auth::id())
                ->first();

            if ($realCard) {
                $previewCard = (object) [
                    'is_synthetic' => false,
                    'customer_name' => $realCard->customer?->name ?? Auth::user()->name,
                    'card_code' => $realCard->card_code,
                    'qr_token' => $realCard->qr_token,
                    'current_stamps' => $realCard->current_stamps,
                    'stamps_required' => $realCard->effectiveStampsRequired(),
                    'reward_title' => $program->reward_title,
                    'program_name' => $program->name,
                    'stamp_icon' => $program->stamp_icon ?: 'coffee',
                    'unlocked_count' => $realCard->availableVouchers->count(),
                ];
                $cardQrUri = $qrSvc->svgDataUri($realCard->qr_token);
            }
        }

        if ($program && ! $previewCard) {
            $syntheticToken = 'TAPLOOP-SAMPLE-PREVIEW-NOT-REDEEMABLE';
            $previewCard = (object) [
                'is_synthetic' => true,
                'customer_name' => 'Aarav Sharma',
                'card_code' => 'SAMPLE-0000',
                'qr_token' => $syntheticToken,
                'current_stamps' => min(6, max(1, $program->stamps_required - 2)),
                'stamps_required' => max(1, $program->stamps_required),
                'reward_title' => $program->reward_title,
                'program_name' => $program->name,
                'stamp_icon' => $program->stamp_icon ?: 'coffee',
                'unlocked_count' => 0,
            ];
            $cardQrUri = $qrSvc->svgDataUri($syntheticToken);
        }

        return view("dev.design-preview.{$variant}", [
            'variant' => $variant,
            'tenant' => $tenant,
            'branch' => $branch,
            'program' => $program,
            'previewCard' => $previewCard,
            'cardQrUri' => $cardQrUri,
            'initialScreen' => $resolvedScreen,
            'initialRewardsTab' => $initialRewardsTab,
            'categories' => $categories,
            'offers' => $offers,
            'themeKey' => $themeKey,
            'theme' => $theme,
            'fontClass' => $fontClass,
            'heroPhoto' => $heroPhoto,
            'socials' => $socials,
            'googleReviewUrl' => $tenant->google_review_url ?: 'https://g.page/r/' . $tenant->slug . '/review',
            'activeLang' => app()->getLocale(),
        ]);
    }
}
