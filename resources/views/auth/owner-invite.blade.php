@extends('layouts.app')

@section('title', 'Activate Business Account — TapLoop')

@section('body')
<div class="min-h-screen bg-[#F7F7F5] flex flex-col justify-center px-4 py-12 sm:px-6 lg:px-8">
    <div class="mx-auto w-full max-w-md">
        <a href="{{ route('landing') }}" class="flex items-center justify-center gap-2.5">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-700 text-white">
                <i data-lucide="stamp" class="h-4 w-4"></i>
            </span>
            <span class="text-lg font-extrabold tracking-tight text-stone-950">TapLoop</span>
        </a>

        <h1 class="mt-5 text-center text-2xl font-extrabold tracking-tight text-stone-950">
            @if ($state === 'valid')
                Activate your business workspace
            @else
                Workspace invitation status
            @endif
        </h1>
        @if ($invitation?->tenant)
            <p class="mt-1.5 text-center text-xs text-stone-600">
                {{ $invitation->tenant->name }} · {{ $invitation->tenant->categoryLabel() }}
            </p>
        @endif
    </div>

    <div class="mx-auto mt-7 w-full max-w-md">
        <div class="tl-card p-6 sm:p-7">
            @if ($errors->any())
                <div class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            @if ($state !== 'valid')
                <div class="space-y-4 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-700">
                        <i data-lucide="shield-alert" class="h-6 w-6"></i>
                    </div>
                    <div class="space-y-1.5">
                        <h2 class="text-base font-bold text-stone-950">
                            @switch($state)
                                @case('accepted') This invitation has already been used @break
                                @case('expired') This activation link has expired @break
                                @case('revoked') This activation link was replaced or revoked @break
                                @case('archived') This business workspace is archived @break
                                @default Invalid activation link
                            @endswitch
                        </h2>
                        <p class="text-xs leading-relaxed text-stone-600">
                            @switch($state)
                                @case('accepted')
                                    Your business owner account is already active. Sign in with your email and password to manage your workspace.
                                    @break
                                @case('expired')
                                    For workspace security, owner setup links expire automatically after 72 hours. Ask your TapLoop onboarding manager to issue a fresh link.
                                    @break
                                @case('revoked')
                                    A newer activation link was generated or the invitation was cancelled. Use the latest link or sign in if already activated.
                                    @break
                                @default
                                    The activation link is missing or unrecognized. Double-check the full URL or request a fresh invitation from TapLoop Support.
                            @endswitch
                        </p>
                    </div>
                    <div class="pt-2">
                        <a href="{{ route('login') }}" class="tl-btn-primary w-full py-2.5 text-center">
                            Go to Sign In
                        </a>
                    </div>
                </div>
            @else
                <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-950">
                    <p class="font-semibold">Set your personal owner password</p>
                    <p class="mt-0.5 text-emerald-800">
                        Signed invitation for <span class="font-semibold">{{ $invitation->email }}</span>.
                        Expires {{ $invitation->expires_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST.
                    </p>
                </div>

                <form method="POST" action="{{ route('owner_invite.accept', ['token' => $token]) }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="name" class="block text-xs font-semibold text-stone-700">Owner Full Name</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $invitation->user->name) }}" required
                               class="tl-input mt-1.5">
                    </div>

                    <div>
                        <label for="phone" class="block text-xs font-semibold text-stone-700">Mobile Number</label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone', $invitation->user->phone) }}"
                               placeholder="+91 98XXXXXXXX" class="tl-input mt-1.5">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-stone-700">Owner Email</label>
                        <input type="email" value="{{ $invitation->email }}" disabled
                               class="tl-input mt-1.5 bg-stone-50 text-stone-500">
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-stone-700">Choose Password</label>
                        <input id="password" name="password" type="password" required autocomplete="new-password"
                               placeholder="Minimum 10 chars, upper/lowercase & number" class="tl-input mt-1.5">
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-stone-700">Confirm Password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                               placeholder="Repeat password" class="tl-input mt-1.5">
                    </div>

                    <button type="submit" class="tl-btn-primary w-full py-2.5">
                        Activate Business Account &amp; Enter Setup
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
