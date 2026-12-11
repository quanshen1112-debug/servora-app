@extends('layouts.app')
@section('title', 'Users · Servora admin')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-10">
    <h1 class="text-3xl font-extrabold text-slate-900">Users</h1>
    <p class="mt-1 text-sm text-slate-500">Suspend accounts that break the rules. Suspended users cannot log in and providers are hidden from the directory.</p>
    <p class="mt-1 text-xs text-slate-400">The admin role cannot be chosen on the sign-up page. To make someone an admin, use "Make admin" on a customer below (you confirm with your own password), or the command <code class="rounded bg-slate-100 px-1">php artisan servora:make-admin email</code>.</p>

    <div class="mt-4">@include('partials.errors')</div>

    <form method="GET" class="mt-6 flex flex-wrap items-end gap-3">
        <div class="min-w-[14rem] flex-1">
            <label class="label" for="q">Search</label>
            <input class="input" id="q" name="q" value="{{ request('q') }}" placeholder="Name or email">
        </div>
        <div>
            <label class="label" for="role">Role</label>
            <select class="input" id="role" name="role">
                <option value="">All</option>
                @foreach(['customer' => 'Customers', 'provider' => 'Providers', 'admin' => 'Admins'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('role') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn-primary">Filter</button>
    </form>

    <div class="card mt-6 overflow-x-auto">
        <table class="w-full min-w-[40rem] text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">State</th>
                    <th class="px-4 py-3">Joined</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($users as $u)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-800">{{ $u->name }}</p>
                            <p class="text-xs text-slate-500">{{ $u->email }}</p>
                        </td>
                        <td class="px-4 py-3 capitalize text-slate-600">{{ $u->role }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $u->state ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $u->created_at->format('d M Y') }}</td>
                        <td class="px-4 py-3">
                            <span class="badge {{ $u->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">{{ $u->is_active ? 'Active' : 'Suspended' }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if($u->role === 'customer' && $u->is_active)
                                <form method="POST" action="{{ route('admin.users.make-admin', $u) }}" class="mb-2 flex items-center justify-end gap-2" onsubmit="return confirm('Make {{ addslashes($u->name) }} an ADMIN? They will be able to see all chats, payments and users.')">
                                    @csrf
                                    <input type="password" name="admin_password" required placeholder="Your password" autocomplete="current-password" class="w-32 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                    <button class="text-sm font-semibold text-violet-700 hover:underline">Make admin</button>
                                </form>
                            @elseif($u->role === 'admin' && $u->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.remove-admin', $u) }}" class="flex items-center justify-end gap-2" onsubmit="return confirm('Remove the admin role from {{ addslashes($u->name) }}?')">
                                    @csrf
                                    <input type="password" name="admin_password" required placeholder="Your password" autocomplete="current-password" class="w-32 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                    <button class="text-sm font-semibold text-red-600 hover:underline">Remove admin</button>
                                </form>
                            @endif
                            @if($u->role !== 'admin' && $u->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.toggle', $u) }}" class="flex items-center justify-end gap-2" onsubmit="return confirm('{{ $u->is_active ? 'Suspend' : 'Reactivate' }} {{ addslashes($u->name) }}?')">
                                    @csrf
                                    @if($u->is_active)
                                        <input name="reason" maxlength="255" placeholder="Reason (optional)" class="w-36 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                    @elseif($u->suspension_reason)
                                        <span class="max-w-[12rem] truncate text-xs text-slate-400" title="{{ $u->suspension_reason }}">{{ $u->suspension_reason }}</span>
                                    @endif
                                    <button class="text-sm font-semibold {{ $u->is_active ? 'text-red-600' : 'text-brand-700' }} hover:underline">{{ $u->is_active ? 'Suspend' : 'Reactivate' }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $users->links() }}</div>
</div>
@endsection
