@extends('layouts.app')

@section('title', 'Create Business Workspace — TapLoop')

@section('body')
<div class="min-h-screen bg-[#F7F7F5] py-10 px-4 sm:px-6 lg:px-8">
    <div class="mx-auto max-w-2xl">
        <a href="{{ route('landing') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-stone-600 hover:text-stone-950">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Back to TapLoop
        </a>

        <div class="tl-card mt-5 p-6 sm:p-8">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-700 text-white">
                    <i data-lucide="store" class="h-5 w-5"></i>
                </span>
                <div>
                    <h1 class="text-xl font-extrabold text-stone-950 sm:text-2xl">Launch Your Business Loyalty Program</h1>
                    <p class="text-xs text-stone-500">Creates your isolated tenant workspace, first branch, loyalty card &amp; counter QR.</p>
                </div>
            </div>

            @if ($errors->any())
                <div class="mt-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700">
                    <ul class="list-disc pl-4 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register.business.submit') }}" class="mt-6 space-y-5">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="business_name" class="tl-label">Business Name</label>
                        <input id="business_name" name="business_name" type="text" value="{{ old('business_name') }}" required
                            class="tl-input mt-1.5"
                            placeholder="e.g. Harbor Brew Co.">
                    </div>

                    <div>
                        <label for="category" class="tl-label">Industry</label>
                        <select id="category" name="category" required class="tl-input mt-1.5">
                            @foreach (\App\Models\Tenant::categories() as $val => $label)
                                <option value="{{ $val }}" @selected(old('category') === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="branch_name" class="tl-label">Primary Branch Name</label>
                        <input id="branch_name" name="branch_name" type="text" value="{{ old('branch_name', 'Flagship Store') }}" required
                            class="tl-input mt-1.5"
                            placeholder="Downtown Flagship">
                    </div>

                    <div>
                        <label for="city" class="tl-label">City</label>
                        <input id="city" name="city" type="text" value="{{ old('city') }}"
                            class="tl-input mt-1.5"
                            placeholder="Bengaluru">
                    </div>

                    <div>
                        <label for="phone" class="tl-label">Business Phone</label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone') }}"
                            class="tl-input mt-1.5"
                            placeholder="+91 98765 43210">
                    </div>
                </div>

                <div class="grid gap-4 border-t border-stone-100 pt-5 sm:grid-cols-2">
                    <div>
                        <label for="owner_name" class="tl-label">Owner Full Name</label>
                        <input id="owner_name" name="owner_name" type="text" value="{{ old('owner_name') }}" required
                            class="tl-input mt-1.5"
                            placeholder="Rohan Mehta">
                    </div>

                    <div>
                        <label for="email" class="tl-label">Owner Work Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required
                            class="tl-input mt-1.5"
                            placeholder="rohan@harborbrew.in">
                    </div>

                    <div>
                        <label for="password" class="tl-label">Password</label>
                        <input id="password" name="password" type="password" required
                            class="tl-input mt-1.5"
                            placeholder="Minimum 8 characters">
                    </div>

                    <div>
                        <label for="password_confirmation" class="tl-label">Confirm Password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required
                            class="tl-input mt-1.5"
                            placeholder="Repeat password">
                    </div>
                </div>

                <button type="submit" class="tl-btn-primary w-full py-3">
                    <span>Create Business &amp; Continue Setup</span>
                    <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
