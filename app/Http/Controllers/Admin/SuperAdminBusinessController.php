<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Controllers\SupportSessionController;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\CustomerCard;
use App\Models\Feedback;
use App\Models\LoyaltyProgram;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\OwnerInvitation;
use App\Models\QrCode;
use App\Models\RewardVoucher;
use App\Models\StampTransaction;
use App\Models\SubscriptionPlan;
use App\Models\TagVisit;
use App\Models\Tenant;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Services\OwnerInvitationService;
use App\Services\PlanFeatureService;
use App\Services\QrCodeService;
use App\Services\TenantCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SuperAdminBusinessController extends Controller
{
    public function index(Request $request): View
    {
        PlanFeatureService::ensureDefaultPlans();

        $search = trim((string) $request->query('search', ''));
        $category = (string) $request->query('category', '');
        $status = (string) $request->query('status', '');
        $plan = (string) $request->query('plan', '');

        $query = Tenant::query()
            ->with([
                'owner',
                'activeSubscription.plan',
                'qrCodes' => fn ($q) => $q->withoutGlobalScope('tenant')->where('is_active', true)->limit(1),
            ])
            ->withMax('auditLogs as last_activity_at', 'created_at')
            ->withCount([
                'branches',
                'qrCodes',
                'customerCards',
                'users as staff_count' => fn ($q) => $q->whereIn('role', [UserRole::BranchManager->value, UserRole::Staff->value]),
            ]);

        if ($status === 'archived') {
            $query->whereNotNull('archived_at');
        } elseif ($status !== 'all') {
            $query->whereNull('archived_at');
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('support_email', 'like', "%{$search}%")
                    ->orWhere('support_phone', 'like', "%{$search}%")
                    ->orWhereHas('owner', function ($oq) use ($search) {
                        $oq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($category !== '' && array_key_exists($category, Tenant::categories())) {
            $query->where('category', $category);
        }

        if ($status === 'active') {
            $query->where('is_approved', true)->where('status', 'active');
        } elseif ($status === 'trial') {
            $query->where(function ($sq) {
                $sq->where('status', 'trial')
                    ->orWhereHas('activeSubscription', fn ($asq) => $asq->where('status', 'trial'));
            });
        } elseif ($status === 'suspended') {
            $query->where('status', 'suspended');
        } elseif ($status === 'pending_approval') {
            $query->where('is_approved', false);
        }

        if ($plan !== '') {
            $query->where('plan', $plan);
        }

        $businesses = $query->latest()->paginate(15)->withQueryString();

        $summary = [
            'total_active' => Tenant::whereNull('archived_at')->where('is_approved', true)->whereIn('status', ['active', 'trial'])->count(),
            'pending_approval' => Tenant::whereNull('archived_at')->where('is_approved', false)->count(),
            'suspended' => Tenant::whereNull('archived_at')->where('status', 'suspended')->count(),
            'archived' => Tenant::whereNotNull('archived_at')->count(),
        ];

        $plans = SubscriptionPlan::orderBy('sort_order')->get();
        $categories = Tenant::categories();

        return view('admin.businesses.index', compact(
            'businesses',
            'summary',
            'plans',
            'categories',
            'search',
            'category',
            'status',
            'plan',
        ));
    }

    public function create(): View
    {
        PlanFeatureService::ensureDefaultPlans();

        $plans = SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get();
        if ($plans->isEmpty()) {
            $plans = SubscriptionPlan::orderBy('sort_order')->get();
        }

        $categories = Tenant::categories();
        $themePresets = Tenant::themePresets();
        $appBaseUrl = $this->resolveAppBaseUrl();

        $stockNfcTags = QrCode::withoutGlobalScope('tenant')
            ->with(['tenant', 'branch'])
            ->where('inventory_status', 'in_stock')
            ->latest()
            ->limit(50)
            ->get();

        return view('admin.businesses.create', compact(
            'plans',
            'categories',
            'themePresets',
            'appBaseUrl',
            'stockNfcTags',
        ));
    }

    public function checkOwnerEmail(Request $request): JsonResponse
    {
        $email = strtolower(trim((string) $request->query('email', '')));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'available' => false,
                'status' => 'invalid',
                'message' => 'Enter a valid email address.',
            ]);
        }

        $existing = User::with('tenant')->whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $existing) {
            return response()->json([
                'available' => true,
                'status' => 'available',
                'message' => 'Email is available. A 72-hour owner activation link will be issued so they can set their own password.',
            ]);
        }

        $context = $existing->tenant
            ? "{$existing->role->label()} at {$existing->tenant->name}"
            : $existing->role->label();

        return response()->json([
            'available' => false,
            'status' => 'conflict',
            'role_label' => $existing->role->label(),
            'tenant_name' => $existing->tenant?->name,
            'message' => "Already registered ({$context}). Use a unique email address to keep tenant access strictly isolated.",
        ]);
    }

    public function store(
        Request $request,
        PlanFeatureService $planService,
        OwnerInvitationService $invitationService
    ): RedirectResponse {
        PlanFeatureService::ensureDefaultPlans();

        $validated = $request->validate([
            'idempotency_key' => ['nullable', 'string', 'max:64'],

            // Step 1: Business Details
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'category' => ['required', Rule::in(array_keys(Tenant::categories()))],
            'slug' => ['nullable', 'string', 'max:160'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'support_phone' => ['nullable', 'string', 'max:40'],
            'support_email' => ['nullable', 'email', 'max:191'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pin_code' => ['nullable', 'string', 'max:12'],

            // Step 2: Owner & Branch
            'owner_name' => ['required', 'string', 'min:2', 'max:160'],
            'owner_phone' => ['nullable', 'string', 'max:40'],
            'owner_email' => ['required', 'email', 'max:191'],

            'branches' => ['nullable', 'array', 'max:25'],
            'branches.*.name' => ['required_with:branches', 'string', 'min:2', 'max:160'],
            'branches.*.code' => ['nullable', 'string', 'max:16'],
            'branches.*.address' => ['nullable', 'string', 'max:255'],
            'branches.*.city' => ['nullable', 'string', 'max:100'],
            'branches.*.state' => ['nullable', 'string', 'max:100'],
            'branches.*.pin_code' => ['nullable', 'string', 'max:12'],
            'branches.*.phone' => ['nullable', 'string', 'max:40'],
            'branches.*.opening_hours' => ['nullable', 'string', 'max:60'],
            'branches.*.closing_hours' => ['nullable', 'string', 'max:60'],

            // Step 4: Subscription Plan
            'subscription_plan_id' => ['required', 'exists:subscription_plans,id'],
            'subscription_mode' => ['nullable', 'in:trial,paid,complimentary'],
            'billing_cycle' => ['nullable', 'in:monthly,yearly'],
            'trial_days' => ['nullable', 'integer', 'min:1', 'max:90'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'auto_renew' => ['nullable', 'boolean'],
            'payment_gateway' => ['nullable', 'string', 'max:40'],
            'gateway_reference' => ['nullable', 'string', 'max:120'],
            'paid_amount_inr' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'subscription_notes' => ['nullable', 'string', 'max:255'],
            'workspace_status' => ['nullable', 'in:active,trial,pending_approval'],

            // Step 3: Business Branding
            'theme_preset' => ['nullable', 'in:espresso_artisan,boutique_luxury,contemporary_cafe,hotel_signature,artisan_coffee,modern_bistro,boutique_hotel,contemporary_luxe'],
            'typography' => ['nullable', 'in:playfair,cormorant,dm_sans'],
            'primary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'welcome_message' => ['nullable', 'string', 'max:255'],
            'logo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'cover_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'hotel_gallery_files' => ['nullable', 'array', 'max:10'],
            'hotel_gallery_files.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'google_review_url' => ['nullable', 'url', 'max:500'],
            'instagram' => ['nullable', 'url', 'max:300'],
            'facebook' => ['nullable', 'url', 'max:300'],
            'youtube' => ['nullable', 'url', 'max:300'],
            'whatsapp' => ['nullable', 'string', 'max:300'],
            'website' => ['nullable', 'url', 'max:300'],

            // Step 6: Customer Services
            'loyalty_program_name' => ['nullable', 'string', 'max:160'],
            'loyalty_reward_title' => ['nullable', 'string', 'max:160'],
            'loyalty_stamps_required' => ['nullable', 'integer', 'min:2', 'max:20'],
            'wifi_ssid' => ['nullable', 'string', 'max:100'],
            'wifi_password' => ['nullable', 'string', 'max:100'],
            'wifi_security' => ['nullable', 'in:WPA2,WPA3,Open'],
            'wifi_note' => ['nullable', 'string', 'max:255'],
            'hotel_breakfast_timings' => ['nullable', 'string', 'max:200'],
            'hotel_checkout_time' => ['nullable', 'string', 'max:200'],
            'hotel_reception_phone' => ['nullable', 'string', 'max:40'],

            // Step 7: QR & NFC
            'default_tag_type' => ['nullable', 'in:qr,nfc,hybrid'],
            'nfc_batch_code' => ['nullable', 'string', 'max:64'],
            'nfc_tag_uids' => ['nullable', 'string', 'max:1000'],
            'assign_stock_tag_ids' => ['nullable', 'array'],
            'assign_stock_tag_ids.*' => ['integer', 'exists:qr_codes,id'],
        ]);

        $idempotencyKey = ! empty($validated['idempotency_key']) ? trim($validated['idempotency_key']) : null;
        if ($idempotencyKey && ($existingIdempotent = Tenant::where('idempotency_key', $idempotencyKey)->first())) {
            return redirect()
                ->route('admin.businesses.show', ['tenant' => $existingIdempotent->id, 'tab' => 'overview'])
                ->with('success', "Business '{$existingIdempotent->name}' was already created (duplicate submission prevented).");
        }

        $plan = SubscriptionPlan::findOrFail($validated['subscription_plan_id']);
        $branchesInput = ! empty($validated['branches'])
            ? array_values($validated['branches'])
            : [['name' => $validated['name'] . ' Main Branch', 'city' => $validated['city'] ?? null, 'state' => $validated['state'] ?? null]];
        $domainErrors = [];

        if (count($branchesInput) > max(1, $plan->max_branches)) {
            $domainErrors['branches'] = "Plan '{$plan->name}' supports up to {$plan->max_branches} branch(es). Remove extra branches or choose a higher plan.";
        }

        $ownerEmail = strtolower(trim($validated['owner_email']));
        if ($existingUser = User::with('tenant')->whereRaw('LOWER(email) = ?', [$ownerEmail])->first()) {
            $context = $existingUser->tenant
                ? "{$existingUser->role->label()} at '{$existingUser->tenant->name}'"
                : $existingUser->role->label();

            $domainErrors['owner_email'] = "An account with {$ownerEmail} already exists ({$context}). Use a dedicated owner email to enforce tenant isolation.";
        }

        if (! empty($validated['slug'])) {
            $normalizedSlug = Str::slug($validated['slug']);
            if ($normalizedSlug === '' || Tenant::where('slug', $normalizedSlug)->exists()) {
                $domainErrors['slug'] = 'This business slug is already in use or invalid. Choose a unique URL slug.';
            }
        } else {
            $normalizedSlug = $this->resolveUniqueSlug($validated['name']);
        }

        $parsedNfcUids = collect(preg_split('/[\r\n,]+/', (string) ($validated['nfc_tag_uids'] ?? '')) ?: [])
            ->map(fn ($v) => strtoupper(trim($v)))
            ->filter()
            ->unique()
            ->values();

        foreach ($parsedNfcUids as $uid) {
            if (strlen($uid) > 64) {
                $domainErrors['nfc_tag_uids'] = "NFC UID '{$uid}' exceeds 64 characters.";
                break;
            }

            $collision = QrCode::withoutGlobalScope('tenant')
                ->where('tag_uid', $uid)
                ->where('inventory_status', '!=', 'in_stock')
                ->exists();

            if ($collision) {
                $domainErrors['nfc_tag_uids'] = "NFC UID '{$uid}' is already assigned to another active workspace.";
                break;
            }
        }

        if (! empty($domainErrors)) {
            throw ValidationException::withMessages($domainErrors);
        }

        $actor = $request->user();
        $subMode = $validated['subscription_mode'] ?? 'trial';
        $billingCycle = $validated['billing_cycle'] ?? 'monthly';
        $primaryColor = $validated['primary_color'] ?? '#123C32';
        $accentColor = $validated['accent_color'] ?? '#C58A43';
        $ownerPhone = $validated['owner_phone'] ?? ($validated['support_phone'] ?? null);

        $result = DB::transaction(function () use (
            $request,
            $validated,
            $plan,
            $branchesInput,
            $ownerEmail,
            $ownerPhone,
            $normalizedSlug,
            $parsedNfcUids,
            $planService,
            $invitationService,
            $actor,
            $idempotencyKey,
            $subMode,
            $billingCycle,
            $primaryColor,
            $accentColor
        ): array {
            $workspaceStatus = $validated['workspace_status'] ?? 'active';
            $isApproved = $workspaceStatus !== 'pending_approval';
            $tenantStatus = $subMode === 'trial' && $workspaceStatus === 'active'
                ? 'trial'
                : ($workspaceStatus === 'pending_approval' ? 'active' : $workspaceStatus);

            $isHotel = in_array($validated['category'], ['hotel', 'resort'], true);
            $tagline = ($validated['tagline'] ?? null) ?: ($isHotel
                ? 'Curated stay guide, dining menu, Wi-Fi & guest concierge.'
                : 'Collect stamps on every visit and unlock exclusive rewards.');

            $tenant = Tenant::create([
                'name' => $validated['name'],
                'slug' => $normalizedSlug,
                'category' => $validated['category'],
                'tagline' => $tagline,
                'description' => $validated['description'] ?? null,
                'primary_color' => $primaryColor,
                'accent_color' => $accentColor,
                'support_email' => ($validated['support_email'] ?? null) ?: $ownerEmail,
                'support_phone' => ($validated['support_phone'] ?? null) ?: $ownerPhone,
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'] ?? ($branchesInput[0]['city'] ?? null),
                'state' => $validated['state'] ?? ($branchesInput[0]['state'] ?? null),
                'pin_code' => $validated['pin_code'] ?? ($branchesInput[0]['pin_code'] ?? null),
                'billing_state' => $validated['state'] ?? ($branchesInput[0]['state'] ?? 'Maharashtra'),
                'google_review_url' => $validated['google_review_url'] ?? null,
                'wifi_ssid' => $validated['wifi_ssid'] ?? null,
                'wifi_password' => $validated['wifi_password'] ?? null,
                'wifi_security' => $validated['wifi_security'] ?? 'WPA2',
                'wifi_note' => $validated['wifi_note'] ?? null,
                'social_links' => array_filter([
                    'instagram' => $validated['instagram'] ?? null,
                    'facebook' => $validated['facebook'] ?? null,
                    'youtube' => $validated['youtube'] ?? null,
                    'whatsapp' => $validated['whatsapp'] ?? null,
                    'website' => $validated['website'] ?? null,
                ]),
                'plan' => $plan->slug,
                'status' => $tenantStatus,
                'is_approved' => $isApproved,
                'is_published' => $isApproved,
                'published_at' => $isApproved ? now() : null,
                'idempotency_key' => $idempotencyKey,
            ]);

            $mediaUpdates = [];
            if ($request->hasFile('logo_file')) {
                $mediaUpdates['logo_url'] = $this->storeTenantMedia($request->file('logo_file'), "tenants/{$tenant->id}/branding", 'logo');
            }
            if ($request->hasFile('cover_file')) {
                $mediaUpdates['cover_image_url'] = $this->storeTenantMedia($request->file('cover_file'), "tenants/{$tenant->id}/branding", 'cover');
            }
            if ($request->hasFile('hotel_gallery_files')) {
                $mediaUpdates['hotel_gallery'] = collect($request->file('hotel_gallery_files', []))
                    ->map(fn ($file) => $this->storeTenantMedia($file, "tenants/{$tenant->id}/gallery", 'gallery'))
                    ->take(10)
                    ->values()
                    ->all();
            }

            $experienceConfig = $this->buildExperiencePayload($request, $tenant);
            $industryConfig = $this->buildIndustryPayload($request, $tenant->category, $tenant->support_phone);

            $tenant->update(array_merge($mediaUpdates, [
                'experience_config' => $experienceConfig,
                'industry_config' => $industryConfig,
            ]));

            // Provision subscription
            $subStatus = $subMode === 'trial' ? 'trial' : 'active';
            $isComplimentary = $subMode === 'complimentary';
            $startsAt = ! empty($validated['starts_at']) ? Carbon::parse($validated['starts_at'])->startOfDay() : now();
            $endsAt = ! empty($validated['ends_at']) ? Carbon::parse($validated['ends_at'])->endOfDay() : null;

            $subscription = $planService->provisionPlan(
                tenant: $tenant,
                plan: $plan,
                billingCycle: $billingCycle,
                status: $subStatus,
                notes: $validated['subscription_notes'] ?? null,
                gateway: ($validated['payment_gateway'] ?? null) ?: ($isComplimentary ? 'complimentary' : 'manual_local'),
                gatewayReference: $validated['gateway_reference'] ?? null,
                trialDays: $validated['trial_days'] ?? null,
                startsAt: $startsAt,
                endsAt: $endsAt,
                isComplimentary: $isComplimentary,
                customAmountInr: isset($validated['paid_amount_inr']) ? (int) $validated['paid_amount_inr'] : null,
            );

            if ($request->boolean('auto_renew')) {
                $subscription->update(['auto_renew' => true]);
            }

            // Create branches
            $createdBranches = [];
            foreach ($branchesInput as $bInput) {
                $code = $this->resolveUniqueBranchCode($tenant->id, $bInput['name'], $bInput['code'] ?? null);
                $createdBranches[] = Branch::create([
                    'tenant_id' => $tenant->id,
                    'name' => $bInput['name'],
                    'code' => $code,
                    'address' => $bInput['address'] ?? $tenant->address,
                    'city' => $bInput['city'] ?? $tenant->city,
                    'state' => $bInput['state'] ?? $tenant->state,
                    'pin_code' => $bInput['pin_code'] ?? $tenant->pin_code,
                    'phone' => $bInput['phone'] ?? $tenant->support_phone,
                    'opening_hours' => $bInput['opening_hours'] ?? null,
                    'closing_hours' => $bInput['closing_hours'] ?? null,
                    'is_active' => true,
                ]);
            }

            $primaryBranch = $createdBranches[0];

            // Create Business Owner with cryptographically random placeholder password until invite accepted
            $owner = User::create([
                'tenant_id' => $tenant->id,
                'branch_id' => $primaryBranch->id,
                'name' => $validated['owner_name'],
                'email' => $ownerEmail,
                'phone' => $ownerPhone,
                'role' => UserRole::BusinessOwner,
                'password' => Hash::make(Str::random(40)),
                'is_active' => false,
                'email_verified_at' => null,
            ]);

            // Default loyalty program if enabled or non-hotel
            $loyaltyEnabled = $experienceConfig['show_loyalty'] || ! $isHotel;
            $program = null;
            if ($loyaltyEnabled) {
                $program = LoyaltyProgram::create([
                    'tenant_id' => $tenant->id,
                    'name' => ($validated['loyalty_program_name'] ?? null) ?: ($tenant->name . ' Rewards'),
                    'program_type' => $tenant->category === 'restaurant' ? 'purchase_stamps' : 'visit_stamps',
                    'description' => 'Collect stamps on every visit and unlock exclusive rewards.',
                    'reward_title' => ($validated['loyalty_reward_title'] ?? null) ?: ($isHotel ? 'Complimentary Late Check-out or Welcome Drink' : 'Complimentary Signature Item'),
                    'reward_description' => 'Redeemable at any ' . $tenant->name . ' location.',
                    'stamps_required' => (int) ($validated['loyalty_stamps_required'] ?? ($tenant->category === 'salon' ? 5 : 8)),
                    'card_theme' => 'obsidian',
                    'stamp_icon' => $tenant->category === 'salon' ? 'sparkles' : ($tenant->category === 'cafe' ? 'coffee' : 'star'),
                    'max_stamps_per_day' => 5,
                    'is_default' => true,
                    'is_active' => true,
                ]);
            }

            // Generate branch QR/NFC tags
            $tagType = $validated['default_tag_type'] ?? 'hybrid';
            $generatedTags = 0;

            if ($request->boolean('generate_branch_qrs', true)) {
                foreach ($createdBranches as $idx => $branch) {
                    QrCode::create([
                        'tenant_id' => $tenant->id,
                        'branch_id' => $branch->id,
                        'loyalty_program_id' => $program?->id,
                        'label' => $idx === 0 && $isHotel ? 'Room 101 Smart Tag' : ($branch->name . ' Smart Standee'),
                        'location_label' => $idx === 0 && $isHotel ? 'Room 101' : 'Front Counter',
                        'type' => 'branch_checkin',
                        'tag_type' => $tagType,
                        'batch_code' => $validated['nfc_batch_code'] ?? null,
                        'inventory_status' => 'assigned',
                        'is_active' => true,
                    ]);
                    $generatedTags++;
                }
            }

            // Assign selected in-stock NFC tags
            $stockTagIds = $validated['assign_stock_tag_ids'] ?? [];
            if (! empty($stockTagIds)) {
                $stockTags = QrCode::withoutGlobalScope('tenant')
                    ->whereIn('id', $stockTagIds)
                    ->where('inventory_status', 'in_stock')
                    ->lockForUpdate()
                    ->get();

                foreach ($stockTags as $tag) {
                    $tag->update([
                        'tenant_id' => $tenant->id,
                        'branch_id' => $primaryBranch->id,
                        'loyalty_program_id' => $program?->id,
                        'inventory_status' => 'assigned',
                        'is_active' => true,
                    ]);
                    $generatedTags++;
                }
            }

            // Provision or assign explicit NFC hardware UIDs
            foreach ($parsedNfcUids as $i => $uid) {
                $existingStock = QrCode::withoutGlobalScope('tenant')
                    ->where('tag_uid', $uid)
                    ->where('inventory_status', 'in_stock')
                    ->lockForUpdate()
                    ->first();

                if ($existingStock) {
                    $existingStock->update([
                        'tenant_id' => $tenant->id,
                        'branch_id' => $primaryBranch->id,
                        'loyalty_program_id' => $program?->id,
                        'inventory_status' => 'assigned',
                        'batch_code' => $validated['nfc_batch_code'] ?: $existingStock->batch_code,
                        'is_active' => true,
                    ]);
                } else {
                    QrCode::create([
                        'tenant_id' => $tenant->id,
                        'branch_id' => $primaryBranch->id,
                        'loyalty_program_id' => $program?->id,
                        'label' => $primaryBranch->name . ' NFC Tag #' . ($i + 1),
                        'location_label' => 'Counter / Table NFC #' . ($i + 1),
                        'type' => 'branch_checkin',
                        'tag_type' => 'nfc',
                        'tag_uid' => $uid,
                        'batch_code' => $validated['nfc_batch_code'] ?? null,
                        'inventory_status' => 'assigned',
                        'is_active' => true,
                    ]);
                }
                $generatedTags++;
            }

            $invite = $invitationService->issue($tenant, $owner, $actor);

            AuditLog::record(
                action: 'tenant.created_by_admin',
                description: "Onboarded business '{$tenant->name}' ({$tenant->category}) on '{$plan->name}' ({$subMode}) with " . count($createdBranches) . " branch(es) and {$generatedTags} QR/NFC tag(s).",
                tenantId: $tenant->id,
                userId: $actor->id,
                entityType: Tenant::class,
                entityId: $tenant->id,
                metadata: [
                    'plan_slug' => $plan->slug,
                    'subscription_mode' => $subMode,
                    'branches_count' => count($createdBranches),
                    'tags_count' => $generatedTags,
                    'owner_email' => $ownerEmail,
                ],
            );

            return [
                'tenant' => $tenant,
                'invite' => $invite,
            ];
        });

        app(TenantCacheService::class)->invalidateTenant($result['tenant']->id);

        $redirect = redirect()
            ->route('admin.businesses.show', ['tenant' => $result['tenant']->id, 'tab' => 'overview'])
            ->with('success', "Business '{$result['tenant']->name}' onboarded successfully.");

        if (! $result['invite']['email_sent']) {
            $redirect->with('flash_invitation_url', $result['invite']['url'])
                ->with('flash_invitation_email', $ownerEmail)
                ->with('flash_invitation_expires_at', $result['invite']['invitation']->expires_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A') . ' IST');
        } else {
            $redirect->with('flash_invitation_sent_to', $ownerEmail);
        }

        return $redirect;
    }

    public function show(Request $request, Tenant $tenant, QrCodeService $qrService): View
    {
        PlanFeatureService::ensureDefaultPlans();

        $allowedTabs = ['overview', 'branches', 'team', 'subscription', 'loyalty', 'menu', 'branding', 'qr', 'analytics', 'audit'];
        $tab = (string) $request->query('tab', 'overview');
        if (! in_array($tab, $allowedTabs, true)) {
            $tab = 'overview';
        }

        $owner = User::where('tenant_id', $tenant->id)
            ->where('role', UserRole::BusinessOwner->value)
            ->first();

        $branches = Branch::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->withCount(['staff', 'customerCards', 'stampTransactions'])
            ->latest()
            ->get();

        $teamMembers = User::with('branch')
            ->where('tenant_id', $tenant->id)
            ->whereIn('role', [UserRole::BusinessOwner->value, UserRole::BranchManager->value, UserRole::Staff->value])
            ->orderByRaw("CASE role WHEN 'business_owner' THEN 0 WHEN 'branch_manager' THEN 1 ELSE 2 END")
            ->latest()
            ->get();

        $invitations = OwnerInvitation::with('invitedBy')
            ->where('tenant_id', $tenant->id)
            ->latest()
            ->limit(10)
            ->get();

        $latestPendingInvite = $invitations->first(fn (OwnerInvitation $inv) => $inv->isPending());

        $subscriptions = TenantSubscription::withoutGlobalScope('tenant')
            ->with('plan')
            ->where('tenant_id', $tenant->id)
            ->latest()
            ->get();

        $activeSubscription = $subscriptions->first(fn (TenantSubscription $sub) => in_array($sub->status, ['active', 'trial'], true));
        $plans = SubscriptionPlan::orderBy('sort_order')->get();

        $loyaltyPrograms = LoyaltyProgram::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->withCount('customerCards')
            ->latest()
            ->get();

        $menuCategories = MenuCategory::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->with(['items' => fn ($q) => $q->withoutGlobalScope('tenant')->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        $qrTags = QrCode::withoutGlobalScope('tenant')
            ->with(['branch', 'loyaltyProgram'])
            ->where('tenant_id', $tenant->id)
            ->latest()
            ->get();

        $qrPreviews = [];
        $darkColor = $tenant->primary_color ?: '#183A32';
        foreach ($qrTags as $tag) {
            $qrPreviews[$tag->id] = $qrService->svgDataUri($tag->targetUrl(), $darkColor);
        }

        $stockNfcTags = QrCode::withoutGlobalScope('tenant')
            ->where('inventory_status', 'in_stock')
            ->latest()
            ->limit(30)
            ->get();

        $feedbacks = Feedback::withoutGlobalScope('tenant')
            ->with('branch')
            ->where('tenant_id', $tenant->id)
            ->latest()
            ->limit(25)
            ->get();

        $auditLogs = AuditLog::with('user')
            ->where('tenant_id', $tenant->id)
            ->latest()
            ->limit(40)
            ->get();

        $stats = [
            'branches_count' => $branches->count(),
            'staff_count' => $teamMembers->count(),
            'total_cards' => CustomerCard::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->count(),
            'stamps_awarded' => (int) StampTransaction::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('type', 'stamp')->sum('stamps_delta'),
            'rewards_redeemed' => RewardVoucher::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('status', 'redeemed')->count(),
            'total_scans' => (int) $qrTags->sum('scan_count'),
            'visits_7d' => TagVisit::where('tenant_id', $tenant->id)->where('created_at', '>=', now()->subDays(7))->count(),
            'menu_items_count' => MenuItem::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->count(),
            'feedback_count' => Feedback::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->count(),
            'avg_rating' => round((float) (Feedback::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->avg('rating') ?? 0), 1),
            'total_billed_inr' => (int) $subscriptions->sum('amount_inr'),
        ];

        $experienceConfig = $tenant->experienceConfig(preferDraft: false);
        $industryConfig = $tenant->industryConfig();
        $appBaseUrl = $this->resolveAppBaseUrl();

        return view('admin.businesses.show', compact(
            'tenant',
            'tab',
            'owner',
            'branches',
            'teamMembers',
            'invitations',
            'latestPendingInvite',
            'subscriptions',
            'activeSubscription',
            'plans',
            'loyaltyPrograms',
            'menuCategories',
            'qrTags',
            'qrPreviews',
            'stockNfcTags',
            'feedbacks',
            'auditLogs',
            'stats',
            'experienceConfig',
            'industryConfig',
            'appBaseUrl',
        ));
    }

    public function edit(Tenant $tenant): View
    {
        $categories = Tenant::categories();
        $themePresets = Tenant::themePresets();
        $experienceConfig = $tenant->experienceConfig(preferDraft: false);
        $industryConfig = $tenant->industryConfig();

        return view('admin.businesses.edit', compact(
            'tenant',
            'categories',
            'themePresets',
            'experienceConfig',
            'industryConfig',
        ));
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'category' => ['required', Rule::in(array_keys(Tenant::categories()))],
            'slug' => ['required', 'string', 'max:160', 'regex:/^[a-zA-Z0-9\-]+$/', Rule::unique('tenants', 'slug')->ignore($tenant->id)],
            'tagline' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'support_phone' => ['nullable', 'string', 'max:40'],
            'support_email' => ['nullable', 'email', 'max:191'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pin_code' => ['nullable', 'string', 'max:12'],
            'theme_preset' => ['nullable', 'in:espresso_artisan,boutique_luxury,contemporary_cafe,hotel_signature,artisan_coffee,modern_bistro,boutique_hotel,contemporary_luxe'],
            'typography' => ['nullable', 'in:playfair,cormorant,dm_sans'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'welcome_message' => ['nullable', 'string', 'max:255'],
            'logo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'cover_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'hotel_gallery_files' => ['nullable', 'array', 'max:10'],
            'hotel_gallery_files.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'google_review_url' => ['nullable', 'url', 'max:500'],
            'instagram' => ['nullable', 'url', 'max:300'],
            'facebook' => ['nullable', 'url', 'max:300'],
            'youtube' => ['nullable', 'url', 'max:300'],
            'whatsapp' => ['nullable', 'string', 'max:300'],
            'website' => ['nullable', 'url', 'max:300'],
            'wifi_ssid' => ['nullable', 'string', 'max:100'],
            'wifi_password' => ['nullable', 'string', 'max:100'],
            'wifi_security' => ['nullable', 'in:WPA2,WPA3,Open'],
            'wifi_note' => ['nullable', 'string', 'max:255'],
            'hotel_breakfast_timings' => ['nullable', 'string', 'max:200'],
            'hotel_checkout_time' => ['nullable', 'string', 'max:200'],
            'hotel_reception_phone' => ['nullable', 'string', 'max:40'],
        ]);

        $logoUrl = $this->replaceTenantMedia(
            $request->file('logo_file'),
            $tenant->logo_url,
            "tenants/{$tenant->id}/branding",
            'logo',
            $request->boolean('remove_logo_file'),
            $tenant->id,
        );

        $coverUrl = $this->replaceTenantMedia(
            $request->file('cover_file'),
            $tenant->cover_image_url,
            "tenants/{$tenant->id}/branding",
            'cover',
            $request->boolean('remove_cover_file'),
            $tenant->id,
        );

        $gallery = collect($tenant->hotel_gallery ?? []);
        if ($request->has('retain_gallery') || $request->hasFile('hotel_gallery_files')) {
            $retained = collect((array) $request->input('retain_gallery', []))->filter()->values();
            $removed = $gallery->diff($retained);
            $newPhotos = collect($request->file('hotel_gallery_files', []))
                ->map(fn ($file) => $this->storeTenantMedia($file, "tenants/{$tenant->id}/gallery", 'gallery'));
            $gallery = $retained->merge($newPhotos)->take(12)->values();

            foreach ($removed as $oldUrl) {
                app(\App\Services\MediaImageService::class)->deleteIfOwnedLocal((string) $oldUrl, $tenant->id);
            }
        }

        $normalizedSlug = Str::slug($validated['slug']) ?: $tenant->slug;
        $experienceConfig = $this->buildExperiencePayload($request, $tenant, $validated['category']);
        $industryConfig = $this->buildIndustryPayload($request, $validated['category'], $validated['support_phone'] ?? $tenant->support_phone, $tenant->industry_config ?? []);

        $tenant->update([
            'name' => $validated['name'],
            'slug' => $normalizedSlug,
            'category' => $validated['category'],
            'tagline' => $validated['tagline'] ?? $tenant->tagline,
            'description' => $validated['description'] ?? null,
            'logo_url' => $logoUrl,
            'cover_image_url' => $coverUrl,
            'hotel_gallery' => $gallery->all(),
            'primary_color' => $validated['primary_color'],
            'accent_color' => $validated['accent_color'],
            'support_email' => $validated['support_email'] ?? $tenant->support_email,
            'support_phone' => $validated['support_phone'] ?? $tenant->support_phone,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'state' => $validated['state'] ?? null,
            'pin_code' => $validated['pin_code'] ?? null,
            'billing_state' => $validated['state'] ?? $tenant->billing_state,
            'google_review_url' => $validated['google_review_url'] ?? null,
            'wifi_ssid' => $validated['wifi_ssid'] ?? null,
            'wifi_password' => $validated['wifi_password'] ?? null,
            'wifi_security' => $validated['wifi_security'] ?? 'WPA2',
            'wifi_note' => $validated['wifi_note'] ?? null,
            'social_links' => array_filter([
                'instagram' => $validated['instagram'] ?? null,
                'facebook' => $validated['facebook'] ?? null,
                'youtube' => $validated['youtube'] ?? null,
                'whatsapp' => $validated['whatsapp'] ?? null,
                'website' => $validated['website'] ?? null,
            ]),
            'experience_config' => $experienceConfig,
            'industry_config' => $industryConfig,
        ]);

        AuditLog::record(
            action: 'tenant.updated_by_admin',
            description: "Updated business profile, branding & services for '{$tenant->name}'.",
            tenantId: $tenant->id,
            userId: $request->user()->id,
            entityType: Tenant::class,
            entityId: $tenant->id,
        );

        app(TenantCacheService::class)->invalidateTenant($tenant->id);

        return redirect()
            ->route('admin.businesses.show', ['tenant' => $tenant->id, 'tab' => 'overview'])
            ->with('success', "Updated '{$tenant->name}'.");
    }

    public function updateStatus(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:activate,approve,suspend,publish,unpublish,archive,restore'],
        ]);

        $message = match ($validated['action']) {
            'activate' => (function () use ($tenant) {
                $tenant->update(['status' => 'active', 'is_approved' => true, 'is_published' => true, 'archived_at' => null, 'published_at' => $tenant->published_at ?? now()]);

                return "Activated '{$tenant->name}'.";
            })(),
            'approve' => (function () use ($tenant) {
                $tenant->update(['is_approved' => true, 'status' => $tenant->status === 'suspended' ? 'active' : $tenant->status, 'archived_at' => null]);

                return "Approved '{$tenant->name}'.";
            })(),
            'suspend' => (function () use ($tenant) {
                $tenant->update(['status' => 'suspended']);

                return "Suspended '{$tenant->name}'.";
            })(),
            'publish' => (function () use ($tenant) {
                $tenant->update(['is_published' => true, 'published_at' => $tenant->published_at ?? now()]);

                return "Published storefront for '{$tenant->name}'.";
            })(),
            'unpublish' => (function () use ($tenant) {
                $tenant->update(['is_published' => false]);

                return "Unpublished storefront for '{$tenant->name}'.";
            })(),
            'archive' => (function () use ($tenant) {
                $tenant->update([
                    'archived_at' => now(),
                    'status' => 'suspended',
                    'is_published' => false,
                ]);

                return "Safely archived '{$tenant->name}'. Customer & transaction records were preserved.";
            })(),
            'restore' => (function () use ($tenant) {
                $tenant->update([
                    'archived_at' => null,
                    'status' => 'active',
                    'is_approved' => true,
                ]);

                return "Restored '{$tenant->name}' from archive.";
            })(),
        };

        AuditLog::record(
            action: 'tenant.' . $validated['action'],
            description: $message,
            tenantId: $tenant->id,
            userId: $request->user()->id,
            entityType: Tenant::class,
            entityId: $tenant->id,
        );

        app(TenantCacheService::class)->invalidateTenant($tenant->id);

        return back()->with('success', $message);
    }

    public function storeBranch(Request $request, Tenant $tenant, PlanFeatureService $planService): RedirectResponse
    {
        if (! $planService->canAddBranch($tenant)) {
            return redirect()
                ->route('admin.businesses.show', [$tenant, 'tab' => 'branches'])
                ->with('error', 'Branch limit reached for current subscription plan. Upgrade plan on the Subscription tab first.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'code' => ['nullable', 'string', 'max:16'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pin_code' => ['nullable', 'string', 'max:12'],
            'phone' => ['nullable', 'string', 'max:40'],
            'opening_hours' => ['nullable', 'string', 'max:60'],
            'closing_hours' => ['nullable', 'string', 'max:60'],
        ]);

        $branch = Branch::create([
            'tenant_id' => $tenant->id,
            'name' => $validated['name'],
            'code' => $this->resolveUniqueBranchCode($tenant->id, $validated['name'], $validated['code'] ?? null),
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? $tenant->city,
            'state' => $validated['state'] ?? $tenant->state,
            'pin_code' => $validated['pin_code'] ?? $tenant->pin_code,
            'phone' => $validated['phone'] ?? $tenant->support_phone,
            'opening_hours' => $validated['opening_hours'] ?? null,
            'closing_hours' => $validated['closing_hours'] ?? null,
            'is_active' => true,
        ]);

        AuditLog::record(
            action: 'branch.created_by_admin',
            description: "Added branch '{$branch->name}' to '{$tenant->name}'.",
            tenantId: $tenant->id,
            userId: $request->user()->id,
            entityType: Branch::class,
            entityId: $branch->id,
        );

        app(TenantCacheService::class)->invalidateTenant($tenant->id);

        return redirect()
            ->route('admin.businesses.show', [$tenant, 'tab' => 'branches'])
            ->with('success', "Branch '{$branch->name}' added.");
    }

    public function toggleBranch(Request $request, Tenant $tenant, Branch $branch): RedirectResponse
    {
        abort_unless($branch->tenant_id === $tenant->id, 404);

        $branch->update(['is_active' => ! $branch->is_active]);

        AuditLog::record(
            action: 'branch.toggled_by_admin',
            description: ($branch->is_active ? 'Activated' : 'Paused') . " branch '{$branch->name}' for '{$tenant->name}'.",
            tenantId: $tenant->id,
            userId: $request->user()->id,
            entityType: Branch::class,
            entityId: $branch->id,
        );

        app(TenantCacheService::class)->invalidateTenant($tenant->id);

        return redirect()
            ->route('admin.businesses.show', [$tenant, 'tab' => 'branches'])
            ->with('success', "Branch '{$branch->name}' updated.");
    }

    public function updateSubscription(Request $request, Tenant $tenant, PlanFeatureService $planService): RedirectResponse
    {
        $validated = $request->validate([
            'subscription_plan_id' => ['required', 'exists:subscription_plans,id'],
            'subscription_mode' => ['required', 'in:trial,paid,complimentary'],
            'billing_cycle' => ['required', 'in:monthly,yearly'],
            'trial_days' => ['nullable', 'integer', 'min:1', 'max:90'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'auto_renew' => ['nullable', 'boolean'],
            'payment_gateway' => ['nullable', 'string', 'max:40'],
            'gateway_reference' => ['nullable', 'string', 'max:120'],
            'paid_amount_inr' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $plan = SubscriptionPlan::findOrFail($validated['subscription_plan_id']);
        $subStatus = $validated['subscription_mode'] === 'trial' ? 'trial' : 'active';
        $isComplimentary = $validated['subscription_mode'] === 'complimentary';

        $startsAt = ! empty($validated['starts_at']) ? Carbon::parse($validated['starts_at'])->startOfDay() : now();
        $endsAt = ! empty($validated['ends_at']) ? Carbon::parse($validated['ends_at'])->endOfDay() : null;

        $sub = $planService->provisionPlan(
            tenant: $tenant,
            plan: $plan,
            billingCycle: $validated['billing_cycle'],
            status: $subStatus,
            notes: $validated['notes'] ?? null,
            gateway: ($validated['payment_gateway'] ?? null) ?: ($isComplimentary ? 'complimentary' : 'manual_local'),
            gatewayReference: $validated['gateway_reference'] ?? null,
            trialDays: $validated['trial_days'] ?? null,
            startsAt: $startsAt,
            endsAt: $endsAt,
            isComplimentary: $isComplimentary,
            customAmountInr: isset($validated['paid_amount_inr']) ? (int) $validated['paid_amount_inr'] : null,
        );

        $sub->update(['auto_renew' => $request->boolean('auto_renew')]);

        if ($tenant->status === 'trial' && $subStatus === 'active') {
            $tenant->update(['status' => 'active']);
        }

        AuditLog::record(
            action: 'subscription.updated_by_admin',
            description: "Assigned '{$plan->name}' ({$validated['subscription_mode']}, {$validated['billing_cycle']}) for INR {$sub->amount_inr} on '{$tenant->name}'.",
            tenantId: $tenant->id,
            userId: $request->user()->id,
            entityType: TenantSubscription::class,
            entityId: $sub->id,
        );

        app(TenantCacheService::class)->invalidateTenant($tenant->id);

        return redirect()
            ->route('admin.businesses.show', [$tenant, 'tab' => 'subscription'])
            ->with('success', "Subscription updated to {$plan->name} ({$sub->status}).");
    }

    public function resendInvite(Request $request, Tenant $tenant, OwnerInvitationService $invitationService): RedirectResponse
    {
        $owner = $tenant->owner()->first();
        if (! $owner) {
            return redirect()
                ->route('admin.businesses.show', [$tenant, 'tab' => 'team'])
                ->with('error', 'No Business Owner user exists on this workspace.');
        }

        $invite = $invitationService->issue($tenant, $owner, $request->user());

        $redirect = redirect()
            ->route('admin.businesses.show', [$tenant, 'tab' => 'team'])
            ->with('success', 'Fresh 72-hour owner activation invitation generated.');

        if (! $invite['email_sent']) {
            $redirect->with('flash_invitation_url', $invite['url'])
                ->with('flash_invitation_email', $owner->email)
                ->with('flash_invitation_expires_at', $invite['invitation']->expires_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A') . ' IST');
        } else {
            $redirect->with('flash_invitation_sent_to', $owner->email);
        }

        return $redirect;
    }

    public function revokeInvites(Request $request, Tenant $tenant, OwnerInvitationService $invitationService): RedirectResponse
    {
        $count = $invitationService->revokePendingForTenant($tenant, $request->user());

        return redirect()
            ->route('admin.businesses.show', [$tenant, 'tab' => 'team'])
            ->with('success', $count > 0 ? "Revoked {$count} pending invitation(s)." : 'No pending invitations to revoke.');
    }

    public function storeTag(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer'],
            'label' => ['required', 'string', 'min:2', 'max:160'],
            'location_label' => ['nullable', 'string', 'max:120'],
            'type' => ['required', 'in:branch_checkin,enrollment'],
            'tag_type' => ['required', 'in:qr,nfc,hybrid'],
            'tag_uid' => ['nullable', 'string', 'max:64'],
            'batch_code' => ['nullable', 'string', 'max:64'],
        ]);

        $branchId = $validated['branch_id'] ?? null;
        if ($branchId) {
            $branchExists = Branch::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenant->id)
                ->whereKey($branchId)
                ->exists();
            abort_unless($branchExists, 404);
        }

        $tagUid = ! empty($validated['tag_uid']) ? strtoupper(trim($validated['tag_uid'])) : null;
        if ($tagUid) {
            $inStock = QrCode::withoutGlobalScope('tenant')
                ->where('tag_uid', $tagUid)
                ->first();

            if ($inStock && $inStock->inventory_status !== 'in_stock') {
                return redirect()
                    ->route('admin.businesses.show', [$tenant, 'tab' => 'qr'])
                    ->with('error', "NFC UID '{$tagUid}' is already assigned to another workspace.");
            }
        }

        $defaultProgram = LoyaltyProgram::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->first();

        $existingStock = $tagUid
            ? QrCode::withoutGlobalScope('tenant')->where('tag_uid', $tagUid)->where('inventory_status', 'in_stock')->first()
            : null;

        $payload = [
            'tenant_id' => $tenant->id,
            'branch_id' => $branchId,
            'loyalty_program_id' => $defaultProgram?->id,
            'label' => $validated['label'],
            'location_label' => $validated['location_label'] ?? null,
            'type' => $validated['type'],
            'tag_type' => $validated['tag_type'],
            'tag_uid' => $tagUid,
            'batch_code' => $validated['batch_code'] ?? null,
            'inventory_status' => 'assigned',
            'is_active' => true,
        ];

        if ($existingStock) {
            $existingStock->update($payload);
            $tag = $existingStock->fresh();
        } else {
            $tag = QrCode::create($payload);
        }

        AuditLog::record(
            action: 'qr.created_by_admin',
            description: "Generated QR/NFC tag '{$tag->label}' ({$tag->token}) for '{$tenant->name}'.",
            tenantId: $tenant->id,
            userId: $request->user()->id,
            entityType: QrCode::class,
            entityId: $tag->id,
        );

        return redirect()
            ->route('admin.businesses.show', [$tenant, 'tab' => 'qr'])
            ->with('success', "QR/NFC tag '{$tag->label}' created.");
    }

    public function toggleTag(Request $request, Tenant $tenant, QrCode $tag): RedirectResponse
    {
        abort_unless($tag->tenant_id === $tenant->id, 404);

        $tag->update([
            'is_active' => ! $tag->is_active,
            'inventory_status' => ! $tag->is_active ? 'assigned' : 'disabled',
        ]);

        AuditLog::record(
            action: 'qr.toggled_by_admin',
            description: ($tag->is_active ? 'Enabled' : 'Disabled') . " tag {$tag->token} on '{$tenant->name}'.",
            tenantId: $tenant->id,
            userId: $request->user()->id,
            entityType: QrCode::class,
            entityId: $tag->id,
        );

        return redirect()
            ->route('admin.businesses.show', [$tenant, 'tab' => 'qr'])
            ->with('success', "Tag '{$tag->label}' updated.");
    }

    public function downloadTag(Tenant $tenant, QrCode $tag, QrCodeService $qrService): Response
    {
        abort_unless($tag->tenant_id === $tenant->id, 404);

        $svg = $qrService->rawSvg($tag->targetUrl());
        $filename = Str::slug($tenant->slug . '-' . $tag->label) . '.svg';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function posterTag(Tenant $tenant, QrCode $tag, QrCodeService $qrService): View
    {
        abort_unless($tag->tenant_id === $tenant->id, 404);

        $tag->setRelation('tenant', $tenant);
        $tag->setRelation('branch', $tag->branch_id ? Branch::withoutGlobalScope('tenant')->find($tag->branch_id) : null);
        $tag->setRelation('loyaltyProgram', $tag->loyalty_program_id ? LoyaltyProgram::withoutGlobalScope('tenant')->find($tag->loyalty_program_id) : null);

        $qrSvgUri = $qrService->svgDataUri($tag->targetUrl(), $tenant->primary_color ?: '#0F1714');

        return view('merchant.qr-codes.poster', [
            'qrCode' => $tag,
            'qrSvgUri' => $qrSvgUri,
            'backUrl' => route('admin.businesses.show', ['tenant' => $tenant->id, 'tab' => 'qr']),
            'backLabel' => 'Back to ' . $tenant->name . ' QR & NFC',
        ]);
    }

    public function startSupportAccess(Request $request, Tenant $tenant): RedirectResponse
    {
        $admin = $request->user();

        abort_if(
            $request->session()->has(SupportSessionController::SESSION_IMPERSONATOR_ID),
            403,
            'Nested support sessions are not permitted.'
        );

        if ($tenant->isArchived()) {
            return back()->with('error', 'Cannot start a support session for an archived business. Restore it first.');
        }

        if (! $tenant->isActive()) {
            return back()->with('error', 'Approve and activate this workspace before entering a support session.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:8', 'max:255'],
        ]);

        $owner = $tenant->owner()->where('is_active', true)->first();
        if (! $owner) {
            return back()->with('error', 'No active Business Owner account exists yet. Have the owner accept their invitation or re-issue an invite first.');
        }

        AuditLog::record(
            action: 'support.session_started',
            description: "Super Admin {$admin->email} started audited support session for '{$tenant->name}'. Reason: {$validated['reason']}",
            tenantId: $tenant->id,
            userId: $admin->id,
            entityType: Tenant::class,
            entityId: $tenant->id,
            metadata: [
                'target_owner_id' => $owner->id,
                'reason' => $validated['reason'],
            ],
        );

        $request->session()->put([
            SupportSessionController::SESSION_IMPERSONATOR_ID => $admin->id,
            SupportSessionController::SESSION_IMPERSONATOR_NAME => $admin->name,
            SupportSessionController::SESSION_TENANT_ID => $tenant->id,
            SupportSessionController::SESSION_REASON => $validated['reason'],
            SupportSessionController::SESSION_STARTED_AT => now()->timezone('Asia/Kolkata')->format('d M Y, h:i A') . ' IST',
        ]);

        Auth::login($owner);
        $request->session()->regenerate();

        return redirect()
            ->route('merchant.dashboard')
            ->with('success', "Audited support session started for {$tenant->name}.");
    }

    private function resolveAppBaseUrl(): string
    {
        $base = rtrim((string) config('app.url'), '/');
        if ($base === '') {
            return rtrim(url('/'), '/');
        }
        if (! str_starts_with($base, 'http://') && ! str_starts_with($base, 'https://')) {
            return 'https://' . ltrim($base, '/');
        }

        return $base;
    }

    private function resolveUniqueSlug(string $businessName): string
    {
        $baseSlug = Str::slug($businessName) ?: 'business';
        $slug = $baseSlug;
        $counter = 1;

        while (Tenant::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function resolveUniqueBranchCode(int $tenantId, string $branchName, ?string $desiredCode = null): string
    {
        $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $desiredCode) ?? '');
        $code = $clean ?: strtoupper(Str::slug(substr($branchName, 0, 6), ''));
        if ($code === '') {
            $code = 'BR' . random_int(10, 99);
        }

        $candidate = substr($code, 0, 14);
        $suffix = 1;
        while (Branch::withoutGlobalScope('tenant')->where('tenant_id', $tenantId)->where('code', $candidate)->exists()) {
            $candidate = substr($code, 0, 11) . $suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function buildExperiencePayload(Request $request, Tenant $tenant, ?string $overrideCategory = null): array
    {
        $category = $overrideCategory ?? $tenant->category;
        $isHotel = in_array($category, ['hotel', 'resort'], true);
        $base = $tenant->experienceConfig(preferDraft: false);

        return array_merge($base, [
            'theme_preset' => $request->input('theme_preset', $base['theme_preset'] ?? 'artisan_coffee'),
            'typography' => $request->input('typography', $base['typography'] ?? 'playfair'),
            'welcome_message' => $request->input('welcome_message') ?: ($request->input('tagline') ?: $base['welcome_message']),
            'show_loyalty' => $request->boolean('show_loyalty'),
            'show_menu' => $request->boolean('show_menu'),
            'show_wifi' => $request->boolean('show_wifi'),
            'show_feedback' => $request->boolean('show_feedback'),
            'show_google_review' => $request->boolean('show_google_review'),
            'show_hotel_services' => $isHotel ? $request->boolean('show_hotel_services', true) : false,
            'show_offers' => $request->boolean('show_offers', true),
            'show_socials' => $request->boolean('show_socials', true),
        ]);
    }

    /**
     * @param  array<string, mixed>  $existing
     * @return array<string, mixed>
     */
    private function buildIndustryPayload(Request $request, string $category, ?string $supportPhone, array $existing = []): array
    {
        if (in_array($category, ['hotel', 'resort'], true)) {
            return array_merge([
                'breakfast_timings' => '7:00 AM – 10:30 AM',
                'checkout_time' => '11:00 AM',
                'reception_phone' => $supportPhone ?: '',
                'housekeeping_enabled' => true,
                'room_service_enabled' => true,
                'maintenance_enabled' => true,
            ], $existing, array_filter([
                'breakfast_timings' => $request->input('hotel_breakfast_timings'),
                'checkout_time' => $request->input('hotel_checkout_time'),
                'reception_phone' => $request->input('hotel_reception_phone'),
            ], fn ($v) => $v !== null && $v !== ''), [
                'housekeeping_enabled' => $request->boolean('hotel_housekeeping', true),
                'room_service_enabled' => $request->boolean('hotel_room_service', true),
                'maintenance_enabled' => $request->boolean('hotel_maintenance', true),
            ]);
        }

        return $existing ?: ['service_hours' => '8:00 AM – 9:30 PM Daily'];
    }
}
