@extends('layouts.app')
@section('title', 'Flagged chats · Servora admin')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-10">
    <h1 class="text-3xl font-extrabold text-slate-900">Flagged chat messages</h1>
    <p class="mt-1 text-sm text-slate-500">The safety checker reads every chat message and flags possible scams or unsafe behaviour. It never blocks anyone: you decide what is a real problem.</p>

    <p class="mt-3 text-xs font-semibold text-slate-500">
        Checker:
        @if($guardOn)
            <span class="badge bg-emerald-100 text-emerald-700">Rules ✔ on</span>
            @if($aiOn)
                <span class="badge bg-emerald-100 text-emerald-700">AI ✔ on</span>
            @else
                <span class="badge bg-slate-200 text-slate-600">AI off (add ANTHROPIC_API_KEY to turn on)</span>
            @endif
        @else
            <span class="badge bg-red-100 text-red-700">Switched off</span>
        @endif
    </p>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Waiting for review</p>
            <p class="mt-1 text-3xl font-extrabold {{ $stats['open'] ? 'text-coral-600' : 'text-slate-900' }}">{{ $stats['open'] }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">High risk (open)</p>
            <p class="mt-1 text-3xl font-extrabold {{ $stats['high'] ? 'text-red-600' : 'text-slate-900' }}">{{ $stats['high'] }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Confirmed</p>
            <p class="mt-1 text-3xl font-extrabold text-red-600">{{ $stats['confirmed'] }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">False alarms</p>
            <p class="mt-1 text-3xl font-extrabold text-slate-500">{{ $stats['dismissed'] }}</p>
        </div>
    </div>

    <div class="mt-6 flex flex-wrap gap-2">
        @foreach(['open' => 'Open', 'confirmed' => 'Confirmed', 'dismissed' => 'False alarms', 'all' => 'All'] as $value => $label)
            <a href="{{ route('admin.flags.index', ['filter' => $value]) }}"
               class="rounded-xl px-4 py-2 text-sm font-semibold {{ $filter === $value ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="card mt-6 overflow-x-auto">
        <table class="w-full min-w-[48rem] text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Risk</th>
                    <th class="px-4 py-3">Message</th>
                    <th class="px-4 py-3">Why it was flagged</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($flags as $flag)
                    @php $sender = $flag->message?->sender; @endphp
                    <tr class="align-top hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <span class="badge {{ $flag->riskClasses() }}">{{ ucfirst($flag->risk) }}</span>
                            <p class="mt-1 text-xs text-slate-400">{{ $flag->sourceLabel() }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-800">
                                {{ $sender?->name ?? 'Unknown' }}
                                <span class="text-xs font-normal capitalize text-slate-500">· {{ $sender?->role }}</span>
                                @if($sender && ! $sender->is_active)<span class="badge bg-red-100 text-red-700">Suspended</span>@endif
                            </p>
                            <p class="mt-1 whitespace-pre-line break-words rounded-lg bg-slate-100 px-3 py-2 text-slate-700">“{{ $flag->message?->body }}”</p>
                            <p class="mt-1 text-xs text-slate-400">
                                {{ $flag->conversation->customer->name }} ↔ {{ $flag->conversation->provider->name }} · {{ $flag->created_at->format('d M, H:i') }} ·
                                <a class="font-semibold text-brand-700 hover:underline" href="{{ route('admin.chats.show', $flag->conversation_id) . '#m' . $flag->message_id }}">Open chat</a>
                            </p>
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            <ul class="list-inside list-disc space-y-0.5 text-xs">
                                @foreach($flag->reasons ?? [] as $reason)
                                    <li>{{ $reason }}</li>
                                @endforeach
                            </ul>
                        </td>
                        <td class="px-4 py-3">
                            @if($flag->status === 'open')
                                <div class="flex flex-col items-end gap-2">
                                    <form method="POST" action="{{ route('admin.flags.confirm', $flag) }}" onsubmit="return confirm('Confirm this is a real problem? {{ addslashes($sender?->name ?? 'The sender') }} will be suspended.')">
                                        @csrf
                                        <button class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-red-700">Confirm &amp; suspend</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.flags.dismiss', $flag) }}">
                                        @csrf
                                        <button class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-bold text-slate-600 hover:bg-slate-50">False alarm</button>
                                    </form>
                                </div>
                            @else
                                <div class="text-right">
                                    <span class="badge {{ $flag->statusClasses() }}">{{ $flag->status === 'confirmed' ? 'Confirmed' : 'False alarm' }}</span>
                                    @if($flag->reviewed_at)
                                        <p class="mt-1 text-xs text-slate-400">{{ $flag->reviewed_at->format('d M, H:i') }}{{ $flag->reviewer ? ' · ' . $flag->reviewer->name : '' }}</p>
                                    @endif
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-10 text-center text-slate-500">No flagged messages here. 🎉</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $flags->links() }}</div>
</div>
@endsection
