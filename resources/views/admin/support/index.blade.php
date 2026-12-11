@extends('layouts.app')
@section('title', 'Customer service · Servora admin')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-10">
    <h1 class="text-3xl font-extrabold text-slate-900">Customer service</h1>
    <p class="mt-1 text-sm text-slate-500">Messages sent from the login page, including users who were suspended. Open a message to read it, check the user's suspension reason and reply.</p>

    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Waiting for reply</p>
            <p class="mt-1 text-3xl font-extrabold {{ $stats['open'] ? 'text-coral-600' : 'text-slate-900' }}">{{ $stats['open'] }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Answered</p>
            <p class="mt-1 text-3xl font-extrabold text-emerald-600">{{ $stats['answered'] }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Closed</p>
            <p class="mt-1 text-3xl font-extrabold text-slate-500">{{ $stats['closed'] }}</p>
        </div>
    </div>

    <div class="mt-6 flex flex-wrap gap-2">
        @foreach(['open' => 'Waiting', 'answered' => 'Answered', 'closed' => 'Closed', 'all' => 'All'] as $value => $label)
            <a href="{{ route('admin.support.index', ['filter' => $value]) }}"
               class="rounded-xl px-4 py-2 text-sm font-semibold {{ $filter === $value ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="card mt-6 overflow-x-auto">
        <table class="w-full min-w-[40rem] text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">From</th>
                    <th class="px-4 py-3">Subject</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($tickets as $t)
                    <tr class="align-top hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-800">{{ $t->name }}
                                @if($t->userIsOnline())<span class="badge bg-emerald-100 text-emerald-800">● Online</span>@endif
                                @if($t->user && ! $t->user->is_active)<span class="badge bg-red-100 text-red-700">Suspended</span>@endif
                            </p>
                            <p class="text-xs text-slate-500">{{ $t->email }} · {{ $t->created_at->format('d M, H:i') }}</p>
                        </td>
                        <td class="px-4 py-3 text-slate-700">
                            <p class="font-semibold">{{ $t->subject }}</p>
                            <p class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($t->message, 90) }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <span class="badge {{ $t->statusClasses() }}">{{ $t->statusLabel() }}</span>
                            <p class="mt-1 text-xs text-slate-400">{{ $t->code }}</p>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a class="text-sm font-semibold text-brand-700 hover:underline" href="{{ route('admin.support.show', $t) }}">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-10 text-center text-slate-500">No messages here.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $tickets->links() }}</div>
</div>
@endsection

@push('scripts')
<script>
    // New chats appear without pressing refresh.
    setTimeout(() => { if (!document.hidden) window.location.reload(); }, 20000);
</script>
@endpush
