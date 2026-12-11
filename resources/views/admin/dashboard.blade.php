@extends('layouts.app')
@section('title', 'Admin dashboard · Servora')

@section('content')
@php
    $maxState = max(1, (int) ($demandByState->max('total') ?? 1));
    $maxSkill = max(1, (int) ($demandBySkill->max('total') ?? 1));
@endphp
<div class="mx-auto max-w-6xl px-4 py-10">
    <h1 class="text-3xl font-extrabold text-slate-900">Admin dashboard</h1>
    <p class="mt-1 text-sm text-slate-500">Platform overview, rankings and demand across Malaysia.</p>

    {{-- Stats --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach([
            ['Customers', $stats['customers'], 'text-slate-900'],
            ['Providers', $stats['providers'], 'text-slate-900'],
            ['Conversations', $stats['conversations'], 'text-slate-900'],
            ['Deals made', $stats['deals'], 'text-sky-600'],
            ['Jobs completed', $stats['completed'], 'text-emerald-600'],
            ['Average rating', $stats['avg_rating'] ?: '—', 'text-amber-500'],
            ['Money held', 'RM ' . $stats['held'], 'text-violet-600'],
            ['Commission earned', 'RM ' . $stats['commission'], 'text-coral-600'],
            ['Money in wallets', 'RM ' . $stats['wallet_total'], 'text-brand-700'],
        ] as [$label, $value, $color])
            <div class="card p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</p>
                <p class="mt-1 text-3xl font-extrabold {{ $color }}">{{ $value }}</p>
            </div>
        @endforeach
        <a href="{{ route('admin.providers.index', ['filter' => 'pending']) }}" class="card p-5 transition hover:border-amber-400 hover:shadow-md">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Licences to verify</p>
            <p class="mt-1 text-3xl font-extrabold {{ $stats['pending_licenses'] ? 'text-coral-600' : 'text-slate-900' }}">{{ $stats['pending_licenses'] }}</p>
        </a>
        <a href="{{ route('admin.withdrawals.index', ['filter' => 'pending']) }}" class="card p-5 transition hover:border-amber-400 hover:shadow-md">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Withdrawals to approve</p>
            <p class="mt-1 text-3xl font-extrabold {{ $stats['pending_withdrawals'] ? 'text-coral-600' : 'text-slate-900' }}">{{ $stats['pending_withdrawals'] }}</p>
        </a>
        <a href="{{ route('admin.payments.index', ['filter' => 'requests']) }}" class="card p-5 transition hover:border-amber-400 hover:shadow-md">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Refund requests to review</p>
            <p class="mt-1 text-3xl font-extrabold {{ $stats['refund_requests'] ? 'text-coral-600' : 'text-slate-900' }}">{{ $stats['refund_requests'] }}</p>
        </a>
        <a href="{{ route('admin.support.index') }}" class="card p-5 transition hover:border-amber-400 hover:shadow-md">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Customer service messages</p>
            <p class="mt-1 text-3xl font-extrabold {{ $stats['open_tickets'] ? 'text-coral-600' : 'text-slate-900' }}">{{ $stats['open_tickets'] }}</p>
        </a>
        <a href="{{ route('admin.flags.index') }}" class="card p-5 transition hover:border-amber-400 hover:shadow-md">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Flagged chat messages</p>
            <p class="mt-1 text-3xl font-extrabold {{ $stats['open_flags'] ? 'text-coral-600' : 'text-slate-900' }}">{{ $stats['open_flags'] }}</p>
        </a>
        <a href="{{ route('admin.chats.index') }}" class="card p-5 transition hover:border-brand-400 hover:shadow-md">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Chat monitor</p>
            <p class="mt-1 text-lg font-extrabold text-brand-700">Open conversations →</p>
        </a>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">

        {{-- Top providers --}}
        <section class="card p-6">
            <h2 class="font-extrabold text-slate-900">Top service providers</h2>
            <p class="text-xs text-slate-400">Ranked by weighted rating (rating balanced with number of reviews).</p>

            @forelse($topProviders as $i => $p)
                <div class="mt-4 flex items-center gap-3">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full text-sm font-extrabold {{ $i === 0 ? 'bg-amber-100 text-amber-700' : ($i === 1 ? 'bg-slate-200 text-slate-600' : ($i === 2 ? 'bg-orange-100 text-orange-700' : 'bg-slate-100 text-slate-500')) }}">{{ $i + 1 }}</span>
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('providers.show', $p->id) }}" class="block truncate font-semibold text-slate-800 hover:text-brand-700">
                            {{ $p->user->name }}
                            @if($p->license_verified)<span class="text-emerald-600" title="Verified licence">✔</span>@endif
                        </a>
                        <p class="truncate text-xs text-slate-500">{{ $p->state }} · {{ $p->completed_jobs_count }} jobs · efficiency {{ number_format($p->reviews_avg_efficiency_rating, 1) }}</p>
                    </div>
                    <div class="text-right">
                        <p class="font-extrabold text-slate-900">{{ number_format($p->reviews_avg_rating, 1) }} <span class="text-amber-400">★</span></p>
                        <p class="text-xs text-slate-400">{{ $p->reviews_count }} {{ \Illuminate\Support\Str::plural('review', $p->reviews_count) }}</p>
                    </div>
                </div>
            @empty
                <p class="mt-4 text-sm text-slate-500">No reviews yet, so there is nothing to rank.</p>
            @endforelse
        </section>

        {{-- Demand by area --}}
        <section class="card p-6">
            <h2 class="font-extrabold text-slate-900">Highest demand by area</h2>
            <p class="text-xs text-slate-400">Customer requests per state, with providers available there.</p>

            @forelse($demandByState as $row)
                @php $supply = $supplyByState[$row->state] ?? 0; @endphp
                <div class="mt-4">
                    <div class="flex items-baseline justify-between text-sm">
                        <span class="font-semibold text-slate-800">{{ $row->state }}</span>
                        <span class="text-slate-500">
                            <strong class="text-slate-800">{{ $row->total }}</strong> requests ·
                            <span class="{{ $supply < 2 ? 'font-semibold text-coral-600' : '' }}">{{ $supply }} {{ \Illuminate\Support\Str::plural('provider', $supply) }}</span>
                        </span>
                    </div>
                    <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-brand-500" style="width: {{ round($row->total / $maxState * 100) }}%"></div>
                    </div>
                </div>
            @empty
                <p class="mt-4 text-sm text-slate-500">No requests yet.</p>
            @endforelse
            <p class="mt-4 text-xs text-slate-400">Orange provider counts mean few providers for that demand: a good area to recruit in.</p>
        </section>

        {{-- Demand by service --}}
        <section class="card p-6">
            <h2 class="font-extrabold text-slate-900">Most requested services</h2>
            @forelse($demandBySkill as $row)
                <div class="mt-4">
                    <div class="flex items-baseline justify-between text-sm">
                        <span class="font-semibold text-slate-800">{{ $row->name }}</span>
                        <span class="font-bold text-slate-800">{{ $row->total }}</span>
                    </div>
                    <div class="mt-1.5 h-2.5 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-coral-500" style="width: {{ round($row->total / $maxSkill * 100) }}%"></div>
                    </div>
                </div>
            @empty
                <p class="mt-4 text-sm text-slate-500">No requests yet.</p>
            @endforelse
        </section>

        {{-- Recent chats --}}
        <section class="card p-6">
            <div class="flex items-center justify-between">
                <h2 class="font-extrabold text-slate-900">Latest conversations</h2>
                <a href="{{ route('admin.chats.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">View all</a>
            </div>
            @forelse($recent as $c)
                <a href="{{ route('admin.chats.show', $c) }}" class="mt-3 flex items-center justify-between gap-3 rounded-xl border border-slate-100 p-3 transition hover:bg-slate-50">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-800">{{ $c->customer->name }} ↔ {{ $c->provider->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $c->skill?->name ?? 'General' }} · {{ $c->updated_at->diffForHumans() }}</p>
                    </div>
                    <span class="badge shrink-0 {{ $c->statusClasses() }}">{{ $c->statusLabel() }}</span>
                </a>
            @empty
                <p class="mt-4 text-sm text-slate-500">No conversations yet.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection
