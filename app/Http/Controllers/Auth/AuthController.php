<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\LoyaltyProgram;
use App\Models\PlatformSetting;
use App\Models\QrCode;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\TapLoopNotification;
use App\Services\PlanFeatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect(Auth::user()->dashboardUrl());
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Invalid email address or password.']);
        }

        $user = Auth::user();

        if (app()->isProduction() && in_array(strtolower($user->email), config('taploop.demo_emails', []), true)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'Seeded demo accounts are disabled in production.']);
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'Your account has been deactivated.']);
        }

        if ($user->role->isTenantOperator() && (! $user->tenant || ! $user->tenant->isActive())) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'This business workspace is currently suspended.']);
        }

        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);

        return redirect()->intended($user->dashboardUrl());
    }

    public function showBusinessRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect(Auth::user()->dashboardUrl());
        }

        return view('auth.register-business');
    }

    public function registerBusiness(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'min:2', 'max:160'],
            'category' => ['required', 'in:cafe,restaurant,hotel,resort,bakery,ice_cream,salon,retail,other'],
            'branch_name' => ['required', 'string', 'min:2', 'max:160'],
            'city' => ['nullable', 'string', 'max:100'],
            'owner_name' => ['required', 'string', 'min:2', 'max:160'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $baseSlug = Str::slug($validated['business_name']) ?: 'business';
            $slug = $baseSlug;
            $counter = 1;
            while (Tenant::where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }

            $autoApprove = PlatformSetting::getValue('auto_approve_businesses', '1') === '1';

            $tenant = Tenant::create([
                'name' => $validated['business_name'],
                'slug' => $slug,
                'category' => $validated['category'],
                'tagline' => 'Collect stamps on every visit and unlock exclusive rewards.',
                'primary_color' => '#183A32',
                'accent_color' => '#A88B63',
                'support_email' => $validated['email'],
                'support_phone' => $validated['phone'] ?? null,
                'plan' => 'growth',
                'status' => 'active',
                'is_approved' => $autoApprove,
                'is_published' => true,
                'published_at' => now(),
                'trial_ends_at' => now()->addDays(14),
            ]);

            if ($growthPlan = SubscriptionPlan::where('slug', 'growth')->first()) {
                app(PlanFeatureService::class)->provisionPlan($tenant, $growthPlan, 'monthly', 'trial', '14-day Growth trial');
            }

            $branch = Branch::create([
                'tenant_id' => $tenant->id,
                'name' => $validated['branch_name'],
                'code' => strtoupper(Str::slug(substr($validated['branch_name'], 0, 6), '')) ?: 'MAIN',
                'city' => $validated['city'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'is_active' => true,
            ]);

            $owner = User::create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'name' => $validated['owner_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'role' => UserRole::BusinessOwner,
                'password' => Hash::make($validated['password']),
                'is_active' => true,
                'email_verified_at' => null,
                'last_login_at' => now(),
            ]);

            $program = LoyaltyProgram::create([
                'tenant_id' => $tenant->id,
                'name' => $validated['business_name'] . ' Rewards',
                'program_type' => $validated['category'] === 'restaurant' ? 'purchase_stamps' : 'visit_stamps',
                'description' => 'Collect stamps with every visit and enjoy a reward on the house.',
                'reward_title' => in_array($validated['category'], ['hotel', 'resort'], true) ? 'Complimentary Late Check-out or Welcome Drink' : 'Complimentary Signature Item',
                'reward_description' => 'Redeemable at any ' . $validated['business_name'] . ' counter.',
                'stamps_required' => $validated['category'] === 'salon' ? 5 : 8,
                'card_theme' => 'obsidian',
                'stamp_icon' => $validated['category'] === 'salon' ? 'sparkles' : ($validated['category'] === 'cafe' ? 'coffee' : 'star'),
                'max_stamps_per_day' => 5,
                'is_default' => true,
                'is_active' => true,
            ]);

            QrCode::create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'loyalty_program_id' => $program->id,
                'label' => in_array($validated['category'], ['hotel', 'resort'], true) ? 'Room 101 Smart Tag' : ($branch->name . ' Counter Standee'),
                'location_label' => in_array($validated['category'], ['hotel', 'resort'], true) ? 'Room 101' : 'Front Counter',
                'type' => 'branch_checkin',
                'tag_type' => 'hybrid',
                'is_active' => true,
            ]);

            AuditLog::record(
                action: 'tenant.registered',
                description: "New business '{$tenant->name}' registered by {$owner->name}",
                tenantId: $tenant->id,
                userId: $owner->id,
                entityType: Tenant::class,
                entityId: $tenant->id,
            );

            return $owner;
        });

        Auth::login($user);
        $request->session()->regenerate();

        $this->sendBusinessVerificationLink($user);

        return redirect()->route('merchant.setup')->with('success', 'Welcome to TapLoop! Complete your brand and loyalty card setup.');
    }

    public function verifyEmail(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);
        abort_unless(hash_equals($hash, sha1((string) $user->getEmailForVerification())), 403);

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return redirect($user->dashboardUrl())->with('success', 'Business email verified successfully.');
    }

    public function resendVerificationEmail(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return back()->with('success', 'Your email is already verified.');
        }

        $this->sendBusinessVerificationLink($user);

        return back()->with('success', 'Verification link sent to ' . $user->email . ' (check your inbox or configured mail logs).');
    }

    private function sendBusinessVerificationLink(User $user): void
    {
        try {
            $verifyUrl = URL::temporarySignedRoute(
                'verification.verify',
                now()->addHours(24),
                ['id' => $user->id, 'hash' => sha1((string) $user->getEmailForVerification())]
            );

            $user->notify(new TapLoopNotification(
                category: 'email_verification',
                title: 'Verify Your TapLoop Workspace Email',
                message: 'Confirm your email address to secure workspace recovery and GST invoice delivery.',
                actionUrl: $verifyUrl,
                actionLabel: 'Verify Email Address',
                sendEmail: true,
            ));
        } catch (\Throwable) {
            // Non-blocking during initial registration when external SMTP is not configured
        }
    }

    public function showCustomerRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect(Auth::user()->dashboardUrl());
        }

        return view('auth.register-customer');
    }

    public function registerCustomer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([
            'tenant_id' => null,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => UserRole::Customer,
            'password' => Hash::make($validated['password']),
            'is_active' => true,
            'email_verified_at' => now(),
            'last_login_at' => now(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('wallet.index')->with('success', 'Your TapLoop digital loyalty wallet is ready!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing')->with('success', 'You have been signed out.');
    }
}
