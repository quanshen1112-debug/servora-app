@extends('layouts.app')
@section('title', 'Earnings · Servora')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-10">
    <a href="{{ route('provider.dashboard') }}" class="text-sm font-semibold text-brand-700 hover:underline">← Dashboard</a>
    <h1 class="mt-1 text-3xl font-extrabold text-slate-900">Earnings</h1>
    <p class="mt-1 text-sm text-slate-500">Customers pay Servora first. The money is released to your <a href="{{ route('wallet.index') }}" class="font-semibold text-brand-700 hover:underline">Servora wallet</a> when the customer confirms the job.</p>

    @if($awaiting > 0)
        <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            {{ $awaiting }} agreed {{ \Illuminate\Support\Str::plural('deal', $awaiting) }} not paid yet. Wait until the customer pays before you start the job.
        </div>
    @endif

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Received</p>
            <p class="mt-1 text-3xl font-extrabold text-emerald-600">RM {{ $totals['released'] }}</p>
            <p class="mt-1 text-xs text-slate-500">After commission</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">On hold</p>
            <p class="mt-1 text-3xl font-extrabold text-amber-600">RM {{ $totals['held'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Paid by customers, waiting for confirmation</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Commission paid</p>
            <p class="mt-1 text-3xl font-extrabold text-slate-900">RM {{ $totals['commission'] }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ config('servora.commission_rate') }}% per completed job</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Refunded</p>
            <p class="mt-1 text-3xl font-extrabold text-violet-600">RM {{ $totals['refunded'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Cancelled jobs</p>
        </div>
    </div>

    <div class="card mt-6 overflow-x-auto">
        <table class="w-full min-w-[40rem] text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Service</th>
                    <th class="px-4 py-3 text-right">Price</th>
                    <th class="px-4 py-3 text-right">Commission</th>
                    <th class="px-4 py-3 text-right">You get</th>
                    <th class="px-4 py-3">Payment</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($payments as $c)
                    @php $refunded = $c->payment_status === 'refunded'; @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-semibold text-slate-800">{{ $c->customer->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $c->skill?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-right text-slate-700">RM {{ $c->agreed_price }}</td>
                        <td class="px-4 py-3 text-right text-slate-500">{{ $refunded ? '—' : 'RM ' . $c->effectiveCommission() }}</td>
                        <td class="px-4 py-3 text-right font-extrabold {{ $refunded ? 'text-slate-400' : 'text-brand-700' }}">{{ $refunded ? '—' : 'RM ' . $c->providerPayout() }}</td>
                        <td class="px-4 py-3"><span class="badge {{ $c->paymentClasses() }}">{{ $c->paymentLabel() }}</span></td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('conversations.show', $c) }}" class="font-semibold text-brand-700 hover:underline">Open chat</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-slate-500">No payments yet. They appear here once a customer pays for an agreed deal.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
