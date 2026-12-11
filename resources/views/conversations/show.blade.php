@extends('layouts.app')
@section('title', 'Chat · Servora')

@section('content')
@php
    $me          = auth()->user();
    $iAmCustomer = $me->id === $conversation->customer_id;
    $other       = $iAmCustomer ? $conversation->provider : $conversation->customer;
    $profile     = $conversation->provider->providerProfile;
    $lastId      = $conversation->messages->max('id') ?? 0;
    $closed      = $conversation->status === 'cancelled';
@endphp

<div class="mx-auto grid max-w-6xl gap-6 px-4 py-8 lg:grid-cols-[1fr_340px]">

    {{-- Chat window --}}
    <section class="card flex h-[78vh] min-h-[28rem] flex-col overflow-hidden">
        <header class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
            <div class="flex items-center gap-3">
                <a href="{{ route('conversations.index') }}" class="text-slate-400 hover:text-slate-700" aria-label="Back to chats">←</a>
                <div class="grid h-10 w-10 place-items-center rounded-xl bg-brand-100 font-bold text-brand-700">{{ mb_strtoupper(mb_substr($other->name, 0, 1)) }}</div>
                <div>
                    <p class="font-extrabold text-slate-900">{{ $other->name }}</p>
                    <p class="text-xs text-slate-500">{{ $conversation->skill?->name ?? 'General enquiry' }}</p>
                </div>
            </div>
            <span class="badge {{ $conversation->statusClasses() }}">{{ $conversation->statusLabel() }}</span>
        </header>

        <p class="border-b border-amber-100 bg-amber-50 px-5 py-2 text-xs text-amber-800">
            For your safety, keep chats and payments on Servora. Messages are checked automatically for scam and safety risks, and conversations may be reviewed by Servora admins to resolve problems.
        </p>

        <div id="messages" class="flex-1 space-y-3 overflow-y-auto bg-slate-50/60 px-5 py-4">
            @foreach($conversation->messages as $m)
                @if($m->kind === 'system')
                    <div class="text-center" data-id="{{ $m->id }}">
                        <span class="inline-block rounded-full bg-slate-200/70 px-3 py-1 text-xs font-medium text-slate-600">{{ $m->body }}</span>
                    </div>
                @else
                    <div class="flex {{ $m->sender_id === $me->id ? 'justify-end' : 'justify-start' }}" data-id="{{ $m->id }}">
                        <div class="max-w-[80%]">
                            <div class="whitespace-pre-line break-words rounded-2xl px-4 py-2.5 text-sm {{ $m->sender_id === $me->id ? 'rounded-br-md bg-brand-600 text-white' : 'rounded-bl-md bg-white text-slate-800 shadow-sm ring-1 ring-slate-200' }}">
                                @if($att = $m->attachmentArray())
                                    @if($att['is_image'])
                                        <a href="{{ $att['url'] }}" target="_blank" rel="noopener"><img src="{{ $att['url'] }}" alt="{{ $att['name'] }}" class="mb-1 max-h-56 rounded-xl"></a>
                                    @else
                                        <a href="{{ $att['url'] }}" target="_blank" rel="noopener" class="mb-1 inline-block rounded-lg bg-black/10 px-3 py-1.5 text-xs font-semibold underline">📎 {{ $att['name'] }}</a>
                                    @endif
                                    @if($m->body !== '')<br>@endif
                                @endif{{ $m->body }}</div>
                            <p class="mt-1 px-1 text-[11px] text-slate-400 {{ $m->sender_id === $me->id ? 'text-right' : '' }}">{{ $m->created_at->format('d M, H:i') }}</p>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>

        @if($closed)
            <p class="border-t border-slate-200 bg-slate-50 px-5 py-4 text-center text-sm text-slate-500">This conversation was cancelled.</p>
        @else
            <form id="send-form" class="border-t border-slate-200 bg-white p-4" enctype="multipart/form-data">
                <div id="file-chip" class="mb-2 hidden items-center gap-2 rounded-lg bg-slate-100 px-3 py-1.5 text-xs text-slate-700">
                    <span id="file-name" class="truncate font-semibold"></span>
                    <button type="button" id="file-clear" class="ml-auto font-bold text-slate-500 hover:text-red-600" aria-label="Remove file">✕</button>
                </div>
                <div class="flex items-end gap-3">
                    <label for="attachment" class="btn-ghost shrink-0 cursor-pointer" title="Attach a photo or PDF (max 2 MB)">📎</label>
                    <input type="file" id="attachment" class="hidden" accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf">
                    <textarea id="body" rows="1" class="input max-h-32 resize-none" placeholder="Type a message… (Enter to send, Shift+Enter for new line)"></textarea>
                    <button type="submit" id="send-btn" class="btn-primary shrink-0">Send</button>
                </div>
                <p id="body-hint" class="mt-2 hidden text-xs font-semibold" role="alert"></p>
                <p class="mt-1 text-[11px] text-slate-400">Photos (JPG, PNG, WEBP) or PDF, up to 2 MB.</p>
            </form>
        @endif
    </section>

    {{-- Deal panel --}}
    <aside class="space-y-4">
        <div class="card p-5">
            <h2 class="font-extrabold text-slate-900">Deal</h2>

            @if($conversation->status === 'negotiating')
                @if($conversation->proposed_price)
                    <div class="mt-3 rounded-xl bg-amber-50 p-4 ring-1 ring-amber-200">
                        <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Current offer</p>
                        <p class="mt-1 text-2xl font-extrabold text-slate-900">RM {{ $conversation->proposed_price }}</p>
                        <p class="text-sm text-slate-600">{{ $conversation->proposed_time->format('D, d M Y · H:i') }}</p>

                        @if($conversation->proposed_by === $me->id)
                            <p class="mt-2 text-xs text-slate-500">Waiting for {{ $other->name }} to accept.</p>
                        @else
                            <form method="POST" action="{{ route('conversations.accept', $conversation) }}" class="mt-3">
                                @csrf
                                <button class="btn-accent w-full">Accept this offer</button>
                            </form>
                        @endif
                    </div>
                @endif

                <form method="POST" action="{{ route('conversations.propose', $conversation) }}" class="mt-4 space-y-3">
                    @csrf
                    @include('partials.errors')
                    <p class="text-sm font-semibold text-slate-700">{{ $conversation->proposed_price ? 'Make a different offer' : 'Propose a price & time' }}</p>
                    <div>
                        <label class="label" for="price">Price (RM)</label>
                        <input class="input" id="price" name="price" type="number" min="1" max="5000" required value="{{ old('price') }}">
                    </div>
                    <div>
                        <label class="label" for="scheduled_at">Date & time</label>
                        <input class="input" id="scheduled_at" name="scheduled_at" type="datetime-local" required value="{{ old('scheduled_at') }}">
                    </div>
                    @if($profile && $profile->skills->isNotEmpty())
                        <div>
                            <label class="label" for="skill_id">Service</label>
                            <select class="input" id="skill_id" name="skill_id">
                                @foreach($profile->skills as $skill)
                                    <option value="{{ $skill->id }}" @selected(($conversation->skill_id ?? null) === $skill->id)>{{ $skill->name }} (from RM {{ $skill->pivot->price }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <button class="btn-primary w-full">Send offer</button>
                </form>

            @elseif($conversation->status === 'deal')
                <div class="mt-3 rounded-xl bg-sky-50 p-4 ring-1 ring-sky-200">
                    <p class="text-xs font-semibold uppercase tracking-wide text-sky-700">Agreed</p>
                    <p class="mt-1 text-2xl font-extrabold text-slate-900">RM {{ $conversation->agreed_price }}</p>
                    <p class="text-sm text-slate-600">{{ $conversation->scheduled_at->format('D, d M Y · H:i') }}</p>
                </div>

                @if($conversation->payment_status === 'held')
                    <div class="mt-4 rounded-xl bg-emerald-50 p-4 ring-1 ring-emerald-200">
                        <p class="text-sm font-bold text-emerald-800">✔ RM {{ $conversation->agreed_price }} is held by Servora</p>
                        @if($iAmCustomer)
                            <p class="mt-1 text-xs text-emerald-700">After the provider finishes the job, confirm below. Only then is the money released to them.</p>
                        @else
                            <p class="mt-1 text-xs text-emerald-700">The payment is safe. Do the job and the customer will confirm. You then receive RM {{ $conversation->providerPayout() }} (after RM {{ $conversation->effectiveCommission() }} Servora commission).</p>
                        @endif
                    </div>

                    @if($iAmCustomer)
                        @if($conversation->hasPendingRefund())
                            {{-- Refund request waiting for the admin --}}
                            <div class="mt-3 rounded-xl bg-amber-50 p-4 ring-1 ring-amber-200">
                                <p class="text-sm font-bold text-amber-800">⏳ Refund request sent. Waiting for admin review</p>
                                <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-amber-700">Your reason</p>
                                <p class="mt-1 whitespace-pre-line break-words text-sm text-slate-700">{{ $conversation->refund_reason }}</p>
                                @include('partials.refund-evidence', ['files' => $conversation->refundAttachments])
                                <p class="mt-2 text-xs text-amber-700">The payment stays held until a Servora admin decides. You will see the answer in this chat.</p>
                            </div>
                        @else
                            <form method="POST" action="{{ route('conversations.complete', $conversation) }}" class="mt-3" onsubmit="return confirm('Release RM {{ $conversation->agreed_price }} to {{ addslashes($other->name) }}? Only do this when the job is finished.')">
                                @csrf
                                <button class="btn-primary w-full">Job done: release payment</button>
                            </form>

                            @if($conversation->refund_status === 'rejected')
                                <div class="mt-3 rounded-xl bg-red-50 p-4 text-sm ring-1 ring-red-200">
                                    <p class="font-bold text-red-700">Your refund request was not approved</p>
                                    <p class="mt-1 whitespace-pre-line break-words text-slate-700"><span class="font-semibold">Admin note:</span> {{ $conversation->refund_admin_note }}</p>
                                    <p class="mt-1 text-xs text-slate-500">You can send a new request with more details, or contact customer service.</p>
                                </div>
                            @endif

                            <details class="mt-3 rounded-xl border border-slate-200 p-4" @if($errors->has('reason') || $errors->has('evidence') || $errors->has('evidence.*')) open @endif>
                                <summary class="cursor-pointer text-sm font-semibold text-red-600">Problem with the job? Request a refund</summary>
                                <form method="POST" action="{{ route('conversations.refund.request', $conversation) }}" class="mt-3 space-y-3" enctype="multipart/form-data">
                                    @csrf
                                    <label class="label" for="reason">Why do you want a refund?</label>
                                    <textarea class="input" id="reason" name="reason" rows="4" required minlength="15" maxlength="500" placeholder="Tell us what went wrong, for example: the provider did not show up, or the work was not done as agreed.">{{ old('reason') }}</textarea>
                                    @error('reason')<p class="text-xs font-semibold text-red-600">{{ $message }}</p>@enderror
                                    <div>
                                        <label class="label" for="evidence">Evidence (optional, up to 3 photos or PDFs, 2 MB each)</label>
                                        <input class="input" id="evidence" name="evidence[]" type="file" multiple accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf">
                                        <p class="mt-1 text-xs text-slate-500">Photos of the problem, screenshots of the chat or a receipt make your request stronger.</p>
                                        @if($errors->has('evidence') || $errors->has('evidence.*'))
                                            @foreach($errors->get('evidence*') as $msgs)@foreach((array) $msgs as $msg)<p class="text-xs font-semibold text-red-600">{{ $msg }}</p>@endforeach @endforeach
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-500">A Servora admin will read your reason and decide. The money stays held until then.</p>
                                    <button class="btn-danger w-full">Send refund request</button>
                                </form>
                            </details>
                        @endif
                    @elseif($conversation->hasPendingRefund())
                        <p class="mt-3 rounded-xl bg-amber-50 p-4 text-sm text-amber-800 ring-1 ring-amber-200">The customer asked for a refund. A Servora admin is reviewing it, so the payment stays held for now.</p>
                        @if($conversation->refundAttachments->isNotEmpty())
                            <div class="mt-2 rounded-xl border border-slate-200 p-3">@include('partials.refund-evidence', ['files' => $conversation->refundAttachments])</div>
                        @endif
                    @endif
                @elseif($iAmCustomer)
                    @php $enough = $me->wallet_balance >= $conversation->agreed_price; @endphp
                    <div class="mt-4 rounded-xl border border-slate-200 p-4">
                        <p class="text-sm font-bold text-slate-800">Next: pay from your Servora wallet</p>
                        <p class="mt-1 text-xs text-slate-500">Servora holds your RM {{ $conversation->agreed_price }} and only releases it to the provider's wallet after you confirm the job is done. If something goes wrong, you can request a refund with a reason and a Servora admin will review it.</p>
                        <p class="mt-2 text-sm text-slate-700">Your wallet: <strong>RM {{ $me->wallet_balance }}</strong></p>
                        @if($enough)
                            <form method="POST" action="{{ route('conversations.pay', $conversation) }}" class="mt-3">
                                @csrf
                                <button class="btn-accent w-full">Pay RM {{ $conversation->agreed_price }} from wallet</button>
                            </form>
                        @else
                            <p class="mt-2 text-xs text-amber-700">You need RM {{ $conversation->agreed_price - $me->wallet_balance }} more to pay for this job.</p>
                            <a href="{{ route('wallet.index', ['need' => $conversation->agreed_price - $me->wallet_balance]) }}" class="btn-accent mt-3 w-full">Top up wallet</a>
                        @endif
                    </div>
                @else
                    <p class="mt-4 rounded-xl bg-amber-50 p-4 text-sm text-amber-800 ring-1 ring-amber-200">Waiting for the customer to pay. Servora will hold the money safely before you start.</p>
                @endif
                <p class="mt-3 text-center text-[11px] text-slate-400">No real money is used.</p>

            @elseif($conversation->status === 'completed')
                <div class="mt-3 rounded-xl bg-emerald-50 p-4 ring-1 ring-emerald-200">
                    <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Completed</p>
                    <p class="mt-1 text-2xl font-extrabold text-slate-900">RM {{ $conversation->agreed_price }}</p>
                    <p class="text-sm text-slate-600">{{ $conversation->completed_at?->format('d M Y') }}</p>
                </div>

                @if($conversation->payment_status === 'released')
                    <div class="mt-3 rounded-xl border border-slate-200 p-4 text-sm">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Payment</p>
                        @if($iAmCustomer)
                            <p class="mt-1 text-slate-700">You paid RM {{ $conversation->agreed_price }}. It was released to the provider.</p>
                        @else
                            <p class="mt-1 text-slate-700">Added to your wallet: <strong>RM {{ $conversation->providerPayout() }}</strong>
                                <span class="text-slate-400">(RM {{ $conversation->effectiveCommission() }} Servora commission)</span></p>
                        @endif
                    </div>
                @endif

                @if($conversation->review)
                    <div class="mt-4 rounded-xl border border-slate-200 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $iAmCustomer ? 'Your review (anonymous)' : 'Customer review (anonymous)' }}</p>
                        <div class="mt-1">@include('partials.stars', ['value' => $conversation->review->rating])</div>
                        <p class="text-xs text-slate-500">Efficiency {{ $conversation->review->efficiency_rating }}/5</p>
                        @if($conversation->review->comment)
                            <p class="mt-2 text-sm text-slate-700">{{ $conversation->review->comment }}</p>
                        @endif
                    </div>
                @elseif($iAmCustomer)
                    <a href="{{ route('reviews.create', $conversation) }}" class="btn-accent mt-4 w-full">Rate & review</a>
                    <p class="mt-2 text-center text-xs text-slate-400">Your name will not be shown.</p>
                @else
                    <p class="mt-4 text-sm text-slate-500">Waiting for the customer's review.</p>
                @endif

            @else
                <p class="mt-2 text-sm text-slate-500">This request was cancelled.</p>
                @if($conversation->payment_status === 'refunded')
                    <p class="mt-2 rounded-xl bg-violet-50 p-3 text-sm text-violet-800 ring-1 ring-violet-200">RM {{ $conversation->agreed_price }} was refunded to the customer's wallet.</p>
                    @if($conversation->refund_reason)
                        <div class="mt-2 rounded-xl border border-slate-200 p-3 text-sm">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Refund reason</p>
                            <p class="mt-1 whitespace-pre-line break-words text-slate-700">{{ $conversation->refund_reason }}</p>
                            @include('partials.refund-evidence', ['files' => $conversation->refundAttachments])
                            @if($conversation->refund_admin_note)
                                <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Admin note</p>
                                <p class="mt-1 text-slate-700">{{ $conversation->refund_admin_note }}</p>
                            @endif
                        </div>
                    @endif
                @endif
            @endif

            @if(in_array($conversation->status, ['negotiating', 'deal'], true) && ! ($iAmCustomer && $conversation->payment_status === 'held'))
                @php $held = $conversation->payment_status === 'held'; @endphp
                <form method="POST" action="{{ route('conversations.cancel', $conversation) }}" class="mt-3" onsubmit="return confirm('{{ $held ? 'Cancel this request? The held payment will be refunded to the customer.' : 'Cancel this request?' }}')">
                    @csrf
                    <button class="btn-danger w-full">{{ $held ? 'Cancel and refund' : 'Cancel request' }}</button>
                </form>
            @endif
        </div>

        @if($profile)
            <div class="card p-5">
                <h2 class="font-extrabold text-slate-900">{{ $iAmCustomer ? 'About the provider' : 'Your profile' }}</h2>
                <p class="mt-2 text-sm text-slate-600">{{ $profile->headline ?: 'Home service provider' }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $profile->workTimeLabel() }}</p>
                <a href="{{ route('providers.show', $profile->id) }}" class="btn-ghost mt-3 w-full">View profile</a>
            </div>
        @endif
    </aside>
</div>
@endsection

@push('scripts')
@if(! $closed)
@if(config('servora.reverb.key'))
    {{-- Real-time via Laravel Reverb. If it cannot connect, the 3-second polling below still delivers messages. --}}
    <script src="https://cdn.jsdelivr.net/npm/pusher-js@8.4.0/dist/web/pusher.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js"></script>
@endif
<script>
(function () {
    const ME       = @json($me->id);
    const box      = document.getElementById('messages');
    const form     = document.getElementById('send-form');
    const input    = document.getElementById('body');
    const csrf     = document.querySelector('meta[name="csrf-token"]').content;
    const urlSend  = @json(route('conversations.send', $conversation));
    const urlPoll  = @json(route('conversations.poll', $conversation));
    const seen     = new Set(@json($conversation->messages->pluck('id')));
    let lastId     = {{ $lastId }};

    box.scrollTop = box.scrollHeight;

    function render(m) {
        const row = document.createElement('div');
        row.dataset.id = m.id;

        if (m.kind === 'system') {
            row.className = 'text-center';
            const pill = document.createElement('span');
            pill.className = 'inline-block rounded-full bg-slate-200/70 px-3 py-1 text-xs font-medium text-slate-600';
            pill.textContent = m.body;
            row.appendChild(pill);
            return row;
        }

        const mine = m.sender_id === ME;
        row.className = 'flex ' + (mine ? 'justify-end' : 'justify-start');

        const wrap = document.createElement('div');
        wrap.className = 'max-w-[80%]';

        const bubble = document.createElement('div');
        bubble.className = 'whitespace-pre-line break-words rounded-2xl px-4 py-2.5 text-sm ' +
            (mine ? 'rounded-br-md bg-brand-600 text-white'
                  : 'rounded-bl-md bg-white text-slate-800 shadow-sm ring-1 ring-slate-200');
        const att = m.attachment;
        if (att) {
            if (att.is_image) {
                const a = document.createElement('a');
                a.href = att.url; a.target = '_blank'; a.rel = 'noopener';
                const img = document.createElement('img');
                img.src = att.url; img.alt = att.name; img.className = 'mb-1 max-h-56 rounded-xl';
                a.appendChild(img);
                bubble.appendChild(a);
            } else {
                const a = document.createElement('a');
                a.href = att.url; a.target = '_blank'; a.rel = 'noopener';
                a.className = 'mb-1 inline-block rounded-lg bg-black/10 px-3 py-1.5 text-xs font-semibold underline';
                a.textContent = '📎 ' + att.name;
                bubble.appendChild(a);
            }
            if (m.body) bubble.appendChild(document.createElement('br'));
        }
        bubble.appendChild(document.createTextNode(m.body || ''));

        const time = document.createElement('p');
        time.className = 'mt-1 px-1 text-[11px] text-slate-400' + (mine ? ' text-right' : '');
        time.textContent = m.time;

        wrap.appendChild(bubble);
        wrap.appendChild(time);
        row.appendChild(wrap);
        return row;
    }

    function add(m) {
        if (seen.has(m.id)) return;
        seen.add(m.id);
        lastId = Math.max(lastId, m.id);
        box.appendChild(render(m));
        box.scrollTop = box.scrollHeight;

        // The other person changed the deal (offer / accept / complete / cancel): refresh the panel.
        if (m.kind === 'system' && m.sender_id !== ME) {
            setTimeout(() => window.location.reload(), 700);
        }
    }

    async function poll() {
        try {
            const res = await fetch(urlPoll + '?after=' + lastId, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!res.ok) return;
            (await res.json()).forEach(add);
        } catch (e) { /* offline: try again next tick */ }
    }
    setInterval(poll, 3000);

    if (form) {
        const MAX = 2000;
        const hint = document.getElementById('body-hint');
        const sendBtn = document.getElementById('send-btn');

        // Live counter: warns before the limit and blocks sending when the message is too long.
        function checkLength() {
            const n = input.value.length;
            if (n > MAX) {
                hint.textContent = 'Your message is too long. The maximum is ' + MAX + ' characters, and you typed ' + n + '. Please shorten it or split it into two messages.';
                hint.className = 'mt-2 text-xs font-semibold text-red-600';
                sendBtn.disabled = true;
            } else if (n >= MAX - 200) {
                hint.textContent = n + ' / ' + MAX + ' characters';
                hint.className = 'mt-2 text-xs font-semibold text-amber-600';
                sendBtn.disabled = false;
            } else {
                hint.className = 'mt-2 hidden text-xs font-semibold';
                sendBtn.disabled = false;
            }
        }
        input.addEventListener('input', checkLength);

        input.addEventListener('keydown', e => {
            if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); }
        });

        const fileInput = document.getElementById('attachment');
        const chip      = document.getElementById('file-chip');
        const chipName  = document.getElementById('file-name');
        const MAX_FILE  = 2 * 1024 * 1024;
        const OK_EXT    = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

        function showHint(text) {
            hint.textContent = text;
            hint.className = 'mt-2 text-xs font-semibold text-red-600';
        }
        function clearFile() {
            fileInput.value = '';
            chip.classList.add('hidden'); chip.classList.remove('flex');
        }
        fileInput.addEventListener('change', () => {
            const f = fileInput.files[0];
            if (!f) { clearFile(); return; }
            const ext = f.name.split('.').pop().toLowerCase();
            if (!OK_EXT.includes(ext)) { clearFile(); showHint('Only JPG, PNG, WEBP photos or PDF files can be sent.'); return; }
            if (f.size > MAX_FILE) { clearFile(); showHint('That file is bigger than 2 MB. Please choose a smaller one.'); return; }
            chipName.textContent = '📎 ' + f.name;
            chip.classList.remove('hidden'); chip.classList.add('flex');
            checkLength();
        });
        document.getElementById('file-clear').addEventListener('click', clearFile);

        form.addEventListener('submit', async e => {
            e.preventDefault();
            const body = input.value.trim();
            const file = fileInput.files[0] || null;
            if (!body && !file) return;
            if (body.length > MAX) { checkLength(); return; }

            const button = form.querySelector('button[type=submit]');
            button.disabled = true;
            try {
                const fd = new FormData();
                fd.append('body', body);
                if (file) fd.append('attachment', file);

                const res = await fetch(urlSend, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: fd,
                });
                if (res.status === 422) {
                    const err = await res.json();
                    const first = Object.values(err.errors || {})[0];
                    showHint(first ? first[0] : 'Your message could not be sent.');
                    return;
                }
                if (!res.ok) throw new Error('send failed');
                add(await res.json());
                input.value = '';
                clearFile();
                checkLength();
            } catch (err) {
                alert('Your message could not be sent. Please try again.');
            } finally {
                button.disabled = false;
                input.focus();
            }
        });
    }

    @if(config('servora.reverb.key'))
    try {
        const echo = new Echo({
            broadcaster: 'reverb',
            key: @json(config('servora.reverb.key')),
            wsHost: window.location.hostname,
            wsPort: {{ (int) config('servora.reverb.port') }},
            wssPort: {{ (int) config('servora.reverb.port') }},
            forceTLS: @json(config('servora.reverb.scheme') === 'https'),
            enabledTransports: ['ws', 'wss'],
            authEndpoint: '/broadcasting/auth',
            auth: { headers: { 'X-CSRF-TOKEN': csrf } },
        });
        echo.private('conversation.{{ $conversation->id }}').listen('.message.sent', add);
    } catch (err) {
        console.warn('Real-time connection unavailable, falling back to polling.', err);
    }
    @endif
})();
</script>
@endif
@endpush
