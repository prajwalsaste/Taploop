@extends('layouts.dashboard')

@section('title', 'NFC & QR Tag Inventory — TapLoop Admin')
@section('page_title', 'NFC & QR Tag Inventory')
@section('page_subtitle', 'Provision smart tags with optional hardware UIDs and inspect visit telemetry.')

@section('content')
<div class="grid gap-6 lg:grid-cols-12">
    <div class="rounded-3xl border border-stone-200/90 bg-white p-6 shadow-2xs lg:col-span-4">
        <h2 class="text-base font-bold text-stone-950">Provision New Tag</h2>
        <form method="POST" action="{{ route('admin.nfc.store') }}" class="mt-4 space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase text-stone-600">Assign Business</label>
                <select name="tenant_id" required class="mt-1 w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-sm">
                    @foreach ($tenants as $t)
                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-stone-600">Branch (Optional)</label>
                <select name="branch_id" class="mt-1 w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-sm">
                    <option value="">All Branches</option>
                    @foreach ($branches as $b)
                        <option value="{{ $b->id }}">{{ $b->tenant?->name }} — {{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-bold uppercase text-stone-600">Tag Type</label>
                    <select name="tag_type" class="mt-1 w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-sm">
                        <option value="nfc">NFC Puck</option>
                        <option value="qr">QR Standee</option>
                        <option value="hybrid">Hybrid NFC+QR</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-stone-600">Batch</label>
                    <input name="batch_code" type="text" placeholder="NFC-2026-B" class="mt-1 w-full rounded-xl border border-stone-200 px-3 py-2 font-mono text-xs">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-stone-600">Label</label>
                <input name="label" type="text" required placeholder="Patio Table 08 NFC" class="mt-1 w-full rounded-xl border border-stone-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-stone-600">Table / Counter Location</label>
                <input name="location_label" type="text" placeholder="Table 08" class="mt-1 w-full rounded-xl border border-stone-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-stone-600">Hardware NFC UID (Optional)</label>
                <input name="tag_uid" type="text" placeholder="04:B2:11:9A:00:12:80" class="mt-1 w-full rounded-xl border border-stone-200 px-3 py-2 font-mono text-xs">
            </div>
            <button type="submit" class="w-full rounded-xl bg-emerald-600 py-2.5 text-sm font-bold text-white hover:bg-emerald-700">Provision Tag</button>
        </form>
    </div>

    <div class="rounded-3xl border border-stone-200/90 bg-white shadow-2xs lg:col-span-8">
        <div class="flex items-center justify-between border-b border-stone-100 px-5 py-4">
            <h2 class="text-base font-bold text-stone-950">Provisioned Tags ({{ $tags->total() }})</h2>
            <div class="flex gap-1.5 text-xs font-semibold">
                @foreach (['all' => 'All', 'nfc' => 'NFC', 'qr' => 'QR', 'hybrid' => 'Hybrid'] as $k => $lbl)
                    <a href="{{ route('admin.nfc', ['type' => $k]) }}" class="rounded-lg px-2.5 py-1 {{ $filter === $k ? 'bg-stone-950 text-white' : 'bg-stone-100 text-stone-600' }}">{{ $lbl }}</a>
                @endforeach
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-100 text-left text-xs">
                <thead class="bg-stone-50 font-bold uppercase text-stone-500">
                    <tr>
                        <th class="px-5 py-3">Tag / Location</th>
                        <th class="px-5 py-3">Business</th>
                        <th class="px-5 py-3">Type</th>
                        <th class="px-5 py-3">Visits</th>
                        <th class="px-5 py-3 text-right">NFC URL</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($tags as $tag)
                        <tr>
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-stone-900">{{ $tag->label }}</p>
                                <p class="font-mono text-stone-500">{{ $tag->token }} {{ $tag->tag_uid ? '· ' . $tag->tag_uid : '' }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-stone-800">{{ $tag->tenant?->name }}</p>
                                <p class="text-stone-500">{{ $tag->branch?->name ?? 'All' }}</p>
                            </td>
                            <td class="px-5 py-3.5 uppercase font-bold text-emerald-700">{{ $tag->tag_type }}</td>
                            <td class="px-5 py-3.5 tabular-nums font-bold">{{ $tag->scan_count }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <button type="button" onclick="window.copyTextToClipboard('{{ $tag->targetUrl() }}', 'Copied NFC URL!')" class="rounded-lg border border-stone-200 px-2.5 py-1 font-semibold text-stone-700 hover:bg-stone-50">
                                    Copy URL
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($tags->hasPages())
            <div class="border-t border-stone-100 px-5 py-3">{{ $tags->links() }}</div>
        @endif
    </div>
</div>
@endsection
