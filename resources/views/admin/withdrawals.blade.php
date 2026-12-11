@extends('layouts.app')
@section('title', 'Withdrawals · Servora admin')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-10">
    <h1 class="text-3xl font-extrabold text-slate-900">Withdrawals</h1>
    <p class="mt-1 text-sm text-slate-500">Customers and providers ask to move wallet money to their bank. Approve to mark the transfer as done, or reject to return the money to their wallet.</p>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Waiting for you</p>
            <p class="mt-1 text-3xl font-extrabold {{ $totals['pending_count'] ? 'text-coral-600' : 'text-slate-900' }}">{{ $totals['pending_count'] }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Pending amount</p>
            <p class="mt-1 text-3xl font-extrabold text-amber-600">RM {{ $totals['pending_amount'] }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Approved total</p>
            <p class="mt-1 text-3xl font-extrabold text-emerald-600">RM {{ $totals['approved'] }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Rejected total</p>
            <p class="mt-1 text-3xl font-extrabold text-slate-500">RM {{ $totals['rejected'] }}</p>
        </div>
    </div>

    <div class="mt-6 flex flex-wrap gap-2">
        @foreach([null => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'] as $value => $label)
            <a href="{{ route('admin.withdrawals.index', $value ? ['filter' => $value] : []) }}"
               class="rounded-xl px-4 py-2 text-sm font-semibold {{ (string) request('filter') === (string) $value ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="card mt-6 overflow-x-auto">
        <table class="w-full min-w-[44rem] text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Requested by</th>
                    <th class="px-4 py-3 text-right">Amount</th>
                    <th class="px-4 py-3">Bank account</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($withdrawals as $w)
                    <tr class="align-top hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-800">{{ $w->user->name }}</p>
                            <p class="text-xs capitalize text-slate-500">{{ $w->user->role }} · {{ $w->created_at->format('d M Y, H:i') }}</p>
                        </td>
                        <td class="px-4 py-3 text-right font-extrabold text-slate-900">RM {{ $w->amount }}</td>
                        <td class="px-4 py-3 text-slate-600">
                            <p class="font-semibold">{{ $w->bank_name }}</p>
                            <p class="text-xs">{{ $w->account_holder }} · {{ $w->maskedAccount() }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <span class="badge {{ $w->statusClasses() }}">{{ $w->statusLabel() }}</span>
                            @if($w->processed_at)
                                <p class="mt-1 text-xs text-slate-400">{{ $w->processed_at->format('d M, H:i') }}{{ $w->processor ? ' · ' . $w->processor->name : '' }}</p>
                            @endif
                            @if($w->admin_note)
                                <p class="mt-1 text-xs text-slate-500">Note: {{ $w->admin_note }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($w->status === 'pending')
                                <div class="flex flex-col items-end gap-2">
                                    <form method="POST" action="{{ route('admin.withdrawals.approve', $w) }}" onsubmit="return confirm('Approve RM {{ $w->amount }} for {{ addslashes($w->user->name) }}?')">
                                        @csrf
                                        <button class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700">Approve</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.withdrawals.reject', $w) }}" class="flex items-center gap-2" onsubmit="return confirm('Reject and return RM {{ $w->amount }} to their wallet?')">
                                        @csrf
                                        <input name="note" maxlength="255" placeholder="Reason (optional)" class="w-36 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                        <button class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-bold text-red-600 hover:bg-red-50">Reject</button>
                                    </form>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">No withdrawal requests.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $withdrawals->links() }}</div>
</div>
@endsection
