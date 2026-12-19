@extends('layouts.dashboard')

@section('title', 'Support — TapLoop')
@section('page_title', 'Merchant Support')
@section('page_subtitle', 'Submit NFC hardware or account requests directly to TapLoop Super Admins.')

@section('content')
<div class="grid gap-6 lg:grid-cols-12">
    <div class="rounded-3xl border border-stone-200/90 bg-white p-6 shadow-2xs lg:col-span-5">
        <h2 class="text-base font-bold text-stone-950">Open Support Ticket</h2>
        <form method="POST" action="{{ route('merchant.support.store') }}" class="mt-4 space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase text-stone-600">Subject</label>
                <input name="subject" type="text" required placeholder="e.g. Order additional NFC table pucks" class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-stone-600">Priority</label>
                <select name="priority" class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm">
                    <option value="normal">Normal</option>
                    <option value="high">High</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-stone-600">Details</label>
                <textarea name="message" rows="4" required class="mt-1.5 w-full rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm"></textarea>
            </div>
            <button type="submit" class="w-full rounded-xl bg-stone-950 py-2.5 text-sm font-bold text-white hover:bg-stone-800">Submit Ticket</button>
        </form>
    </div>

    <div class="space-y-3 lg:col-span-7">
        @forelse ($tickets as $ticket)
            <div class="rounded-3xl border border-stone-200/90 bg-white p-5 shadow-2xs">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-bold text-stone-950">{{ $ticket->subject }}</h3>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-bold uppercase {{ $ticket->status === 'resolved' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800' }}">{{ str_replace('_', ' ', $ticket->status) }}</span>
                </div>
                <p class="mt-2 text-xs text-stone-600">{{ $ticket->message }}</p>
                @if ($ticket->admin_notes)
                    <div class="mt-3 rounded-xl bg-emerald-50 p-3 text-xs text-emerald-900">
                        <strong>Platform Reply:</strong> {{ $ticket->admin_notes }}
                    </div>
                @endif
            </div>
        @empty
            <x-ui.empty-state icon="help-circle" title="No support tickets" description="Need extra NFC pucks or help? Submit a request on the left." />
        @endforelse
    </div>
</div>
@endsection
