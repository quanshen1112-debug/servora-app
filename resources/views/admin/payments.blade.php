@extends('layouts.app')
@section('title', 'Payments · Servora admin')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-10">
    <h1 class="text-3xl font-extrabold text-slate-900">Payments</h1>
    <p class="mt-1 text-sm text-slate-500">Servora holds the customer's money until the job is confirmed. A customer who wants a refund must give a reason, and you approve or reject it here.</p>

    <div class="mt-4">@include('partials.errors')</div>

    <div class="mt-2 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Held by Servora</p>
            <p class="mt-1 text-3xl font-extrabold text-amber-600">RM {{ $totals['held'] }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Released to providers</p>
            <p class="mt-1 text-3xl font-extrabold text-emerald-600">RM {{ $totals['released'] - $totals['commission'] }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Commission earned</p>
            <p class="mt-1 text-3xl font-extrabold text-coral-600">RM {{ $totals['commission'] }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ config('servora.commission_rate') }}% of completed jobs</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Refunded</p>
            <p class="mt-1 text-3xl font-extrabold text-violet-600">RM {{ $totals['refunded'] }}</p>
        </div>
    </div>


    {{-- Refund requests waiting for the admin --}}
    @if($requests->isNotEmpty())
        <section class="mt-8" id="refund-requests">
            <h2 class="text-lg font-extrabold text-slate-900">Refund requests to review <span class="ml-1 rounded-full bg-red-600 px-2 py-0.5 text-xs font-bold text-white">{{ $requests->count() }}</span></h2>
            <p class="text-sm text-slate-500">Read the customer's reason (and the chat if you need more detail), then approve or reject. Rejecting needs a short note the customer will see.</p>

            <div class="mt-4 space-y-4">
                @foreach($requests as $r)
                    <div class="card border-amber-300 p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-extrabold text-slate-900">{{ $r->customer->name }} <span class="text-slate-400">→</span> {{ $r->provider->name }}</p>
                                <p class="text-xs text-slate-500">{{ $r->skill?->name ?? 'Service' }} · requested {{ $r->refund_requested_at?->diffForHumans() }}</p>
                            </div>
                            <p class="text-2xl font-extrabold text-amber-600">RM {{ $r->agreed_price }}</p>
                        </div>

                        <div class="mt-3 rounded-xl bg-amber-50 p-4 ring-1 ring-amber-200">
                            <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Customer's reason</p>
                            <p class="mt-1 whitespace-pre-line break-words text-sm text-slate-800">{{ $r->refund_reason }}</p>
                            @include('partials.refund-evidence', ['files' => $r->refundAttachments])
                        </div>

                        <div class="mt-4 grid gap-4 lg:grid-cols-2">
                            <form method="POST" action="{{ route('admin.payments.refund.approve', $r) }}" class="space-y-2" onsubmit="return confirm('Approve the refund of RM {{ $r->agreed_price }} to {{ addslashes($r->customer->name) }}? The job will be cancelled.')">
                                @csrf
                                <label class="label" for="approve-note-{{ $r->id }}">Note to the customer (optional)</label>
                                <input class="input" id="approve-note-{{ $r->id }}" name="note" maxlength="500" placeholder="e.g. Provider did not arrive.">
                                <button class="w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-700">Approve refund</button>
                            </form>

                            <form method="POST" action="{{ route('admin.payments.refund.reject', $r) }}" class="space-y-2" onsubmit="return confirm('Reject this refund request? The money stays held.')">
                                @csrf
                                <label class="label" for="reject-note-{{ $r->id }}">Why is it rejected? (required)</label>
                                <input class="input" id="reject-note-{{ $r->id }}" name="note" required minlength="5" maxlength="500" placeholder="e.g. The job was completed as agreed.">
                                <button class="w-full rounded-xl border border-red-300 bg-white px-4 py-2.5 text-sm font-bold text-red-600 hover:bg-red-50">Reject request</button>
                            </form>
                        </div>

                        <a href="{{ route('admin.chats.show', $r) }}" class="mt-3 inline-block text-sm font-semibold text-brand-700 hover:underline">Read the chat →</a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <div class="mt-8 flex flex-wrap gap-2">
        @foreach([null => 'All', 'requests' => 'Refund requests', 'held' => 'Held', 'released' => 'Released', 'refunded' => 'Refunded'] as $value => $label)
            <a href="{{ route('admin.payments.index', $value ? ['filter' => $value] : []) }}"
               class="rounded-xl px-4 py-2 text-sm font-semibold {{ (string) request('filter') === (string) $value ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="card mt-6 overflow-x-auto">
        <table class="w-full min-w-[40rem] text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Customer → Provider</th>
                    <th class="px-4 py-3">Service</th>
                    <th class="px-4 py-3 text-right">Amount</th>
                    <th class="px-4 py-3 text-right">Commission</th>
                    <th class="px-4 py-3">Payment</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($payments as $c)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-800">{{ $c->customer->name }} <span class="text-slate-400">→</span> {{ $c->provider->name }}</p>
                            <p class="text-xs text-slate-500">{{ $c->updated_at->diffForHumans() }}</p>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $c->skill?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-right font-bold text-slate-800">RM {{ $c->agreed_price }}</td>
                        <td class="px-4 py-3 text-right text-slate-500">{{ $c->payment_status === 'released' ? 'RM ' . $c->effectiveCommission() : '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="badge {{ $c->paymentClasses() }}">{{ $c->paymentLabel() }}</span>
                            @if($c->hasPendingRefund())
                                <p class="mt-1"><span class="badge bg-red-100 text-red-700">Refund requested</span></p>
                            @elseif($c->refund_status === 'approved')
                                <p class="mt-1 text-xs text-violet-700">Refund approved</p>
                            @elseif($c->refund_status === 'rejected')
                                <p class="mt-1 text-xs text-slate-500">Refund rejected</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-3">
                                <a href="{{ route('admin.chats.show', $c) }}" class="font-semibold text-brand-700 hover:underline">View chat</a>
                                @if($c->hasPendingRefund())
                                    <a href="#refund-requests" class="rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-bold text-white hover:bg-amber-600">Review request</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">No payments found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $payments->links() }}</div>
</div>
@endsection
