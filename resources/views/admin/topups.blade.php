@extends('layouts.app')
@section('title', 'Top ups · Servora admin')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-10">
    <h1 class="text-3xl font-extrabold text-slate-900">Top ups</h1>
    <p class="mt-1 text-sm text-slate-500">A user paid by bank transfer (DuitNow {{ config('servora.bank_transfer.number') }}) or by the {{ config('servora.ewallet.name') }} QR code and uploaded a payment screenshot. Check that the money arrived in the account, then approve to add it to their wallet, or reject with a reason.</p>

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
        @foreach([null => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $value => $label)
            <a href="{{ route('admin.topups.index', $value ? ['filter' => $value] : []) }}"
               class="rounded-xl px-4 py-2 text-sm font-semibold {{ (string) request('filter') === (string) $value ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="mt-6 space-y-4">
        @forelse($topups as $t)
            <div class="card p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-extrabold text-slate-900">{{ $t->user->name }} <span class="badge {{ $t->statusClasses() }}">{{ $t->statusLabel() }}</span></p>
                        <p class="text-xs text-slate-500"><span class="capitalize">{{ $t->user->role }}</span> · {{ $t->methodLabel() }} · {{ $t->created_at->format('d M Y, H:i') }}</p>
                    </div>
                    <p class="text-2xl font-extrabold text-amber-600">RM {{ $t->amount }}</p>
                </div>

                <div class="mt-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Payment screenshot</p>
                    @if($t->isImage())
                        <a href="{{ $t->proofUrl() }}" target="_blank" rel="noopener"><img src="{{ $t->proofUrl() }}" alt="Payment screenshot" class="mt-1 max-h-72 rounded-xl ring-1 ring-slate-200"></a>
                    @else
                        <a href="{{ $t->proofUrl() }}" target="_blank" rel="noopener" class="mt-1 inline-block rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 underline">📎 {{ $t->proof_name }}</a>
                    @endif
                </div>

                @if($t->status === 'pending')
                    <div class="mt-4 grid gap-4 lg:grid-cols-2">
                        <form method="POST" action="{{ route('admin.topups.approve', $t) }}" onsubmit="return confirm('Add RM {{ $t->amount }} to {{ addslashes($t->user->name) }}\'s wallet? Only do this after the money arrived.')">
                            @csrf
                            <button class="w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-700">Approve: add RM {{ $t->amount }} to wallet</button>
                        </form>
                        <form method="POST" action="{{ route('admin.topups.reject', $t) }}" class="space-y-2" onsubmit="return confirm('Reject this top up? Nothing is added to the wallet.')">
                            @csrf
                            <label class="label" for="reject-{{ $t->id }}">Why is it rejected? (required)</label>
                            <input class="input" id="reject-{{ $t->id }}" name="note" required minlength="5" maxlength="255" placeholder="e.g. No payment of RM {{ $t->amount }} was received.">
                            <button class="w-full rounded-xl border border-red-300 bg-white px-4 py-2.5 text-sm font-bold text-red-600 hover:bg-red-50">Reject</button>
                        </form>
                    </div>
                @else
                    <p class="mt-3 text-xs text-slate-500">
                        {{ ucfirst($t->status) }} by {{ $t->reviewer?->name ?? 'admin' }} · {{ $t->reviewed_at?->format('d M Y, H:i') }}
                        @if($t->admin_note) · Note: {{ $t->admin_note }} @endif
                    </p>
                @endif
            </div>
        @empty
            <div class="card p-10 text-center text-slate-500">No top ups here yet.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $topups->links() }}</div>
</div>
@endsection
