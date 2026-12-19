@extends('layouts.dashboard')

@section('title', 'NFC & QR Tags — TapLoop')
@section('page_title', 'NFC & QR Tag Management')
@section('page_subtitle', 'Create table/counter tags, copy NFC programming URLs, download QR SVGs, and track visits.')

@section('content')
<div class="grid gap-6 lg:grid-cols-12">
    <div class="tl-card p-6 lg:col-span-4">
        <h2 class="text-base font-bold text-stone-950">Create NFC / QR Tag</h2>
        <p class="mt-1 text-xs text-stone-500">Public tag taps open your branded customer hub without awarding stamps.</p>
        <form method="POST" action="{{ route('merchant.qr.store') }}" class="mt-4 space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase text-stone-600">Tag Label</label>
                <input name="label" type="text" required placeholder="e.g. Table 06 Acrylic" class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-stone-600">Table / Counter Location</label>
                <input name="location_label" type="text" placeholder="Table 06 / Main Register" class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold uppercase text-stone-600">Format</label>
                    <select name="tag_type" required class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2.5 text-sm">
                        <option value="hybrid">NFC + QR</option>
                        <option value="qr">QR Only</option>
                        <option value="nfc">NFC Tag</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-stone-600">Placement</label>
                    <select name="type" required class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2.5 text-sm">
                        <option value="branch_checkin">Table / Counter</option>
                        <option value="enrollment">Loyalty Standee</option>
                        <option value="campaign">Campaign Flyer</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-stone-600">Branch</label>
                <select name="branch_id" class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2.5 text-sm">
                    <option value="">All Branches</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-stone-600">Loyalty Program</label>
                <select name="loyalty_program_id" class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2.5 text-sm">
                    @foreach ($programs as $program)
                        <option value="{{ $program->id }}">{{ $program->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="w-full rounded-xl bg-emerald-600 py-3 text-sm font-bold text-white hover:bg-emerald-700">
                Generate Smart Tag
            </button>
        </form>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:col-span-8">
        @forelse ($qrCodes as $qr)
            <div class="tl-card flex flex-col justify-between p-5">
                <div class="flex items-start gap-4">
                    <div class="h-24 w-24 shrink-0 overflow-hidden rounded-2xl border border-stone-200 bg-white p-1.5">
                        <img src="{{ $qrImages[$qr->id] }}" alt="{{ $qr->label }}" class="h-full w-full">
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $qr->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">
                                {{ strtoupper($qr->tag_type ?? 'qr') }} · {{ $qr->is_active ? 'Active' : 'Disabled' }}
                            </span>
                            <span class="font-mono text-xs font-bold text-stone-600">{{ $qr->scan_count }} visits</span>
                        </div>
                        <h3 class="mt-1.5 truncate text-base font-bold text-stone-950">{{ $qr->label }}</h3>
                        <p class="truncate text-xs text-stone-500">{{ $qr->location_label ?: ($qr->branch?->name ?? 'All Branches') }}</p>
                        <p class="mt-1 truncate font-mono text-[11px] text-stone-400">{{ $qr->token }}</p>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-stone-100 pt-4 text-xs font-semibold">
                    <a href="{{ $qr->targetUrl() }}" target="_blank" class="inline-flex items-center gap-1 rounded-xl bg-emerald-50 px-3 py-2 text-emerald-700 hover:bg-emerald-100">
                        <i data-lucide="external-link" class="h-3.5 w-3.5"></i> Test Tap
                    </a>
                    <button type="button" onclick="window.copyTextToClipboard('{{ $qr->targetUrl() }}', 'NFC programming URL copied!')" class="inline-flex items-center gap-1 rounded-xl border border-stone-200 px-3 py-2 text-stone-700 hover:bg-stone-50">
                        <i data-lucide="copy" class="h-3.5 w-3.5"></i> Copy NFC URL
                    </button>
                    <a href="{{ route('merchant.qr.poster', $qr) }}" class="inline-flex items-center gap-1 rounded-xl border border-stone-200 px-3 py-2 text-stone-700 hover:bg-stone-50">
                        <i data-lucide="printer" class="h-3.5 w-3.5"></i> Poster
                    </a>
                    <a href="{{ route('merchant.qr.download', $qr) }}" class="inline-flex items-center gap-1 rounded-xl border border-stone-200 px-3 py-2 text-stone-700 hover:bg-stone-50">
                        <i data-lucide="download" class="h-3.5 w-3.5"></i> SVG
                    </a>
                    <form method="POST" action="{{ route('merchant.qr.toggle', $qr) }}" class="ml-auto">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="rounded-xl px-2.5 py-2 text-stone-500 hover:bg-stone-100">
                            {{ $qr->is_active ? 'Disable' : 'Enable' }}
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="col-span-full">
                <x-ui.empty-state icon="qr-code" title="No NFC or QR tags yet" description="Create your first table puck or counter standee on the left." />
            </div>
        @endforelse
    </div>
</div>
@endsection
