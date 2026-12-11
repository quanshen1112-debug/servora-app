@extends('layouts.app')
@section('title', 'Check my reply · Servora')

@section('content')
<div class="mx-auto max-w-xl px-4 py-14">
    <div class="card p-8">
        <h1 class="text-2xl font-extrabold text-slate-900">Check my reply</h1>
        <p class="mt-1 text-sm text-slate-500">Enter your email and the reference code you received (looks like <code>SV-AB12CD</code>).</p>

        <form method="POST" action="{{ route('support.track.check') }}" class="mt-6 space-y-4">
            @csrf
            @include('partials.errors')

            <div>
                <label class="label" for="email">Email</label>
                <input class="input" id="email" type="email" name="email" value="{{ old('email', $ticket?->email ?? $prefillMail) }}" required>
            </div>
            <div>
                <label class="label" for="code">Reference code</label>
                <input class="input uppercase" id="code" name="code" value="{{ old('code', $ticket?->code ?? $prefillCode) }}" required maxlength="20" placeholder="SV-XXXXXX">
            </div>
            <button type="submit" class="btn-primary w-full">Check</button>
        </form>

        @if($ticket)
            <div class="mt-8 space-y-4 border-t border-slate-200 pt-6 text-sm">
                <div class="flex items-center justify-between">
                    <p class="font-extrabold text-slate-900">{{ $ticket->subject }}</p>
                    <span class="badge {{ $ticket->statusClasses() }}">{{ $ticket->statusLabel() }}</span>
                </div>

                @php $ticket->ensureThread(); @endphp
                @foreach($ticket->messages as $m)
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $m->sender_role === 'admin' ? 'Servora customer service' : 'You' }} · {{ $m->created_at->format('d M Y, H:i') }}</p>
                        <p class="mt-1 whitespace-pre-line break-words rounded-xl px-4 py-3 {{ $m->sender_role === 'admin' ? 'bg-brand-50 text-slate-800' : 'bg-slate-100 text-slate-700' }}">{{ $m->body }}</p>
                    </div>
                @endforeach

                @if($ticket->messages->where('sender_role', 'admin')->isEmpty())
                    <p class="text-slate-500">No reply yet. Please check again later.</p>
                @endif
                <p class="text-xs text-slate-400">Want to reply? Open <a class="font-semibold text-brand-700 hover:underline" href="{{ route('support.create') }}">Customer service chat</a> in the same browser you used before.</p>
            </div>
        @endif

        <p class="mt-6 text-center text-sm text-slate-500">
            <a class="font-semibold text-brand-700 hover:underline" href="{{ route('support.create') }}">Send a new message</a>
            · <a class="font-semibold text-brand-700 hover:underline" href="{{ route('login') }}">Back to log in</a>
        </p>
    </div>
</div>
@endsection
