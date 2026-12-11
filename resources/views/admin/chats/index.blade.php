@extends('layouts.app')
@section('title', 'Chat monitor · Servora')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-10">
    <h1 class="text-3xl font-extrabold text-slate-900">Chat monitor</h1>
    <p class="mt-1 text-sm text-slate-500">Read-only view of customer ↔ provider conversations, for safety and dispute handling.</p>

    <form method="GET" class="mt-6 flex flex-wrap items-end gap-3">
        <div class="min-w-[14rem] flex-1">
            <label class="label" for="q">Search by name</label>
            <input class="input" id="q" name="q" value="{{ request('q') }}" placeholder="Customer or provider name">
        </div>
        <div>
            <label class="label" for="status">Status</label>
            <select class="input" id="status" name="status">
                <option value="">All</option>
                @foreach(['negotiating' => 'Negotiating', 'deal' => 'Deal agreed', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn-primary">Filter</button>
    </form>

    <div class="card mt-6 overflow-x-auto">
        <table class="w-full min-w-[40rem] text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Provider</th>
                    <th class="px-4 py-3">Service</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Msgs</th>
                    <th class="px-4 py-3">Last activity</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($conversations as $c)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-semibold text-slate-800">{{ $c->customer->name }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $c->provider->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $c->skill?->name ?? '—' }}</td>
                        <td class="px-4 py-3"><span class="badge {{ $c->statusClasses() }}">{{ $c->statusLabel() }}</span></td>
                        <td class="px-4 py-3 text-right text-slate-600">{{ $c->messages_count }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $c->updated_at->diffForHumans() }}</td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('admin.chats.show', $c) }}" class="font-semibold text-brand-700 hover:underline">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-slate-500">No conversations found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $conversations->links() }}</div>
</div>
@endsection
