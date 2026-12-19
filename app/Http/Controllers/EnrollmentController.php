<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\LoyaltyProgram;
use App\Models\QrCode;
use App\Models\User;
use App\Services\LoyaltyEngineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class EnrollmentController extends Controller
{
    public function __construct(private readonly LoyaltyEngineService $loyaltyEngine) {}

    public function show(string $token): View
    {
        $resolved = $this->resolveToken($token);
        abort_if(! $resolved, 404, 'Loyalty QR code not found or inactive.');

        $qrCode = $resolved['qr_code'];
        $program = $resolved['program'];
        $branch = $resolved['branch'];
        $tenant = $program->tenant;

        abort_if(! $tenant || ! $tenant->isActive(), 404, 'This business loyalty program is currently unavailable.');

        return view('enrollment.show', [
            'token' => $token,
            'qrCode' => $qrCode,
            'program' => $program,
            'branch' => $branch,
            'tenant' => $tenant,
        ]);
    }

    public function store(Request $request, string $token): RedirectResponse
    {
        $resolved = $this->resolveToken($token);
        abort_if(! $resolved, 404, 'Loyalty QR code not found or inactive.');

        $qrCode = $resolved['qr_code'];
        $program = $resolved['program'];
        $branch = $resolved['branch'];
        $tenant = $program->tenant;

        abort_if(! $tenant || ! $tenant->isActive(), 403, 'This business is currently inactive.');

        $user = Auth::user();

        if ($user) {
            if (! $user->isCustomer()) {
                return back()->with('error', 'Please sign out of your staff/merchant account to enroll as a customer.');
            }
        } else {
            $mode = $request->input('mode', 'register');

            if ($mode === 'login') {
                $credentials = $request->validate([
                    'email' => ['required', 'email'],
                    'password' => ['required', 'string'],
                ]);

                if (! Auth::attempt($credentials, true)) {
                    return back()->withInput()->withErrors(['email' => 'Invalid email or password.']);
                }

                $user = Auth::user();
                if (! $user->isCustomer()) {
                    Auth::logout();

                    return back()->withErrors(['email' => 'That account is a business/staff account. Use a customer email or create a new wallet.']);
                }
                $request->session()->regenerate();
            } else {
                $validated = $request->validate([
                    'name' => ['required', 'string', 'min:2', 'max:160'],
                    'email' => ['nullable', 'required_without:phone', 'email', 'max:191', 'unique:users,email'],
                    'phone' => ['nullable', 'required_without:email', 'string', 'max:40'],
                    'birthday' => ['nullable', 'date', 'before:today'],
                    'marketing_consent' => ['nullable', 'boolean'],
                    'password' => ['required', Password::min(8)],
                ]);

                $email = ! empty($validated['email'])
                    ? $validated['email']
                    : ('member+' . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(10)) . '@wallet.taploop.local');
                $consent = $request->boolean('marketing_consent');

                $user = User::create([
                    'tenant_id' => null,
                    'name' => $validated['name'],
                    'email' => $email,
                    'phone' => $validated['phone'] ?? null,
                    'birthday' => $validated['birthday'] ?? null,
                    'marketing_consent' => $consent,
                    'marketing_consent_at' => $consent ? now() : null,
                    'role' => UserRole::Customer,
                    'password' => Hash::make($validated['password']),
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'last_login_at' => now(),
                ]);

                Auth::login($user, true);
                $request->session()->regenerate();
            }
        }

        if ($qrCode) {
            $this->loyaltyEngine->recordQrScan($qrCode);
        }

        $card = $this->loyaltyEngine->enrollCustomer($user, $program, $branch?->id);

        return redirect()
            ->route('wallet.cards.show', $card)
            ->with('success', "Welcome to {$tenant->name}! Your digital loyalty card is active.");
    }

    /**
     * @return array{qr_code: ?QrCode, program: LoyaltyProgram, branch: ?Branch}|null
     */
    private function resolveToken(string $token): ?array
    {
        $qrCode = QrCode::withoutGlobalScope('tenant')
            ->with(['loyaltyProgram.tenant', 'branch'])
            ->where('token', $token)
            ->where('is_active', true)
            ->first();

        if ($qrCode && $qrCode->loyaltyProgram && $qrCode->loyaltyProgram->is_active) {
            return [
                'qr_code' => $qrCode,
                'program' => $qrCode->loyaltyProgram,
                'branch' => $qrCode->branch,
            ];
        }

        $program = LoyaltyProgram::withoutGlobalScope('tenant')
            ->with('tenant')
            ->where('enrollment_qr_token', $token)
            ->where('is_active', true)
            ->first();

        if ($program) {
            $branch = Branch::withoutGlobalScope('tenant')
                ->where('tenant_id', $program->tenant_id)
                ->where('is_active', true)
                ->first();

            return [
                'qr_code' => null,
                'program' => $program,
                'branch' => $branch,
            ];
        }

        return null;
    }
}
