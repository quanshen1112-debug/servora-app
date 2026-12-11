@php $inline = $inline ?? false; @endphp
{{-- Small "Customer service" chat window, bottom-right of every page (not shown to admins). --}}
<div id="sv-chat" data-inline="{{ $inline ? 1 : 0 }}" class="{{ $inline ? 'w-full' : 'fixed bottom-4 right-4 z-40 flex flex-col items-end gap-3' }}" data-urls="{{ json_encode([
    'state'    => route('support.chat.state'),
    'start'    => route('support.chat.start'),
    'messages' => route('support.chat.messages'),
    'send'     => route('support.chat.send'),
    'reset'    => route('support.chat.reset'),
]) }}">

    <section id="sv-panel" class="card {{ $inline ? 'flex h-[34rem] max-h-[80vh] w-full' : 'hidden h-[30rem] max-h-[75vh] w-[22rem] max-w-[calc(100vw-2rem)]' }} flex-col overflow-hidden shadow-xl" aria-label="Customer service chat">
        <header class="flex items-center justify-between gap-3 bg-brand-700 px-4 py-3 text-white">
            <div>
                <p class="text-sm font-extrabold">Customer service</p>
                <p id="sv-sub" class="text-xs text-brand-100">We usually reply within a few minutes</p>
            </div>
            <button type="button" id="sv-min" class="{{ $inline ? 'hidden ' : '' }}rounded-lg px-2 py-1 text-lg leading-none hover:bg-brand-600" aria-label="Minimise chat">&#8722;</button>
        </header>

        {{-- Step 1: start a chat --}}
        <form id="sv-start" class="hidden flex-1 space-y-3 overflow-y-auto p-4">
            <p class="text-xs text-slate-500">Account suspended, payment problem or want to report a scam? Send us a message. You do not need to log in.</p>
            <p id="sv-start-error" class="hidden rounded-lg bg-red-50 px-3 py-2 text-xs font-semibold text-red-700"></p>
            <div class="space-y-3">
                <div id="sv-guest-fields"><input class="input" name="name" maxlength="100" placeholder="Your name" autocomplete="name"></div>
                <div>
                    <input class="input" type="email" name="email" required maxlength="150" placeholder="Your email (we send replies here)" autocomplete="email">
                    <p class="mt-1 text-[11px] text-slate-400">Required. When our team replies, we also send the reply to this email.</p>
                </div>
            </div>
            <select class="input" name="subject" id="sv-subject" required></select>
            <textarea class="input" name="message" rows="4" required minlength="3" data-max="1000" placeholder="How can we help?"></textarea>
            <button class="btn-primary w-full" type="submit" id="sv-start-btn">Start chat</button>
        </form>

        {{-- Step 2: the conversation --}}
        <div id="sv-chatbox" class="hidden min-h-0 flex-1 flex-col">
            <div id="sv-list" class="flex-1 space-y-2 overflow-y-auto bg-slate-50/60 px-3 py-3"></div>
            <p id="sv-closed" class="hidden border-t border-slate-200 bg-slate-50 px-4 py-2 text-center text-xs text-slate-500">This chat was closed by our team.</p>
            <form id="sv-send" class="flex items-end gap-2 border-t border-slate-200 bg-white p-3">
                <textarea id="sv-body" rows="1" data-max="1000" required class="input max-h-24 resize-none" placeholder="Type a message…"></textarea>
                <button type="submit" class="btn-primary shrink-0 px-3">Send</button>
            </form>
            <button type="button" id="sv-new" class="border-t border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-brand-700 hover:bg-slate-50">Start a new chat</button>
        </div>

        <p id="sv-loading" class="flex-1 p-6 text-center text-sm text-slate-400">Loading…</p>
    </section>

    <button type="button" id="sv-open" class="{{ $inline ? 'hidden ' : '' }}relative inline-flex items-center gap-2 rounded-full bg-brand-600 px-4 py-3 text-sm font-bold text-white shadow-lg transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-400 focus:ring-offset-2">
        <span aria-hidden="true">&#128172;</span> Customer service
        <span id="sv-dot" class="absolute -right-1 -top-1 hidden h-3.5 w-3.5 rounded-full border-2 border-white bg-red-500"></span>
    </button>
</div>

@push('scripts')
<script>
(function () {
    const root   = document.getElementById('sv-chat');
    if (!root) return;
    const URLS   = JSON.parse(root.dataset.urls);
    const csrf   = document.querySelector('meta[name="csrf-token"]').content;
    const $      = id => document.getElementById(id);
    const panel = $('sv-panel'), btn = $('sv-open'), dot = $('sv-dot'), list = $('sv-list');
    const formStart = $('sv-start'), box = $('sv-chatbox'), loading = $('sv-loading'), formSend = $('sv-send'), body = $('sv-body');

    const INLINE = root.dataset.inline === '1';
    const QS = new URLSearchParams(location.search);
    let loaded = false, open = false, hasTicket = false, closed = false, lastId = 0, timer = null;
    const seen = new Set();

    function store(k, v) { try { v === null ? localStorage.removeItem(k) : localStorage.setItem(k, v); } catch (e) {} }
    function read(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }

    async function api(url, opts) {
        const res = await fetch(url, Object.assign({
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
        }, opts || {}));
        let data = null;
        try { data = await res.json(); } catch (e) {}
        if (!res.ok) {
            const err = new Error((data && (data.message || (data.errors && Object.values(data.errors)[0][0]))) || 'Something went wrong.');
            err.status = res.status;
            throw err;
        }
        return data;
    }

    function bubble(m) {
        const mine = m.role === 'user';
        const row = document.createElement('div');
        row.className = 'flex ' + (mine ? 'justify-end' : 'justify-start');
        const wrap = document.createElement('div');
        wrap.className = 'max-w-[85%]';
        const b = document.createElement('div');
        b.className = 'whitespace-pre-line break-words rounded-2xl px-3 py-2 text-sm ' +
            (mine ? 'rounded-br-md bg-brand-600 text-white' : 'rounded-bl-md bg-white text-slate-800 shadow-sm ring-1 ring-slate-200');
        b.textContent = m.body;
        const t = document.createElement('p');
        t.className = 'mt-0.5 px-1 text-[10px] text-slate-400' + (mine ? ' text-right' : '');
        t.textContent = (mine ? 'You' : 'Servora team') + ' · ' + (m.time || '');
        wrap.append(b, t);
        row.appendChild(wrap);
        return row;
    }

    function add(messages) {
        let fromTeam = false;
        messages.forEach(m => {
            if (seen.has(m.id)) return;
            seen.add(m.id);
            lastId = Math.max(lastId, m.id);
            list.appendChild(bubble(m));
            if (m.role === 'admin') fromTeam = true;
        });
        if (messages.length) list.scrollTop = list.scrollHeight;
        if (fromTeam && !open) dot.classList.remove('hidden');
    }

    function show(which) {
        loading.classList.toggle('hidden', which !== 'loading');
        formStart.classList.toggle('hidden', which !== 'start');
        box.classList.toggle('hidden', which !== 'chat');
        box.classList.toggle('flex', which === 'chat');
    }

    function setClosed(isClosed) {
        closed = isClosed;
        $('sv-closed').classList.toggle('hidden', !isClosed);
        formSend.classList.toggle('hidden', isClosed);
        $('sv-sub').textContent = isClosed ? 'This chat is closed' : 'We usually reply within a few minutes';
    }

    function applyState(s) {
        const subject = $('sv-subject');
        if (!subject.options.length) {
            (s.subjects || []).forEach(x => subject.add(new Option(x, x)));
            if (INLINE && QS.get('subject')) { for (const o of subject.options) if (o.value === QS.get('subject')) subject.value = o.value; }
            const em = formStart.querySelector('[name=email]');
            if (INLINE && QS.get('email') && em && !em.value) em.value = QS.get('email');
        }
        $('sv-guest-fields').classList.toggle('hidden', !!s.logged_in);
        const emailInput = formStart.querySelector('[name=email]');
        if (s.email && emailInput && !emailInput.value) emailInput.value = s.email;

        hasTicket = !!s.ticket;
        if (hasTicket) {
            store('svChat', '1');
            list.innerHTML = ''; seen.clear(); lastId = 0;
            add(s.messages || []);
            setClosed(s.ticket.status === 'closed');
            show('chat');
        } else {
            store('svChat', null);
            show('start');
        }
    }

    async function load() {
        show('loading');
        try { applyState(await api(URLS.state)); loaded = true; schedule(); }
        catch (e) { loading.textContent = 'Chat is unavailable right now. Please try again later.'; }
    }

    async function poll() {
        if (!hasTicket) return;
        try {
            const r = await api(URLS.messages + '?after=' + lastId);
            if (!r.ticket) { return; }
            add(r.messages || []);
            const nowClosed = r.ticket.status === 'closed';
            if (nowClosed !== closed) setClosed(nowClosed);
        } catch (e) { /* offline: try again later */ }
    }

    function schedule() {
        clearTimeout(timer);
        timer = setTimeout(async () => { await poll(); schedule(); }, open ? 3000 : 8000);
    }

    function setOpen(v) {
        open = v;
        panel.classList.toggle('hidden', !v);
        panel.classList.toggle('flex', v);
        if (v) {
            dot.classList.add('hidden');
            if (!INLINE) store('svOpen', '1');
            if (!loaded) load(); else { poll(); }
            setTimeout(() => { list.scrollTop = list.scrollHeight; }, 50);
        } else {
            if (!INLINE) store('svOpen', null);
        }
        schedule();
    }

    btn.addEventListener('click', () => setOpen(!open));
    $('sv-min').addEventListener('click', () => setOpen(false));

    formStart.addEventListener('submit', async e => {
        e.preventDefault();
        const err = $('sv-start-error'), go = $('sv-start-btn');
        err.classList.add('hidden');
        go.disabled = true;
        try {
            const data = Object.fromEntries(new FormData(formStart).entries());
            applyState(await api(URLS.start, { method: 'POST', body: JSON.stringify(data) }));
            formStart.reset();
            body.focus();
        } catch (ex) {
            err.textContent = ex.message; err.classList.remove('hidden');
        } finally { go.disabled = false; }
    });

    formSend.addEventListener('submit', async e => {
        e.preventDefault();
        const text = body.value.trim();
        if (!text || closed) return;
        const go = formSend.querySelector('button');
        go.disabled = true;
        try {
            add([await api(URLS.send, { method: 'POST', body: JSON.stringify({ body: text }) })]);
            body.value = '';
        } catch (ex) {
            if (ex.status === 409) { setClosed(true); }
            alert(ex.message);
        } finally { go.disabled = false; body.focus(); }
    });

    body.addEventListener('keydown', e => {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); formSend.requestSubmit(); }
    });

    $('sv-new').addEventListener('click', async () => {
        try { await api(URLS.reset, { method: 'POST', body: '{}' }); } catch (e) {}
        hasTicket = false; store('svChat', null);
        list.innerHTML = ''; seen.clear(); lastId = 0;
        show('start');
    });

    // Keep an existing chat alive across pages: if this browser has a chat, check it quietly.
    if (INLINE) { setOpen(true); }
    else if (read('svOpen') === '1') { setOpen(true); }
    else if (read('svChat') === '1') { load(); }
})();
</script>
@endpush
