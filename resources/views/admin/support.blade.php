@extends('layouts.dashboard')

@section('title', 'Support & Leads — TapLoop Admin')
@section('page_title', 'Support Tickets & Public Demo Leads')
@section('page_subtitle', 'Manage merchant support inquiries and website demo requests.')

@section('content')
<div class="grid gap-6 lg:grid-cols-2">
    <div class="rounded-3xl border border-stone-200/90 bg-white p-6 shadow-2xs">
        <h2 class="text-base font-bold text-stone-950">Merchant Support Tickets</h2>
        <div class="mt-4 space-y-4">
            @forelse ($tickets as $ticket)
                <div class="rounded-2xl border border-stone-200 bg-stone-50/70 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-sm font-bold text-stone-950">{{ $ticket->subject }}</p>
                            <p class="text-xs text-stone-500">{{ $ticket->tenant?->name }} · {{ $ticket->user?->name }} · {{ $ticket->created_at->diffForHumans() }}</p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase {{ $ticket->status === 'resolved' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                            {{ str_replace('_', ' ', $ticket->status) }}
                        </span>
                    </div>
                    <p class="mt-2 text-xs text-stone-700">{{ $ticket->message }}</p>
                    <form method="POST" action="{{ route('admin.tickets.update', $ticket) }}" class="mt-3 flex flex-wrap gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="rounded-lg border border-stone-200 bg-white px-2.5 py-1 text-xs">
                            <option value="open" @selected($ticket->status === 'open')>Open</option>
                            <option value="in_progress" @selected($ticket->status === 'in_progress')>In Progress</option>
                            <option value="resolved" @selected($ticket->status === 'resolved')>Resolved</option>
                        </select>
                        <input name="admin_notes" type="text" value="{{ $ticket->admin_notes }}" placeholder="Resolution note..." class="min-w-0 flex-1 rounded-lg border border-stone-200 bg-white px-2.5 py-1 text-xs">
                        <button type="submit" class="rounded-lg bg-stone-950 px-3 py-1 text-xs font-semibold text-white">Save</button>
                    </form>
                </div>
            @empty
                <p class="py-8 text-center text-xs text-stone-500">No support tickets yet.</p>
            @endforelse
        </div>
    </div>

    <div class="rounded-3xl border border-stone-200/90 bg-white p-6 shadow-2xs">
        <h2 class="text-base font-bold text-stone-950">Website Contact &amp; Demo Requests</h2>
        <div class="mt-4 space-y-4">
            @forelse ($leads as $lead)
                <div class="rounded-2xl border border-stone-200 bg-stone-50/70 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="rounded-md bg-emerald-100 px-2 py-0.5 text-[10px] font-bold uppercase text-emerald-800">{{ $lead->type }}</span>
                            <p class="mt-1 text-sm font-bold text-stone-950">{{ $lead->name }} {{ $lead->business_name ? '· ' . $lead->business_name : '' }}</p>
                            <p class="text-xs text-stone-500">{{ $lead->email }} {{ $lead->phone ? '· ' . $lead->phone : '' }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.leads.update', $lead) }}" class="flex items-center gap-1.5">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="rounded-lg border border-stone-200 bg-white px-2 py-1 text-xs">
                                <option value="new" @selected($lead->status === 'new')>New</option>
                                <option value="contacted" @selected($lead->status === 'contacted')>Contacted</option>
                                <option value="closed" @selected($lead->status === 'closed')>Closed</option>
                            </select>
                            <button type="submit" class="rounded-lg bg-stone-950 px-2.5 py-1 text-xs font-semibold text-white">Save</button>
                        </form>
                    </div>
                    <p class="mt-2 text-xs text-stone-700">{{ $lead->message }}</p>
                </div>
            @empty
                <p class="py-8 text-center text-xs text-stone-500">No contact or demo requests yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
