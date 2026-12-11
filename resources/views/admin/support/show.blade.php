@extends('layouts.app')
@section('title', 'Message ' . $ticket->code . ' · Servora admin')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10">
    <a href="{{ route('admin.support.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">← All messages</a>

    <div class="mt-3 grid gap-6 lg:grid-cols-[1fr_280px]">
        <section class="card p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h1 class="text-xl font-extrabold text-slate-900">{{ $ticket->subject }}</h1>
                    <p class="text-xs text-slate-500">{{ $ticket->name }} · {{ $ticket->email }} · {{ $ticket->created_at->format('d M Y, H:i') }} · {{ $ticket->code }}</p>
                </div>
                <span class="badge {{ $ticket->statusClasses() }}">{{ $ticket->statusLabel() }}</span>
            </div>

            <p id="live-status" class="mt-2 text-xs font-semibold {{ $ticket->userIsOnline() ? 'text-emerald-600' : 'text-slate-400' }}">
                {{ $ticket->userIsOnline() ? '● The user is online in the chat window' : '○ The user is not online. Replies are also sent by email.' }}
            </p>

            {{-- Live chat thread --}}
            <div id="thread" class="mt-3 h-[26rem] space-y-2 overflow-y-auto rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200">
                @foreach($ticket->messages as $m)
                    <div class="flex {{ $m->sender_role === 'admin' ? 'justify-end' : 'justify-start' }}" data-id="{{ $m->id }}">
                        <div class="max-w-[80%]">
                            <div class="whitespace-pre-line break-words rounded-2xl px-4 py-2.5 text-sm {{ $m->sender_role === 'admin' ? 'rounded-br-md bg-brand-600 text-white' : 'rounded-bl-md bg-white text-slate-800 shadow-sm ring-1 ring-slate-200' }}">{{ $m->body }}</div>
                            <p class="mt-1 px-1 text-[11px] text-slate-400 {{ $m->sender_role === 'admin' ? 'text-right' : '' }}">{{ $m->sender_role === 'admin' ? 'You' : $ticket->name }} · {{ $m->created_at->format('d M, H:i') }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            @if($ticket->status !== 'closed')
                <form id="reply-form" method="POST" action="{{ route('admin.support.reply', $ticket) }}" class="mt-4 space-y-3">
                    @csrf
                    @include('partials.errors')
                    <label class="label" for="reply">Reply to the user</label>
                    <textarea class="input" id="reply" name="reply" rows="4" required minlength="2" maxlength="2000" placeholder="Type your reply. Enter sends, Shift+Enter adds a new line.">{{ old('reply', $ticket->messages->where('sender_role', 'admin')->isEmpty() && $ticket->user && ! $ticket->user->is_active && $ticket->user->suspension_reason ? 'Your account was suspended because: ' . $ticket->user->suspension_reason . '.' : '') }}</textarea>
                    <div class="flex flex-wrap items-center gap-3">
                        <button class="btn-primary" type="submit" id="reply-btn">Send reply</button>
                        <p id="mail-note" class="text-xs font-semibold"></p>
                    </div>
                    <p class="text-xs text-slate-400">The user also gets an email reminder at {{ $ticket->email }}. The email does not include your reply text; they read it on Servora.</p>
                </form>

                <form method="POST" action="{{ route('admin.support.close', $ticket) }}" class="mt-3">
                    @csrf
                    <button class="text-sm font-semibold text-slate-500 hover:underline" type="submit">Close this chat</button>
                </form>
            @else
                <p class="mt-4 rounded-xl bg-slate-100 px-4 py-3 text-sm text-slate-500">This chat is closed.</p>
            @endif
        </section>

        <aside class="card h-fit p-5 text-sm">
            <h2 class="font-extrabold text-slate-900">Account</h2>
            @if($ticket->user)
                <dl class="mt-3 space-y-2">
                    <div class="flex justify-between"><dt class="text-slate-500">Name</dt><dd class="font-semibold">{{ $ticket->user->name }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Role</dt><dd class="font-semibold capitalize">{{ $ticket->user->role }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Status</dt>
                        <dd><span class="badge {{ $ticket->user->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">{{ $ticket->user->is_active ? 'Active' : 'Suspended' }}</span></dd></div>
                </dl>
                @if(! $ticket->user->is_active)
                    <p class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700"><strong>Suspension reason:</strong> {{ $ticket->user->suspension_reason ?: 'No reason was recorded.' }}</p>
                    @if($ticket->user->role !== 'admin')
                        <form method="POST" action="{{ route('admin.users.toggle', $ticket->user) }}" class="mt-3" onsubmit="return confirm('Reactivate {{ addslashes($ticket->user->name) }}?')">
                            @csrf
                            <button class="btn-ghost w-full text-xs" type="submit">Reactivate account</button>
                        </form>
                    @endif
                @endif
            @else
                <p class="mt-2 text-slate-500">No Servora account uses this email address.</p>
            @endif
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const thread = document.getElementById('thread');
    const form   = document.getElementById('reply-form');
    const input  = document.getElementById('reply');
    const csrf   = document.querySelector('meta[name="csrf-token"]').content;
    const urlPoll = @json(route('admin.support.messages', $ticket));
    const urlSend = @json(route('admin.support.reply', $ticket));
    const NAME    = @json($ticket->name);
    const seen = new Set(@json($ticket->messages->pluck('id')));
    let lastId = {{ $ticket->messages->max('id') ?? 0 }};

    thread.scrollTop = thread.scrollHeight;

    function row(m) {
        const mine = m.role === 'admin';
        const r = document.createElement('div');
        r.className = 'flex ' + (mine ? 'justify-end' : 'justify-start');
        const w = document.createElement('div'); w.className = 'max-w-[80%]';
        const b = document.createElement('div');
        b.className = 'whitespace-pre-line break-words rounded-2xl px-4 py-2.5 text-sm ' +
            (mine ? 'rounded-br-md bg-brand-600 text-white' : 'rounded-bl-md bg-white text-slate-800 shadow-sm ring-1 ring-slate-200');
        b.textContent = m.body;
        const t = document.createElement('p');
        t.className = 'mt-1 px-1 text-[11px] text-slate-400' + (mine ? ' text-right' : '');
        t.textContent = (mine ? 'You' : NAME) + ' · ' + m.time;
        w.append(b, t); r.appendChild(w);
        return r;
    }

    function add(list) {
        list.forEach(m => {
            if (seen.has(m.id)) return;
            seen.add(m.id); lastId = Math.max(lastId, m.id);
            thread.appendChild(row(m));
            thread.scrollTop = thread.scrollHeight;
        });
    }

    async function poll() {
        try {
            const res = await fetch(urlPoll + '?after=' + lastId, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;
            const data = await res.json();
            add(data.messages || []);
            const s = document.getElementById('live-status');
            s.textContent = data.online ? '● The user is online in the chat window' : '○ The user is not online. Replies are also sent by email.';
            s.className = 'mt-2 text-xs font-semibold ' + (data.online ? 'text-emerald-600' : 'text-slate-400');
        } catch (e) { /* try again next tick */ }
    }
    setInterval(poll, 3000);

    if (form) {
        input.addEventListener('keydown', e => {
            if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); }
        });
        form.addEventListener('submit', async e => {
            e.preventDefault();
            const text = input.value.trim();
            if (text.length < 2) return;
            const btn = document.getElementById('reply-btn');
            btn.disabled = true;
            try {
                const res = await fetch(urlSend, {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({ reply: text }),
                });
                if (!res.ok) throw new Error('failed');
                const sent = await res.json();
                add([sent]);
                input.value = '';
                const note = document.getElementById('mail-note');
                if (sent.emailed === true) { note.textContent = '✓ Email sent to ' + sent.email; note.className = 'text-xs font-semibold text-emerald-600'; }
                else if (sent.emailed === false) { note.textContent = '⚠ Reply saved, but the email could not be sent (check the mail settings in .env)'; note.className = 'text-xs font-semibold text-red-600'; }
                else { note.textContent = ''; }
            } catch (err) {
                alert('The reply could not be sent. Please try again.');
            } finally { btn.disabled = false; input.focus(); }
        });
    }
})();
</script>
@endpush
