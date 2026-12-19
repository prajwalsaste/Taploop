@extends('layouts.dashboard')

@section('title', 'Team & Staff — TapLoop')
@section('page_title', 'Team & Counter Staff')
@section('page_subtitle', 'Invite Branch Managers and Staff scoped strictly to your business.')

@section('content')
<div class="grid gap-6 lg:grid-cols-12">
    <div class="tl-card p-6 lg:col-span-4">
        <h2 class="text-base font-bold text-stone-950">Add Team Member</h2>
        @if ($errors->any())
            <div class="mt-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('merchant.team.store') }}" class="mt-4 space-y-4">
            @csrf
            <div>
                <label class="tl-label">Full Name</label>
                <input name="name" type="text" required class="tl-input mt-1.5">
            </div>
            <div>
                <label class="tl-label">Work Email</label>
                <input name="email" type="email" required class="tl-input mt-1.5">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="tl-label">Role</label>
                    <select name="role" class="tl-input mt-1.5">
                        <option value="staff">Staff</option>
                        @if (auth()->user()->isBusinessOwner())
                            <option value="branch_manager">Branch Manager</option>
                        @endif
                    </select>
                </div>
                <div>
                    <label class="tl-label">Branch</label>
                    <select name="branch_id" class="tl-input mt-1.5">
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="tl-label">Temporary Password</label>
                <input name="password" type="password" required minlength="8" class="tl-input mt-1.5">
            </div>
            <button type="submit" class="tl-btn-dark w-full py-2.5">
                Add Team Member
            </button>
        </form>
    </div>

    <div class="tl-card overflow-hidden lg:col-span-8">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-stone-100 text-left text-sm">
                <thead class="bg-stone-50 text-xs font-semibold uppercase tracking-wider text-stone-500">
                    <tr>
                        <th class="px-5 py-3.5">Member</th>
                        <th class="px-5 py-3.5">Role</th>
                        <th class="px-5 py-3.5">Branch</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($members as $member)
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-bold text-slate-900">{{ $member->name }}</p>
                                <p class="text-xs text-slate-500">{{ $member->email }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ $member->role->label() }}</span>
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-600">{{ $member->branch?->name ?? 'All Branches' }}</td>
                            <td class="px-5 py-4">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $member->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $member->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                @if ($member->id !== auth()->id())
                                    <form method="POST" action="{{ route('merchant.team.toggle', $member) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                            {{ $member->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">You</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
