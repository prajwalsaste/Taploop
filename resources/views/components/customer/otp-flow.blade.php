@props([
    'joinToken' => null,
    'tenantSlug' => null,
    'tenantName' => 'TapLoop',
    'showRecovery' => false,
])

<div
    x-data="{
        step: @js(old('code') ? 'otp' : 'email'),
        mode: @js(old('purpose', 'register')),
        email: @js(old('email', '')),
        maskedEmail: '',
        digits: ['', '', '', '', '', ''],
        code: @js(old('code', '')),
        name: @js(old('name', '')),
        phone: @js(old('phone', '')),
        birthday: @js(old('birthday', '')),
        marketingConsent: false,
        needsName: false,
        sending: false,
        verifying: false,
        cooldown: 0,
        timerId: null,
        devCode: '',
        statusMsg: '',
        errorMsg: '',
        successMsg: '',
        syncCode() {
            this.code = this.digits.join('');
        },
        startCooldown(seconds) {
            this.cooldown = Math.max(0, Number(seconds || 60));
            if (this.timerId) clearInterval(this.timerId);
            if (this.cooldown > 0) {
                this.timerId = setInterval(() => {
                    if (this.cooldown > 0) {
                        this.cooldown--;
                    } else {
                        clearInterval(this.timerId);
                        this.timerId = null;
                    }
                }, 1000);
            }
        },
        focusBox(idx) {
            this.$nextTick(() => {
                const el = this.$refs['otp_' + idx];
                if (el) { el.focus(); el.select && el.select(); }
            });
        },
        onDigitInput(idx, e) {
            const val = String(e.target.value || '').replace(/\D+/g, '');
            if (val.length > 1) {
                const chars = val.slice(0, 6).split('');
                for (let i = 0; i < 6; i++) {
                    this.digits[i] = chars[i] || '';
                }
                this.syncCode();
                this.focusBox(Math.min(chars.length, 5));
                return;
            }
            this.digits[idx] = val;
            this.syncCode();
            if (val && idx < 5) {
                this.focusBox(idx + 1);
            }
        },
        onDigitKeydown(idx, e) {
            if (e.key === 'Backspace' && !this.digits[idx] && idx > 0) {
                this.digits[idx - 1] = '';
                this.syncCode();
                this.focusBox(idx - 1);
            }
        },
        onOtpPaste(e) {
            const pasted = (e.clipboardData || window.clipboardData)?.getData('text') || '';
            const clean = pasted.replace(/\D+/g, '').slice(0, 6);
            if (!clean) return;
            e.preventDefault();
            for (let i = 0; i < 6; i++) {
                this.digits[i] = clean[i] || '';
            }
            this.syncCode();
            this.focusBox(Math.min(clean.length, 5));
        },
        changeEmail() {
            this.step = 'email';
            this.errorMsg = '';
            this.statusMsg = '';
            this.digits = ['', '', '', '', '', ''];
            this.code = '';
            this.devCode = '';
        },
        async requestOtp(isResend = false) {
            this.errorMsg = '';
            this.statusMsg = '';
            const cleanEmail = String(this.email || '').trim().toLowerCase();
            if (!cleanEmail || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(cleanEmail)) {
                this.errorMsg = 'Please enter a valid email address.';
                return;
            }
            this.email = cleanEmail;
            this.sending = true;
            try {
                const res = await fetch(@js(route('customer.otp.send')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': @js(csrf_token())
                    },
                    body: JSON.stringify({
                        email: this.email,
                        purpose: this.mode,
                        tenant_slug: @js($tenantSlug),
                        is_resend: Boolean(isResend)
                    })
                });
                const data = await res.json();
                if (!res.ok) {
                    this.errorMsg = data.message || 'Unable to send verification code.';
                    if (data.retry_after) {
                        this.startCooldown(data.retry_after);
                    }
                    return;
                }
                this.maskedEmail = data.masked_email || this.email;
                this.statusMsg = data.message || 'Verification code sent.';
                this.devCode = data.dev_code || '';
                if (data.dev_code && String(data.dev_code).length === 6) {
                    this.digits = String(data.dev_code).split('');
                    this.syncCode();
                } else if (isResend) {
                    this.digits = ['', '', '', '', '', ''];
                    this.syncCode();
                }
                this.step = 'otp';
                this.startCooldown(data.cooldown || 60);
                this.focusBox(0);
            } catch (err) {
                this.errorMsg = 'Network error while requesting verification code. Please retry.';
            } finally {
                this.sending = false;
            }
        },
        async submitVerify() {
            this.errorMsg = '';
            this.successMsg = '';
            this.syncCode();
            if (this.code.length !== 6) {
                this.errorMsg = 'Enter the complete 6-digit verification code.';
                this.focusBox(Math.max(0, this.code.length));
                return;
            }
            if ((this.mode === 'register' || this.needsName) && !this.name.trim()) {
                this.needsName = true;
                this.errorMsg = 'Enter your full name to create your digital loyalty card.';
                return;
            }
            this.verifying = true;
            try {
                const res = await fetch(@js(route('customer.otp.verify')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': @js(csrf_token())
                    },
                    body: JSON.stringify({
                        email: this.email,
                        code: this.code,
                        purpose: this.mode,
                        name: this.name.trim() || null,
                        phone: this.phone.trim() || null,
                        birthday: this.birthday || null,
                        marketing_consent: this.marketingConsent ? 1 : 0,
                        join_token: @js($joinToken),
                        tenant_slug: @js($tenantSlug)
                    })
                });
                const data = await res.json();
                if (!res.ok) {
                    if (data.field === 'name') {
                        this.needsName = true;
                    }
                    this.errorMsg = data.message || 'Verification failed. Please check your OTP and try again.';
                    return;
                }
                this.successMsg = data.message || 'Verified!';
                if (data.redirect_url) {
                    window.location.href = data.redirect_url;
                }
            } catch (err) {
                this.errorMsg = 'Network error while verifying code. Please retry.';
            } finally {
                this.verifying = false;
            }
        }
    }"
    class="rounded-[16px] border border-black/[0.06] bg-white p-4 shadow-[0_1px_3px_rgba(0,0,0,0.04)]"
>
    {{-- Mode Switcher --}}
    <div class="grid {{ $showRecovery ? 'grid-cols-3' : 'grid-cols-2' }} gap-1 rounded-[11px] bg-[#F5F4F0] p-1 text-[12px] font-semibold">
        <button type="button" @click="mode = 'register'; errorMsg = ''" :class="mode === 'register' ? 'bg-white text-[#171717] shadow-2xs' : 'text-[#666B66]'" class="rounded-[8px] py-1.5 transition">
            New Member
        </button>
        <button type="button" @click="mode = 'login'; errorMsg = ''" :class="mode === 'login' ? 'bg-white text-[#171717] shadow-2xs' : 'text-[#666B66]'" class="rounded-[8px] py-1.5 transition">
            Existing Member
        </button>
        @if ($showRecovery)
            <button type="button" @click="mode = 'recovery'; errorMsg = ''" :class="mode === 'recovery' ? 'bg-white text-[#171717] shadow-2xs' : 'text-[#666B66]'" class="rounded-[8px] py-1.5 transition">
                Recover Card
            </button>
        @endif
    </div>

    {{-- Alerts --}}
    @if ($errors->any())
        <div class="mt-3 rounded-[9px] border border-rose-200 bg-rose-50 px-3 py-2 text-[12px] font-medium text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif
    <div x-show="errorMsg" x-cloak class="mt-3 rounded-[9px] border border-rose-200 bg-rose-50 px-3 py-2 text-[12px] font-medium text-rose-700" x-text="errorMsg"></div>
    <div x-show="successMsg" x-cloak class="mt-3 rounded-[9px] border border-[#183A32]/25 bg-[#FAF9F5] px-3 py-2 text-[12px] font-semibold text-[#183A32]" x-text="successMsg"></div>

    {{-- STEP 1: EMAIL ADDRESS --}}
    <div x-show="step === 'email'" class="mt-4 space-y-3.5">
        <div>
            <label class="tl-label">Email Address</label>
            <input
                type="email"
                inputmode="email"
                autocomplete="email"
                x-model="email"
                @keydown.enter.prevent="requestOtp(false)"
                placeholder="you@example.com"
                class="tl-input mt-1.5 w-full text-[14px]"
            >
        </div>

        <p class="text-[11px] leading-relaxed text-[#747970]">
            We send a one-time 6-digit login code to your email. No password needed. Promotional updates are never sent without opt-in consent.
        </p>

        <button
            type="button"
            @click="requestOtp(false)"
            :disabled="sending"
            class="flex h-12 w-full items-center justify-center gap-2 rounded-[12px] bg-[#171717] px-4 text-[14px] font-semibold text-white transition active:scale-[0.985] hover:bg-[#2a2a2a] disabled:opacity-50"
        >
            <span x-text="sending ? 'Sending Code...' : 'Send Verification Code'"></span>
            <i x-show="!sending" data-lucide="arrow-right" class="h-4 w-4"></i>
        </button>
    </div>

    {{-- STEP 2: 6-DIGIT EMAIL OTP VERIFICATION --}}
    <form x-show="step === 'otp'" x-cloak method="POST" action="{{ route('customer.otp.verify') }}" @submit.prevent="submitVerify()" class="mt-4 space-y-3.5">
        @csrf
        <input type="hidden" name="email" :value="email">
        <input type="hidden" name="purpose" :value="mode">
        <input type="hidden" name="code" :value="code">
        @if ($joinToken)
            <input type="hidden" name="join_token" value="{{ $joinToken }}">
        @endif
        @if ($tenantSlug)
            <input type="hidden" name="tenant_slug" value="{{ $tenantSlug }}">
        @endif

        <div class="flex items-center justify-between rounded-[10px] bg-[#F8F5EF] px-3 py-2 text-[12px]">
            <div class="min-w-0 truncate">
                <span class="text-[#786E65]">Code sent to</span>
                <strong class="ml-1 font-mono text-[#292420]" x-text="maskedEmail || email"></strong>
            </div>
            <button type="button" @click="changeEmail()" class="shrink-0 pl-2 font-semibold text-[#B66A4B] hover:underline">
                Change
            </button>
        </div>

        <div x-show="devCode" class="rounded-[10px] border border-[#C1A580]/55 bg-[#F8F5EF] px-3 py-2 font-mono text-[11px] text-[#292420]">
            Local Dev OTP: <strong x-text="devCode"></strong>
        </div>

        <div>
            <div class="flex items-center justify-between">
                <label class="tl-label">Enter 6-Digit Code</label>
                <span class="text-[11px] text-[#786E65]">Expires in 5m</span>
            </div>
            <div class="mt-2 grid grid-cols-6 gap-2" @paste="onOtpPaste($event)">
                @for ($i = 0; $i < 6; $i++)
                    <input
                        x-ref="otp_{{ $i }}"
                        type="text"
                        inputmode="numeric"
                        maxlength="6"
                        @if ($i === 0) autocomplete="one-time-code" @endif
                        :value="digits[{{ $i }}]"
                        @input="onDigitInput({{ $i }}, $event)"
                        @keydown="onDigitKeydown({{ $i }}, $event)"
                        aria-label="OTP digit {{ $i + 1 }}"
                        class="h-12 w-full rounded-[10px] border border-[#E8E1D8] bg-[#F8F5EF] text-center font-mono text-[18px] font-bold text-[#292420] outline-none transition focus:border-[#B66A4B] focus:bg-[#FFFDF9] focus:ring-2 focus:ring-[#B66A4B]/15"
                    >
                @endfor
            </div>
        </div>

        <div class="flex items-center justify-between text-[12px]">
            <span x-show="cooldown > 0" class="text-[#786E65]">
                Resend code in <span class="font-mono font-semibold text-[#292420]" x-text="cooldown + 's'"></span>
            </span>
            <button
                type="button"
                x-show="cooldown === 0"
                @click="requestOtp(true)"
                :disabled="sending"
                class="font-semibold text-[#B66A4B] hover:underline disabled:opacity-50"
            >
                <span x-text="sending ? 'Resending...' : 'Resend Code'"></span>
            </button>
        </div>

        <div x-show="mode === 'register' || needsName" class="space-y-3 border-t border-[#E8E1D8] pt-3">
            <div>
                <label class="tl-label">Full Name</label>
                <input name="name" type="text" x-model="name" :required="mode === 'register' || needsName" placeholder="Your full name" class="tl-input mt-1 text-[13px]">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="tl-label">Mobile (Optional)</label>
                    <input name="phone" type="tel" x-model="phone" placeholder="+91 98765..." class="tl-input mt-1 text-[12px]">
                </div>
                <div>
                    <label class="tl-label">Birthday (Optional)</label>
                    <input name="birthday" type="date" x-model="birthday" class="tl-input mt-1 text-[12px]">
                </div>
            </div>
            <label class="flex items-start gap-2 pt-0.5 text-[11.5px] leading-snug text-[#747970]">
                <input type="checkbox" name="marketing_consent" value="1" x-model="marketingConsent" class="mt-0.5 rounded border-[#E6E5DF] text-[#183A32]">
                <span>Receive optional promotional offers &amp; birthday perks from {{ $tenantName }}.</span>
            </label>
        </div>

        <button
            type="submit"
            :disabled="verifying"
            class="flex h-12 w-full items-center justify-center rounded-[12px] bg-[#171717] px-4 text-[14px] font-semibold text-white transition active:scale-[0.985] hover:bg-[#2a2a2a] disabled:opacity-50"
        >
            <span x-text="verifying ? 'Verifying Code...' : (mode === 'register' ? 'Verify & Create Membership' : 'Verify & Open Card')"></span>
        </button>
    </form>
</div>
