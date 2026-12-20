@extends('layouts.dashboard')

@section('title', 'Support & Leads — TapLoop Admin')
@section('page_title', 'Support Tickets & Public Demo Leads')
@section('page_subtitle', 'Manage merchant support inquiries and website demo requests.')

@section('content')
<div class="grid gap-6 lg:grid-cols-2">
    <div class="tl-card p-6">
        <h2 class="text-base font-bold text-[#17221D]">Merchant Support Tickets</h2>
        <div class="mt-4 space-y-4">
            @forelse ($tickets as $ticket)
                <div class="rounded-xl border border-[#E4E9E5] bg-[#F7F8F6] p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-sm font-bold text-[#17221D]">{{ $ticket->subject }}</p>
                            <p class="text-xs text-[#66736D]">{{ $ticket->tenant?->name }} · {{ $ticket->user?->name }} · {{ $ticket->created_at->diffForHumans() }}</p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase {{ $ticket->status === 'resolved' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">
                            {{ str_replace('_', ' ', $ticket->status) }}
                        </span>
                    </div>
                    <p class="mt-2 text-xs text-[#17221D]">{{ $ticket->message }}</p>
                    <form method="POST" action="{{ route('admin.tickets.update', $ticket) }}" class="mt-3 flex flex-wrap gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="tl-input w-auto py-1 text-xs">
                            <option value="open" @selected($ticket->status === 'open')>Open</option>
                            <option value="in_progress" @selected($ticket->status === 'in_progress')>In Progress</option>
                            <option value="resolved" @selected($ticket->status === 'resolved')>Resolved</option>
                        </select>
                        <input name="admin_notes" type="text" value="{{ $ticket->admin_notes }}" placeholder="Resolution note..." class="tl-input min-w-0 flex-1 py-1 text-xs">
                        <button type="submit" class="tl-btn-primary px-3 py-1 text-xs">Save</button>
                    </form>
                </div>
            @empty
                <p class="py-8 text-center text-xs text-[#66736D]">No support tickets yet.</p>
            @endforelse
        </div>
    </div>

    <div class="tl-card p-6">
        <h2 class="text-base font-bold text-[#17221D]">Website Contact &amp; Demo Requests</h2>
        <div class="mt-4 space-y-4">
            @forelse ($leads as $lead)
                <div class="rounded-xl border border-[#E4E9E5] bg-[#F7F8F6] p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="rounded-md bg-[#F4F8F6] px-2 py-0.5 text-[10px] font-bold uppercase text-[#123C32]">{{ $lead->type }}</span>
                            <p class="mt-1 text-sm font-bold text-[#17221D]">{{ $lead->name }} {{ $lead->business_name ? '· ' . $lead->business_name : '' }}</p>
                            <p class="text-xs text-[#66736D]">{{ $lead->email }} {{ $lead->phone ? '· ' . $lead->phone : '' }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.leads.update', $lead) }}" class="flex items-center gap-1.5">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="tl-input w-auto py-1 text-xs">
                                <option value="new" @selected($lead->status === 'new')>New</option>
                                <option value="contacted" @selected($lead->status === 'contacted')>Contacted</option>
                                <option value="closed" @selected($lead->status === 'closed')>Closed</option>
                            </select>
                            <button type="submit" class="tl-btn-primary px-2.5 py-1 text-xs">Save</button>
                        </form>
                    </div>
                    <p class="mt-2 text-xs text-[#17221D]">{{ $lead->message }}</p>
                </div>
            @empty
                <p class="py-8 text-center text-xs text-[#66736D]">No contact or demo requests yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
