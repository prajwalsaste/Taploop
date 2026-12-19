<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BusinessOffer;
use App\Models\CustomerCard;
use App\Models\Feedback;
use App\Models\HotelStay;
use App\Models\LoyaltyProgram;
use App\Models\MenuCategory;
use App\Models\MenuEngagementEvent;
use App\Models\MenuItem;
use App\Models\QrCode;
use App\Models\TagVisit;
use App\Models\Tenant;
use App\Services\QrCodeService;
use App\Services\TenantCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PublicExperienceController extends Controller
{
    public function tapTag(Request $request, string $token): View
    {
        $tag = QrCode::withoutGlobalScope('tenant')
            ->with(['loyaltyProgram.tenant', 'branch', 'tenant'])
            ->where('token', $token)
            ->where('is_active', true)
            ->first();

        abort_if(! $tag || ! $tag->tenant || ! $tag->tenant->isActive() || ! $tag->tenant->is_published, 404, 'Tag not found or inactive.');

        $tag->increment('scan_count');
        $tag->update(['last_scanned_at' => now()]);

        TagVisit::create([
            'tenant_id' => $tag->tenant_id,
            'qr_code_id' => $tag->id,
            'branch_id' => $tag->branch_id,
            'tag_type' => $tag->tag_type ?? 'qr',
            'visitor_ip' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'created_at' => now(),
        ]);

        return $this->renderExperience($request, $tag->tenant, $tag->branch, $tag, false);
    }

    public function showBusiness(Request $request, string $slug): View
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();

        $isDraftPreview = $request->query('preview') === 'draft'
            && Auth::check()
            && Auth::user()->role->canManageTenant()
            && Auth::user()->tenant_id === $tenant->id;

        abort_if(! $isDraftPreview && (! $tenant->isActive() || ! $tenant->is_published), 404, 'This business page is currently unpublished.');

        $branch = null;
        if ($request->query('branch')) {
            $branch = Branch::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenant->id)
                ->where('code', $request->query('branch'))
                ->first();
        }

        return $this->renderExperience($request, $tenant, $branch, null, $isDraftPreview);
    }

    public function trackMenuEvent(Request $request, string $slug): JsonResponse
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        $validated = $request->validate([
            'event_type' => ['required', 'in:menu_view,item_click'],
            'menu_item_id' => ['nullable', 'integer'],
        ]);

        $itemId = null;
        if (! empty($validated['menu_item_id'])) {
            $itemId = $tenant->menuItems()->withoutGlobalScope('tenant')->whereKey($validated['menu_item_id'])->value('id');
        }

        MenuEngagementEvent::create([
            'tenant_id' => $tenant->id,
            'menu_item_id' => $itemId,
            'event_type' => $validated['event_type'],
            'created_at' => now(),
        ]);

        return response()->json(['ok' => true]);
    }

    public function submitFeedback(Request $request, string $slug): RedirectResponse
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        abort_if(! $tenant->isActive(), 404);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1500'],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'branch_id' => ['nullable', 'integer'],
            'is_anonymous' => ['nullable', 'boolean'],
        ]);

        $isAnon = $request->boolean('is_anonymous');
        $branchId = null;
        if (! empty($validated['branch_id'])) {
            $branchId = Branch::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenant->id)
                ->where('id', $validated['branch_id'])
                ->value('id');
        }

        Feedback::create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branchId,
            'user_id' => Auth::check() && Auth::user()->isCustomer() ? Auth::id() : null,
            'customer_name' => $isAnon ? null : ($validated['customer_name'] ?? Auth::user()?->name),
            'customer_phone' => $isAnon ? null : ($validated['customer_phone'] ?? Auth::user()?->phone),
            'rating' => (int) $validated['rating'],
            'comment' => $validated['comment'] ?? null,
            'is_anonymous' => $isAnon,
            'status' => 'new',
        ]);

        return back()->with('success', 'Thank you! Your private feedback was shared directly with the team.');
    }

    private function renderExperience(Request $request, Tenant $tenant, ?Branch $branch, ?QrCode $tag, bool $isDraftPreview): View
    {
        $config = $tenant->experienceConfig(preferDraft: $isDraftPreview);
        $industryConfig = $tenant->industryConfig();

        $storefrontData = $isDraftPreview
            ? $this->loadStorefrontData($tenant)
            : $this->hydrateStorefrontPayload(app(TenantCacheService::class)->remember(
                $tenant->id,
                'public_storefront',
                60,
                fn () => $this->serializeStorefrontPayload($this->loadStorefrontData($tenant))
            ));

        $program = $tag?->loyaltyProgram ?? $storefrontData['program'];
        $categories = $storefrontData['categories'];
        $offers = $storefrontData['offers'];
        $branches = $storefrontData['branches'];

        if (! $isDraftPreview && $config['show_menu'] && $categories->isNotEmpty() && $request->query('track', '1') !== '0') {
            MenuEngagementEvent::create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch?->id,
                'event_type' => 'menu_view',
                'created_at' => now(),
            ]);
        }

        $customerCard = null;
        $cardQrUri = null;
        $voucherQrUris = [];
        if (Auth::check() && Auth::user()->isCustomer() && $program) {
            $customerCard = CustomerCard::withoutGlobalScope('tenant')
                ->with([
                    'availableVouchers' => fn ($q) => $q->withoutGlobalScope('tenant'),
                    'transactions' => fn ($q) => $q->withoutGlobalScope('tenant')->with('branch')->latest()->limit(8),
                ])
                ->where('tenant_id', $tenant->id)
                ->where('loyalty_program_id', $program->id)
                ->where('user_id', Auth::id())
                ->first();

            if ($customerCard) {
                $qrSvc = app(QrCodeService::class);
                $cardQrUri = $qrSvc->svgDataUri($customerCard->qr_token);
                foreach ($customerCard->availableVouchers as $v) {
                    $voucherQrUris[$v->id] = $qrSvc->svgDataUri($v->qr_token);
                }
            }
        }

        $verifiedStay = null;
        if ($tenant->isHotel()) {
            $stayToken = (string) $request->session()->get("hotel_stay.{$tenant->id}", '');
            if ($stayToken !== '') {
                $verifiedStay = HotelStay::withoutGlobalScope('tenant')
                    ->with('requests')
                    ->where('tenant_id', $tenant->id)
                    ->where('stay_token', $stayToken)
                    ->where('status', 'active')
                    ->first();
                if ($verifiedStay && ! $verifiedStay->isActiveStay()) {
                    $verifiedStay = null;
                    $request->session()->forget("hotel_stay.{$tenant->id}");
                }
            }
        }

        $joinToken = $tag?->token ?? $program?->enrollment_qr_token;

        return view('public.business', compact(
            'tenant',
            'branch',
            'tag',
            'config',
            'industryConfig',
            'program',
            'categories',
            'offers',
            'branches',
            'customerCard',
            'cardQrUri',
            'voucherQrUris',
            'verifiedStay',
            'joinToken',
            'isDraftPreview'
        ));
    }

    public function liveLoyalty(Request $request, string $slug): JsonResponse
    {
        $tenant = Tenant::where('slug', $slug)->firstOrFail();
        abort_unless($tenant->isActive(), 404);

        if (! Auth::check() || ! Auth::user()->isCustomer()) {
            return response()->json(['authenticated' => false]);
        }

        $program = LoyaltyProgram::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->first();

        if (! $program) {
            return response()->json(['authenticated' => true, 'card' => null]);
        }

        $card = CustomerCard::withoutGlobalScope('tenant')
            ->with([
                'program',
                'availableVouchers' => fn ($q) => $q->withoutGlobalScope('tenant'),
                'transactions' => fn ($q) => $q->withoutGlobalScope('tenant')->with('branch')->latest()->limit(5),
            ])
            ->where('tenant_id', $tenant->id)
            ->where('loyalty_program_id', $program->id)
            ->where('user_id', Auth::id())
            ->first();

        if (! $card) {
            return response()->json(['authenticated' => true, 'card' => null]);
        }

        $qrSvc = app(QrCodeService::class);

        return response()->json([
            'authenticated' => true,
            'card' => [
                'id' => $card->id,
                'card_code' => $card->card_code,
                'current_stamps' => $card->current_stamps,
                'stamps_required' => $card->effectiveStampsRequired(),
                'stamps_remaining' => $card->stampsRemaining(),
                'available_vouchers' => $card->availableVouchers->map(fn ($v) => [
                    'id' => $v->id,
                    'voucher_code' => $v->voucher_code,
                    'reward_title' => $v->reward_title,
                    'qr_uri' => $qrSvc->svgDataUri($v->qr_token),
                ])->values(),
                'transactions' => $card->transactions->map(fn ($tx) => [
                    'id' => $tx->id,
                    'note' => $tx->note ?: ucwords(str_replace('_', ' ', $tx->type)),
                    'stamps_delta' => $tx->stamps_delta,
                    'time_label' => $tx->created_at?->format('d M, h:i A'),
                ])->values(),
            ],
        ]);
    }

    private function loadStorefrontData(Tenant $tenant): array
    {
        $program = LoyaltyProgram::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->first();

        $categories = MenuCategory::withoutGlobalScope('tenant')
            ->with(['items' => fn ($q) => $q->withoutGlobalScope('tenant')->where('is_available', true)->orderBy('sort_order')->orderBy('id')])
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $offers = BusinessOffer::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', now()))
            ->latest()
            ->get();

        $branches = Branch::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->get();

        return compact('program', 'categories', 'offers', 'branches');
    }

    private function serializeStorefrontPayload(array $data): array
    {
        return [
            'program' => $data['program']?->getAttributes(),
            'categories' => $data['categories']->map(fn (MenuCategory $cat) => [
                'attrs' => $cat->getAttributes(),
                'items' => $cat->items->map(fn (MenuItem $item) => $item->getAttributes())->all(),
            ])->all(),
            'offers' => $data['offers']->map(fn (BusinessOffer $offer) => $offer->getAttributes())->all(),
            'branches' => $data['branches']->map(fn (Branch $branch) => $branch->getAttributes())->all(),
        ];
    }

    private function hydrateStorefrontPayload(array $payload): array
    {
        $program = ! empty($payload['program']) ? LoyaltyProgram::hydrate([$payload['program']])->first() : null;

        $categories = collect($payload['categories'] ?? [])->map(function (array $entry) {
            /** @var MenuCategory $cat */
            $cat = MenuCategory::hydrate([$entry['attrs']])->first();
            $cat->setRelation('items', MenuItem::hydrate($entry['items'] ?? []));

            return $cat;
        });

        $offers = BusinessOffer::hydrate($payload['offers'] ?? []);
        $branches = Branch::hydrate($payload['branches'] ?? []);

        return compact('program', 'categories', 'offers', 'branches');
    }
}
