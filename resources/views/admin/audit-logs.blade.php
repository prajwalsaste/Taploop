@extends('layouts.dashboard')

@section('title', 'Audit Logs — TapLoop Admin')
@section('page_title', 'Platform Audit Logs')
@section('page_subtitle', 'Immutable activity stream across tenants, staff scans, and governance actions.')

@section('content')
<div class="rounded-3xl border border-stone-200/90 bg-white shadow-2xs">
    <div class="flex items-center justify-between border-b border-stone-100 p-5">
        <p class="text-sm font-bold text-stone-900">{{ $logs->total() }} entries</p>
        <form method="GET" action="{{ route('admin.audit') }}" class="flex gap-2">
            <input type="text" name="action" value="{{ $action }}" placeholder="Filter action (e.g. stamp)..." class="rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-xs">
            <button type="submit" class="rounded-xl bg-stone-950 px-3.5 py-2 text-xs font-semibold text-white">Filter</button>
        </form>
    </div>
    <div class="divide-y divide-stone-100">
        @forelse ($logs as $log)
            <div class="flex flex-col gap-1 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <span class="font-mono text-xs font-bold text-emerald-700">{{ $log->action }}</span>
                    <span class="ml-2 text-xs text-stone-400">{{ $log->tenant?->name ?? 'Platform' }}</span>
                    <p class="text-sm text-stone-800">{{ $log->description }}</p>
                </div>
                <span class="text-xs text-stone-400">{{ $log->created_at->format('M j, Y g:i A') }}</span>
            </div>
        @empty
            <p class="p-8 text-center text-sm text-stone-500">No audit entries match your filter.</p>
        @endforelse
    </div>
    @if ($logs->hasPages())
        <div class="border-t border-stone-100 px-5 py-3">{{ $logs->links() }}</div>
    @endif
</div>
@endsection
