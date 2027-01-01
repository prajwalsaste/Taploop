<?php

namespace App\Http\Controllers\Customer;

use App\Enums\UserRole;
use App\Exceptions\OtpException;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CustomerCard;
use App\Models\LoyaltyProgram;
use App\Models\RewardVoucher;
use App\Models\Tenant;
use App\Models\User;
use App\Services\LoyaltyEngineService;
use App\Services\NotificationService;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomerAuthController extends Controller
{
    public function __construct(
        private readonly OtpService $otpService,
        private readonly LoyaltyEngineService $loyaltyEngine,
        private readonly NotificationService $notifications,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isCustomer()) {
            return redirect()->route('wallet.index');
        }

        $joinToken = $request->query('join');

        return view('customer.auth', compact('joinToken'));
    }

    public function sendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:191'],
            'purpose' => ['nullable', 'in:login,register,recovery'],
            'tenant_slug' => ['nullable', 'string', 'max:120'],
            'is_resend' => ['nullable', 'boolean'],
        ]);

        $tenant = ! empty($validated['tenant_slug'])
            ? Tenant::where('slug', $validated['tenant_slug'])->first()
            : null;

        try {
            $result = $this->otpService->issue(
                rawEmail: $validated['email'],
                purpose: $validated['purpose'] ?? 'login',
                ip: $request->ip(),
                tenantId: $tenant?->id,
                isResend: (bool) ($validated['is_resend'] ?? false),
                venueName: $tenant?->name,
            );

            return response()->json($result);
        } catch (OtpException $e) {
            return response()->json([
                'ok' => false,
                'code' => $e->errorCode,
                'retry_after' => $e->retryAfter,
                'message' => $e->getMessage(),
            ], $e->status);
        } catch (\RuntimeException $e) {
            return response()->json([
                'ok' => false,
                'code' => 'provider_error',
                'message' => $e->getMessage(),
            ], 502);
        }
    }

    public function verifyOtp(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:191'],
            'code' => ['required', 'string', 'size:6'],
            'purpose' => ['nullable', 'in:login,register,recovery'],
            'name' => ['nullable', 'string', 'min:2', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'birthday' => ['nullable', 'date', 'before:today'],
            'marketing_consent' => ['nullable', 'boolean'],
            'join_token' => ['nullable', 'string', 'max:64'],
            'tenant_slug' => ['nullable', 'string', 'max:120'],
        ]);

        $purpose = $validated['purpose'] ?? 'login';

        try {
            $verification = $this->otpService->verifyWithResult($validated['email'], $validated['code'], $purpose);
        } catch (OtpException $e) {
            return $this->verificationError($request, $e->getMessage(), 'code', $e->status);
        } catch (\RuntimeException $e) {
            return $this->verificationError($request, $e->getMessage(), 'code', 502);
        }

        if (! $verification['ok']) {
            return $this->verificationError($request, $verification['message'], 'code', 422);
        }

        $email = $this->otpService->normalizeEmail($validated['email']);
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        $isNewMember = false;

        if (! $user) {
            if (empty($validated['name'])) {
                return $this->verificationError(
                    $request,
                    'Please enter your name to create your digital loyalty membership.',
                    'name',
                    422
                );
            }

            $consent = $request->boolean('marketing_consent');

            $user = User::create([
                'tenant_id' => null,
                'name' => trim($validated['name']),
                'email' => $email,
                'phone' => ! empty($validated['phone']) ? trim($validated['phone']) : null,
                'birthday' => $validated['birthday'] ?? null,
                'marketing_consent' => $consent,
                'marketing_consent_at' => $consent ? now() : null,
                'role' => UserRole::Customer,
                'password' => Hash::make(Str::random(32)),
                'is_active' => true,
                'email_verified_at' => now(),
                'last_login_at' => now(),
            ]);

            $isNewMember = true;
        } else {
            if (! $user->isCustomer()) {
                return $this->verificationError($request, 'This email belongs to a business or staff account. Use standard login.', 'email', 403);
            }

            if (! $user->is_active) {
                return $this->verificationError($request, 'This customer account is inactive.', 'email', 403);
            }

            $consentUpdate = [];
            if ($request->has('marketing_consent')) {
                $consent = $request->boolean('marketing_consent');
                $consentUpdate = [
                    'marketing_consent' => $consent,
                    'marketing_consent_at' => $consent ? ($user->marketing_consent_at ?? now()) : null,
                ];
            }

            $user->update(array_merge([
                'email_verified_at' => $user->email_verified_at ?? now(),
                'last_login_at' => now(),
                'birthday' => $validated['birthday'] ?? $user->birthday,
            ], $consentUpdate));
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        $this->notifications->notifyCustomerVerified($user);

        AuditLog::record(
            action: $isNewMember ? 'customer.email_otp_registered' : 'customer.email_otp_login',
            description: $isNewMember ? "Customer {$user->name} verified & registered via Email OTP" : "Customer {$user->name} signed in via Email OTP",
            userId: $user->id,
            entityType: User::class,
            entityId: $user->id,
        );

        if (! empty($validated['join_token'])) {
            $program = LoyaltyProgram::withoutGlobalScope('tenant')
                ->where('enrollment_qr_token', $validated['join_token'])
                ->first();
            if ($program && $program->is_active && $program->tenant?->isActive()) {
                $wasExistingCard = $user->customerCards()
                    ->withoutGlobalScope('tenant')
                    ->where('loyalty_program_id', $program->id)
                    ->exists();

                $card = $this->loyaltyEngine->enrollCustomer($user, $program);
                if (! $wasExistingCard) {
                    $this->notifications->notifyMembershipCreated($user, $card);
                }

                $redirectUrl = ! empty($validated['tenant_slug'])
                    ? route('public.business', ['slug' => $validated['tenant_slug'], 'screen' => 'rewards']) . '#rewards'
                    : route('wallet.cards.show', $card);

                $successMsg = $wasExistingCard
                    ? 'Email verified! Your existing loyalty card and stamp balance are ready.'
                    : 'Email verified & loyalty card activated!';

                if ($request->expectsJson()) {
                    return response()->json([
                        'ok' => true,
                        'message' => $successMsg,
                        'redirect_url' => $redirectUrl,
                    ]);
                }

                return redirect($redirectUrl)->with('success', $successMsg);
            }
        }

        $redirectUrl = ! empty($validated['tenant_slug'])
            ? route('public.business', ['slug' => $validated['tenant_slug'], 'screen' => 'rewards']) . '#rewards'
            : route('wallet.index');

        $successMsg = 'Signed in to your TapLoop Loyalty Wallet!';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $successMsg,
                'redirect_url' => $redirectUrl,
            ]);
        }

        return redirect($redirectUrl)->with('success', $successMsg);
    }

    /**
     * Securely migrate a legacy phone-only customer's loyalty cards after current customer email is verified.
     * Requires BOTH exact legacy mobile number AND exact secret card code (TL-XXXX-XXXX) to prove ownership.
     */
    public function migrateMobilePass(Request $request): RedirectResponse
    {
        $currentUser = $request->user();
        abort_unless($currentUser && $currentUser->isCustomer() && $currentUser->email_verified_at !== null, 403);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:8', 'max:30'],
            'card_code' => ['required', 'string', 'min:6', 'max:32'],
        ]);

        $rawPhone = trim($validated['phone']);
        $digits10 = substr(preg_replace('/\D+/', '', $rawPhone) ?? '', -10);
        $cleanCardCode = strtoupper(trim($validated['card_code']));

        if (strlen($digits10) < 8) {
            return back()->withErrors(['phone' => 'Please enter the full registered mobile number.']);
        }

        $migratedCount = 0;

        $error = DB::transaction(function () use ($currentUser, $digits10, $rawPhone, $cleanCardCode, &$migratedCount): ?string {
            $card = CustomerCard::withoutGlobalScope('tenant')
                ->whereRaw('UPPER(card_code) = ?', [$cleanCardCode])
                ->lockForUpdate()
                ->first();

            if (! $card) {
                return 'Mobile number and card code did not match an unmigrated mobile loyalty pass.';
            }

            $legacyUser = User::whereKey($card->user_id)->lockForUpdate()->first();
            if (! $legacyUser
                || $legacyUser->id === $currentUser->id
                || ! $legacyUser->isCustomer()
                || ! $legacyUser->is_active
            ) {
                return 'Mobile number and card code did not match an unmigrated mobile loyalty pass.';
            }

            // Never steal an account that already has a real verified non-placeholder email
            $legacyIsPlaceholder = str_ends_with(strtolower((string) $legacyUser->email), '@wallet.taploop.local')
                || empty($legacyUser->email_verified_at);

            if (! $legacyIsPlaceholder) {
                return 'This loyalty pass is already secured with an email address. Sign in with that email OTP instead.';
            }

            $legacyDigits = substr(preg_replace('/\D+/', '', (string) $legacyUser->phone) ?? '', -10);
            if ($legacyDigits !== $digits10 && trim((string) $legacyUser->phone) !== $rawPhone) {
                return 'Mobile number and card code did not match an unmigrated mobile loyalty pass.';
            }

            $legacyCards = CustomerCard::withoutGlobalScope('tenant')
                ->where('user_id', $legacyUser->id)
                ->lockForUpdate()
                ->get();

            foreach ($legacyCards as $legacyCard) {
                $existingSameProgram = CustomerCard::withoutGlobalScope('tenant')
                    ->where('loyalty_program_id', $legacyCard->loyalty_program_id)
                    ->where('user_id', $currentUser->id)
                    ->lockForUpdate()
                    ->first();

                if ($existingSameProgram) {
                    // Merge stamps/vouchers safely when current user already opened a blank card
                    $existingSameProgram->update([
                        'current_stamps' => $existingSameProgram->current_stamps + $legacyCard->current_stamps,
                        'lifetime_stamps' => $existingSameProgram->lifetime_stamps + $legacyCard->lifetime_stamps,
                        'points_balance' => $existingSameProgram->points_balance + $legacyCard->points_balance,
                        'rewards_earned' => $existingSameProgram->rewards_earned + $legacyCard->rewards_earned,
                        'rewards_redeemed' => $existingSameProgram->rewards_redeemed + $legacyCard->rewards_redeemed,
                    ]);
                    RewardVoucher::withoutGlobalScope('tenant')
                        ->where('customer_card_id', $legacyCard->id)
                        ->update(['user_id' => $currentUser->id, 'customer_card_id' => $existingSameProgram->id]);
                    $legacyCard->transactions()->update(['customer_card_id' => $existingSameProgram->id]);
                    $legacyCard->delete();
                } else {
                    $legacyCard->update(['user_id' => $currentUser->id]);
                    RewardVoucher::withoutGlobalScope('tenant')
                        ->where('customer_card_id', $legacyCard->id)
                        ->update(['user_id' => $currentUser->id]);
                }

                $migratedCount++;
            }

            if (empty($currentUser->phone) && ! empty($legacyUser->phone)) {
                $currentUser->update([
                    'phone' => $legacyUser->phone,
                    'mobile_verified_at' => $legacyUser->mobile_verified_at,
                ]);
            }

            $legacyUser->update([
                'is_active' => false,
                'email' => 'migrated+' . $legacyUser->id . '@wallet.taploop.local',
                'phone' => null,
            ]);

            AuditLog::record(
                action: 'customer.mobile_pass_migrated',
                description: "Migrated {$migratedCount} loyalty pass(es) from legacy mobile account #{$legacyUser->id} to email-verified user #{$currentUser->id}",
                userId: $currentUser->id,
                entityType: User::class,
                entityId: $currentUser->id,
            );

            return null;
        });

        if ($error !== null) {
            return back()->withErrors(['card_code' => $error]);
        }

        return back()->with('success', "Verified and recovered {$migratedCount} loyalty pass(es) into your email wallet!");
    }

    private function verificationError(Request $request, string $message, string $field = 'code', int $status = 422): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => false,
                'field' => $field,
                'message' => $message,
            ], $status);
        }

        return back()->withInput()->withErrors([$field => $message]);
    }
}
