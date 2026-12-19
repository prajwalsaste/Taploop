<?php

namespace App\Http\Controllers\Customer;

use App\Enums\UserRole;
use App\Exceptions\OtpException;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LoyaltyProgram;
use App\Models\Tenant;
use App\Models\User;
use App\Services\LoyaltyEngineService;
use App\Services\NotificationService;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
            'phone' => ['required', 'string', 'min:8', 'max:30'],
            'purpose' => ['nullable', 'in:login,register,recovery'],
            'tenant_slug' => ['nullable', 'string', 'max:120'],
            'is_resend' => ['nullable', 'boolean'],
        ]);

        $tenantId = null;
        if (! empty($validated['tenant_slug'])) {
            $tenantId = Tenant::where('slug', $validated['tenant_slug'])->value('id');
        }

        try {
            $result = $this->otpService->issue(
                $validated['phone'],
                $validated['purpose'] ?? 'login',
                $request->ip(),
                $tenantId,
                (bool) ($validated['is_resend'] ?? false),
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
            'phone' => ['required', 'string', 'min:8', 'max:30'],
            'code' => ['required', 'string', 'size:6'],
            'purpose' => ['nullable', 'in:login,register,recovery'],
            'name' => ['nullable', 'string', 'min:2', 'max:160'],
            'email' => ['nullable', 'email', 'max:191'],
            'birthday' => ['nullable', 'date', 'before:today'],
            'marketing_consent' => ['nullable', 'boolean'],
            'join_token' => ['nullable', 'string', 'max:64'],
            'tenant_slug' => ['nullable', 'string', 'max:120'],
        ]);

        $purpose = $validated['purpose'] ?? 'login';

        try {
            $verification = $this->otpService->verifyWithResult($validated['phone'], $validated['code'], $purpose);
        } catch (OtpException $e) {
            return $this->verificationError($request, $e->getMessage(), 'code', $e->status);
        } catch (\RuntimeException $e) {
            return $this->verificationError($request, $e->getMessage(), 'code', 502);
        }

        if (! $verification['ok']) {
            return $this->verificationError($request, $verification['message'], 'code', 422);
        }

        $normalizedPhone = $this->otpService->normalizePhone($validated['phone']);

        $user = User::where('phone', $normalizedPhone)
            ->orWhere('phone', $validated['phone'])
            ->first();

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

            $email = ! empty($validated['email'])
                ? strtolower(trim($validated['email']))
                : ('member+' . Str::lower(Str::random(10)) . '@wallet.taploop.local');
            if (User::where('email', $email)->exists()) {
                return $this->verificationError($request, 'This email is already linked to another account.', 'email', 422);
            }

            $consent = $request->boolean('marketing_consent');

            $user = User::create([
                'tenant_id' => null,
                'name' => trim($validated['name']),
                'phone' => $normalizedPhone,
                'email' => $email,
                'birthday' => $validated['birthday'] ?? null,
                'marketing_consent' => $consent,
                'marketing_consent_at' => $consent ? now() : null,
                'role' => UserRole::Customer,
                'password' => Hash::make(Str::random(24)),
                'is_active' => true,
                'mobile_verified_at' => now(),
                'last_login_at' => now(),
            ]);

            $isNewMember = true;
        } else {
            if (! $user->isCustomer()) {
                return $this->verificationError($request, 'This mobile number belongs to a staff or merchant account. Use standard email sign-in.', 'phone', 403);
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
                'phone' => $normalizedPhone,
                'mobile_verified_at' => $user->mobile_verified_at ?? now(),
                'last_login_at' => now(),
                'birthday' => $validated['birthday'] ?? $user->birthday,
            ], $consentUpdate));
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        $this->notifications->notifyCustomerVerified($user);

        AuditLog::record(
            action: $isNewMember ? 'customer.otp_registered' : 'customer.otp_recovered',
            description: $isNewMember ? "Customer {$user->name} verified and registered via OTP" : "Customer {$user->name} signed in via OTP",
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
                    ? 'Mobile verified! Your existing loyalty card and balance have been recovered.'
                    : 'Mobile verified & loyalty card activated!';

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
