@extends('layouts.dashboard')

@section('title', 'Platform Users — TapLoop Admin')
@section('page_title', 'Platform Users Directory')
@section('page_subtitle', 'Inspect owners, branch managers, staff, and registered loyalty customers.')

@section('content')
<div class="rounded-3xl border border-stone-200/90 bg-white shadow-2xs">
    <div class="flex flex-col gap-3 border-b border-stone-100 p-5 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm font-bold text-stone-900">{{ $users->total() }} total users</p>
        <form method="GET" action="{{ route('admin.users') }}" class="flex flex-wrap gap-2">
            <input type="text" name="search" value="{{ $search }}" placeholder="Name, email, phone..." class="rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-xs">
            <select name="role" class="rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-xs">
                <option value="all" @selected($role === 'all')>All roles</option>
                <option value="super_admin" @selected($role === 'super_admin')>Super Admin</option>
                <option value="business_owner" @selected($role === 'business_owner')>Business Owner</option>
                <option value="branch_manager" @selected($role === 'branch_manager')>Branch Manager</option>
                <option value="staff" @selected($role === 'staff')>Staff</option>
                <option value="customer" @selected($role === 'customer')>Customer</option>
            </select>
            <button type="submit" class="rounded-xl bg-stone-950 px-4 py-2 text-xs font-semibold text-white">Filter</button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-stone-100 text-left text-sm">
            <thead class="bg-stone-50 text-[11px] font-bold uppercase text-stone-500">
                <tr>
                    <th class="px-5 py-3.5">User</th>
                    <th class="px-5 py-3.5">Role</th>
                    <th class="px-5 py-3.5">Tenant</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @foreach ($users as $u)
                    <tr>
                        <td class="px-5 py-3.5">
                            <p class="font-bold text-stone-900">{{ $u->name }}</p>
                            <p class="text-xs text-stone-500">{{ $u->email }} {{ $u->phone ? '· ' . $u->phone : '' }}</p>
                        </td>
                        <td class="px-5 py-3.5 text-xs font-semibold">{{ $u->role->label() }}</td>
                        <td class="px-5 py-3.5 text-xs text-stone-600">{{ $u->tenant?->name ?? 'Platform / Wallet' }}</td>
                        <td class="px-5 py-3.5">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $u->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                {{ $u->is_active ? 'Active' : 'Suspended' }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            @if ($u->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.toggle', $u) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-lg border border-stone-200 px-3 py-1.5 text-xs font-semibold hover:bg-stone-50">
                                        {{ $u->is_active ? 'Suspend' : 'Activate' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if ($users->hasPages())
        <div class="border-t border-stone-100 px-5 py-3">{{ $users->links() }}</div>
    @endif
</div>
@endsection
