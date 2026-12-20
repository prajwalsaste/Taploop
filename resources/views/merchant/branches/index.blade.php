@extends('layouts.dashboard')

@section('title', 'Branches — TapLoop')
@section('page_title', 'Storefront Branches')
@section('page_subtitle', 'Manage locations where staff scan cards and customers enroll.')

@section('content')
<div class="grid gap-6 lg:grid-cols-12">
    @if ($canAdd)
    <div class="tl-card p-6 lg:col-span-4">
        <h2 class="text-base font-bold text-stone-950">Add New Branch</h2>
        <form method="POST" action="{{ route('merchant.branches.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf
            <div>
                <label class="tl-label">Branch Name</label>
                <input name="name" type="text" required placeholder="e.g. Indiranagar Roastery" class="tl-input mt-1.5">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="tl-label">Opening Hours</label>
                    <input name="opening_hours" type="text" placeholder="08:00 AM" class="tl-input mt-1.5">
                </div>
                <div>
                    <label class="tl-label">Closing Hours</label>
                    <input name="closing_hours" type="text" placeholder="10:30 PM" class="tl-input mt-1.5">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="tl-label">Code</label>
                    <input name="code" type="text" placeholder="IND01" class="tl-input mt-1.5 font-mono uppercase">
                </div>
                <div>
                    <label class="tl-label">City</label>
                    <input name="city" type="text" placeholder="Bengaluru" class="tl-input mt-1.5">
                </div>
            </div>
            <div>
                <label class="tl-label">Street Address</label>
                <input name="address" type="text" placeholder="12th Main Road" class="tl-input mt-1.5">
            </div>
            <div>
                <label class="tl-label">Phone</label>
                <input name="phone" type="text" placeholder="+91 80 4112 9000" class="tl-input mt-1.5">
            </div>
            <x-ui.media-uploader name="image_file" label="Branch Storefront Photo" profile="branch" />
            <button type="submit" class="tl-btn-primary w-full py-2.5">
                Create Branch
            </button>
        </form>
    </div>
    @endif

    <div class="space-y-4 {{ $canAdd ? 'lg:col-span-8' : 'lg:col-span-12' }}">
        @forelse ($branches as $branch)
            <div class="tl-card flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h3 class="text-base font-bold text-stone-950">{{ $branch->name }}</h3>
                        <span class="rounded bg-stone-100 px-2 py-0.5 font-mono text-xs font-semibold text-stone-700">{{ $branch->code }}</span>
                        <span class="rounded px-2 py-0.5 text-[11px] font-semibold {{ $branch->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">
                            {{ $branch->is_active ? 'Active' : 'Paused' }}
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-stone-500">{{ $branch->address ?: 'No address set' }}{{ $branch->city ? ' · ' . $branch->city : '' }}</p>
                    <div class="mt-3 flex gap-4 text-xs font-medium text-stone-600">
                        <span>{{ $branch->staff_count }} staff</span>
                        <span>{{ $branch->customer_cards_count }} enrolled cards</span>
                        <span>{{ $branch->stamp_transactions_count }} counter events</span>
                    </div>
                </div>
                <form method="POST" action="{{ route('merchant.branches.toggle', $branch) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        {{ $branch->is_active ? 'Pause Branch' : 'Activate Branch' }}
                    </button>
                </form>
            </div>
        @empty
            <div class="rounded-3xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                No branches added yet.
            </div>
        @endforelse
    </div>
</div>
@endsection
