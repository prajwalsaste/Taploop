@extends('layouts.dashboard')

@section('title', 'Hotel Stays & Guest Requests — TapLoop')
@section('page_title', 'Hotel Stays, Timings & Room Service Queue')
@section('page_subtitle', 'Manage active stay access codes and stay-verified housekeeping, dining, and maintenance requests.')

@section('content')
<div class="grid gap-6 lg:grid-cols-12">
    {{-- Hotel Config + Check-in --}}
    <div class="space-y-5 lg:col-span-4">
        <div class="tl-card p-5">
            <h2 class="text-sm font-bold text-stone-950">Check-In Guest &amp; Issue Stay Code</h2>
            <p class="mt-1 text-xs text-stone-500">Guests require this Stay Access Code to submit room requests after scanning a room QR/NFC tag.</p>
            <form method="POST" action="{{ route('merchant.hotel.stays.store') }}" class="mt-3 space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-2.5">
                    <div><label class="tl-label">Room #</label><input name="room_number" type="text" required placeholder="305" class="tl-input mt-1"></div>
                    <div><label class="tl-label">Nights</label><input name="nights" type="number" min="1" max="60" value="2" required class="tl-input mt-1"></div>
                </div>
                <div><label class="tl-label">Guest Name</label><input name="guest_name" type="text" required class="tl-input mt-1"></div>
                <div><label class="tl-label">Guest Phone</label><input name="guest_phone" type="text" class="tl-input mt-1"></div>
                <button type="submit" class="tl-btn-primary w-full">Generate Stay Access Code</button>
            </form>
        </div>

        <div class="tl-card p-5">
            <h2 class="text-sm font-bold text-[#17221D]">Hotel Directory, Timings &amp; Local Guide</h2>
            <form method="POST" action="{{ route('merchant.hotel.config') }}" class="mt-3 space-y-3">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-2.5">
                    <div><label class="tl-label">Check-In Time</label><input name="checkin_time" type="text" value="{{ $industry['checkin_time'] ?? '2:00 PM' }}" class="tl-input mt-1 text-xs"></div>
                    <div><label class="tl-label">Check-Out Time</label><input name="checkout_time" type="text" value="{{ $industry['checkout_time'] ?? '' }}" required class="tl-input mt-1 text-xs"></div>
                </div>
                <div><label class="tl-label">Breakfast Timings</label><input name="breakfast_timings" type="text" value="{{ $industry['breakfast_timings'] ?? '' }}" required class="tl-input mt-1 text-xs"></div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div><label class="tl-label">Reception Phone</label><input name="reception_phone" type="text" value="{{ $industry['reception_phone'] ?? '' }}" class="tl-input mt-1 text-xs"></div>
                    <div><label class="tl-label">Emergency Contact</label><input name="emergency_contact" type="text" value="{{ $industry['emergency_contact'] ?? '' }}" class="tl-input mt-1 text-xs"></div>
                </div>
                <div>
                    <label class="tl-label">Facilities (One per line)</label>
                    <textarea name="facilities_text" rows="2" class="tl-input mt-1 text-xs">{{ implode("\n", $industry['facilities'] ?? []) }}</textarea>
                </div>
                <div>
                    <label class="tl-label">Local Recommendations (Name: Note)</label>
                    <textarea name="local_recommendations_text" rows="2" class="tl-input mt-1 text-xs">{{ collect($industry['local_recommendations'] ?? [])->map(fn ($r) => ($r['name'] ?? '') . (!empty($r['note']) ? ': ' . $r['note'] : ''))->implode("\n") }}</textarea>
                </div>
                <div class="space-y-1.5 text-xs">
                    <label class="flex items-center gap-2"><input type="checkbox" name="housekeeping_enabled" value="1" @checked($industry['housekeeping_enabled'] ?? true)> Enable Housekeeping Requests</label>
                    <label class="flex items-center gap-2"><input type="checkbox" name="room_service_enabled" value="1" @checked($industry['room_service_enabled'] ?? true)> Enable Room Service Requests</label>
                    <label class="flex items-center gap-2"><input type="checkbox" name="maintenance_enabled" value="1" @checked($industry['maintenance_enabled'] ?? true)> Enable Maintenance Requests</label>
                </div>
                <button type="submit" class="tl-btn-primary w-full">Save Hotel Config</button>
            </form>
        </div>
    </div>

    {{-- Right: Active Stays + Service Requests --}}
    <div class="space-y-6 lg:col-span-8">
        <div class="tl-card">
            <div class="border-b border-stone-100 px-5 py-4">
                <h2 class="text-sm font-bold text-stone-950">Stay-Verified Guest Requests</h2>
            </div>
            <div class="divide-y divide-stone-100">
                @forelse ($requests as $req)
                    <div class="flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="rounded bg-stone-900 px-2 py-0.5 font-mono text-[11px] font-bold text-white">Room {{ $req->room_number }}</span>
                                <span class="rounded bg-emerald-50 px-2 py-0.5 text-[11px] font-bold uppercase text-emerald-800">{{ str_replace('_', ' ', $req->request_type) }}</span>
                                <span class="text-xs text-stone-400">{{ $req->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="mt-1.5 text-sm font-bold text-stone-950">{{ $req->title }}</p>
                            @if ($req->details)
                                <p class="text-xs text-stone-600">{{ $req->details }}</p>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('merchant.hotel.requests.update', $req) }}" class="flex items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="rounded-lg border border-stone-200 px-2.5 py-1.5 text-xs">
                                <option value="pending" @selected($req->status === 'pending')>Pending</option>
                                <option value="accepted" @selected($req->status === 'accepted')>Accepted</option>
                                <option value="in_progress" @selected($req->status === 'in_progress')>In Progress</option>
                                <option value="completed" @selected($req->status === 'completed')>Completed</option>
                                <option value="cancelled" @selected($req->status === 'cancelled')>Cancelled</option>
                            </select>
                            <button type="submit" class="tl-btn-dark py-1.5 text-xs">Save</button>
                        </form>
                    </div>
                @empty
                    <p class="p-8 text-center text-xs text-stone-500">No guest service requests yet.</p>
                @endforelse
            </div>
        </div>

        <div class="tl-card">
            <div class="border-b border-stone-100 px-5 py-4">
                <h2 class="text-sm font-bold text-stone-950">Active &amp; Recent Room Stays</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-100 text-left text-xs">
                    <thead class="bg-stone-50 font-bold uppercase text-stone-500">
                        <tr>
                            <th class="px-5 py-3">Room</th>
                            <th class="px-5 py-3">Guest</th>
                            <th class="px-5 py-3">Stay Access Code</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($stays as $s)
                            <tr>
                                <td class="px-5 py-3 font-mono font-bold">{{ $s->room_number }}</td>
                                <td class="px-5 py-3 font-semibold text-stone-900">{{ $s->guest_name }}</td>
                                <td class="px-5 py-3 font-mono font-bold text-emerald-700">{{ $s->stay_access_code }}</td>
                                <td class="px-5 py-3 uppercase font-semibold">{{ $s->status }}</td>
                                <td class="px-5 py-3 text-right">
                                    @if ($s->status === 'active')
                                        <form method="POST" action="{{ route('merchant.hotel.stays.checkout', $s) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border border-stone-200 px-2.5 py-1 font-semibold hover:bg-stone-50">Check Out</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
