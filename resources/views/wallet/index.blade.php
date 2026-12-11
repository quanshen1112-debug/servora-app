@extends('layouts.app')
@section('title', 'My wallet · Servora')

@section('content')
@php
    $minTopup    = config('servora.wallet.min_topup');
    $maxTopup    = config('servora.wallet.max_topup');
    $minWithdraw = config('servora.wallet.min_withdraw');
    $hasBank     = $user->hasBankDetails();
    $canWithdraw = $hasBank && $user->wallet_balance >= $minWithdraw;
@endphp
<div class="mx-auto max-w-5xl px-4 py-10">
    <h1 class="text-3xl font-extrabold text-slate-900">My wallet</h1>
    <p class="mt-1 text-sm text-slate-500">
        {{ $user->isProvider() ? 'Your earnings land here when a customer confirms a job. Withdraw to your bank account any time.' : 'Top up, then pay for jobs from your wallet. Refunds come back here.' }}
        No real money is used.
    </p>

    <div class="mt-5">@include('partials.errors')</div>

    <section class="rounded-3xl bg-gradient-to-br from-brand-800 via-brand-700 to-brand-600 p-8 text-white shadow">
        <p class="text-sm font-semibold text-brand-100">Available balance</p>
        <p class="mt-1 text-5xl font-extrabold">RM {{ number_format($user->wallet_balance) }}</p>
        <p class="mt-3 text-sm text-brand-100">Money is only released to a provider after you confirm the job is done, so both sides are protected.</p>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">

        {{-- Top up --}}
        <section class="card p-6">
            <h2 class="font-extrabold text-slate-900">Top up</h2>
            <p class="text-xs text-slate-400">Card is an instant top up. Bank transfer and E-wallet: transfer the money, upload your payment screenshot, and an admin adds it to your wallet after checking.</p>

            <form method="POST" action="{{ route('wallet.topup') }}" enctype="multipart/form-data" class="mt-4 space-y-4" id="topup-form">
                @csrf
                @if($errors->hasAny(['amount', 'method', 'proof']))
                    <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        @foreach(array_merge($errors->get('amount'), $errors->get('method'), $errors->get('proof')) as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif
                <div>
                    <label class="label" for="topup_amount">Amount (RM {{ $minTopup }} to {{ $maxTopup }})</label>
                    <input class="input" id="topup_amount" name="amount" type="number" min="{{ $minTopup }}" max="{{ $maxTopup }}" step="1" required value="{{ old('amount', $prefill) }}">
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach([20, 50, 100, 200] as $quick)
                            <button type="button" onclick="document.getElementById('topup_amount').value = {{ $quick }}"
                                    class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">RM {{ $quick }}</button>
                        @endforeach
                    </div>
                </div>

                <fieldset>
                    <legend class="label">Pay with</legend>
                    <div class="grid gap-2 sm:grid-cols-3">
                        @foreach($methods as $key => $label)
                            <label class="cursor-pointer">
                                <input type="radio" name="method" value="{{ $key }}" class="peer sr-only" @checked(old('method', 'fpx') === $key)>
                                <span class="block rounded-xl border-2 border-slate-200 px-3 py-2.5 text-center text-xs font-semibold text-slate-600 transition peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:text-brand-700">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                {{-- Credit / debit card form (card details are checked in the browser only and are never sent or saved) --}}
                <div id="card-panel" class="hidden rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-sm font-bold text-slate-800">Credit / debit card</p>
                        <div class="flex items-center gap-1.5" aria-hidden="true">
                            <span data-brand="visa" class="rounded bg-[#1a34c8] px-2 py-1 text-[11px] font-extrabold italic text-white opacity-60 transition">VISA</span>
                            <span data-brand="mastercard" class="flex items-center rounded bg-slate-800 px-1.5 py-1 opacity-60 transition"><span class="h-3.5 w-3.5 rounded-full bg-red-500"></span><span class="-ml-1.5 h-3.5 w-3.5 rounded-full bg-amber-400 opacity-90"></span></span>
                            <span data-brand="amex" class="rounded bg-[#0a78d1] px-1.5 py-1 text-[10px] font-extrabold leading-none text-white opacity-60 transition">AMEX</span>
                            <span data-brand="unionpay" class="rounded bg-gradient-to-r from-red-600 via-sky-700 to-teal-600 px-1.5 py-1 text-[10px] font-extrabold leading-none text-white opacity-60 transition">UnionPay</span>
                        </div>
                    </div>

                    <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800 ring-1 ring-amber-200">
                        Do not enter your real card. Card details are checked on this page and are never sent or saved. Test card: <button type="button" id="fill-test-card" class="font-bold underline">4242 4242 4242 4242</button>, any future date, any 3 digits.
                    </p>

                    <div class="mt-3 space-y-3">
                        <div>
                            <label class="sr-only" for="card_number">Card number</label>
                            <div class="relative">
                                <input class="input pr-10" id="card_number" type="text" inputmode="numeric" autocomplete="off" placeholder="Card number" maxlength="23">
                                <svg class="pointer-events-none absolute right-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                            </div>
                            <p class="card-err mt-1 hidden text-xs font-semibold text-red-600" data-for="card_number" role="alert"></p>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="sr-only" for="card_exp">Expiration date (MM / YY)</label>
                                <input class="input" id="card_exp" type="text" inputmode="numeric" autocomplete="off" placeholder="Expiration date (MM / YY)" maxlength="7">
                                <p class="card-err mt-1 hidden text-xs font-semibold text-red-600" data-for="card_exp" role="alert"></p>
                            </div>
                            <div>
                                <label class="sr-only" for="card_cvc">Security code</label>
                                <div class="relative">
                                    <input class="input pr-10" id="card_cvc" type="password" inputmode="numeric" autocomplete="off" placeholder="Security code" maxlength="4">
                                    <span class="absolute right-3 top-1/2 flex h-5 w-5 -translate-y-1/2 cursor-help items-center justify-center rounded-full border border-slate-400 text-[11px] font-bold text-slate-400" title="The 3 digits on the back of your card (4 digits on the front for American Express).">?</span>
                                </div>
                                <p class="card-err mt-1 hidden text-xs font-semibold text-red-600" data-for="card_cvc" role="alert"></p>
                            </div>
                        </div>
                        <div>
                            <label class="sr-only" for="card_name">Name on card</label>
                            <input class="input" id="card_name" type="text" autocomplete="off" placeholder="Name on card" maxlength="60">
                            <p class="card-err mt-1 hidden text-xs font-semibold text-red-600" data-for="card_name" role="alert"></p>
                        </div>
                    </div>
                    <p class="mt-3 flex items-center gap-1.5 text-xs text-slate-500">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                        All transactions are secure and encrypted.
                    </p>
                </div>

                {{-- Bank transfer: DuitNow account number (shown only when Bank transfer is chosen) --}}
                <div id="bank-panel" class="hidden rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <p class="text-sm font-bold text-slate-800">Pay with {{ config('servora.bank_transfer.name') }}</p>
                    <ol class="mt-2 list-decimal space-y-1 pl-5 text-xs text-slate-600">
                        <li>Enter the amount above.</li>
                        <li>Copy the account number below and transfer <strong>RM <span class="topup-amount">0</span></strong> using DuitNow or online banking.</li>
                        <li>Take a screenshot of the successful transfer and upload it below.</li>
                    </ol>
                    <div class="mt-3 rounded-xl bg-white p-3 ring-1 ring-slate-200">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">DuitNow account number</p>
                        <div class="mt-1 flex items-center justify-between gap-3">
                            <p id="bank-number" class="text-xl font-extrabold tracking-wider text-slate-900">{{ config('servora.bank_transfer.number') }}</p>
                            <button type="button" id="copy-bank" class="btn-ghost shrink-0 text-xs">Copy</button>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">Account name: <strong>{{ config('servora.bank_transfer.holder') }}</strong></p>
                    </div>
                </div>

                {{-- E-wallet: QR code (shown only when E-wallet is chosen) --}}
                <div id="ewallet-panel" class="hidden rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <p class="text-sm font-bold text-slate-800">Pay with {{ config('servora.ewallet.name') }}</p>
                    <ol class="mt-2 list-decimal space-y-1 pl-5 text-xs text-slate-600">
                        <li>Enter the amount above.</li>
                        <li>Scan the QR code with any banking app or e-wallet and transfer <strong>RM <span class="topup-amount">0</span></strong>.</li>
                        <li>Take a screenshot of the successful payment and upload it below.</li>
                    </ol>
                    <div class="mt-3 flex flex-col items-center">
                        <a href="{{ asset(config('servora.ewallet.qr')) }}" target="_blank" rel="noopener">
                            <img src="{{ asset(config('servora.ewallet.qr')) }}" alt="{{ config('servora.ewallet.name') }} QR code" class="w-56 rounded-xl ring-1 ring-slate-200">
                        </a>
                        <p class="mt-2 text-xs text-slate-500">Account name: <strong>{{ config('servora.ewallet.holder') }}</strong></p>
                    </div>
                </div>

                {{-- Payment proof (bank transfer and e-wallet) --}}
                <div id="proof-panel" class="hidden rounded-2xl border border-slate-200 bg-slate-50 p-4">
                    <div>
                        <label class="label" for="proof">Payment screenshot (JPG, PNG, WEBP or PDF, up to 2 MB)</label>
                        <input class="input" id="proof" name="proof" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf">
                        <p id="proof-hint" class="mt-1 hidden text-xs font-semibold text-red-600" role="alert"></p>
                    </div>
                    <p class="mt-2 text-xs text-amber-700">Your wallet is only topped up after an admin confirms the transfer.</p>
                </div>

                <button class="btn-accent w-full" id="topup-btn">Top up now</button>
            </form>
        </section>

        {{-- Withdraw --}}
        <section class="card p-6">
            <h2 class="font-extrabold text-slate-900">Withdraw to bank</h2>
            <p class="text-xs text-slate-400">Minimum RM {{ $minWithdraw }}. An admin reviews each request.</p>

            @if($hasBank)
                <p class="mt-3 rounded-xl bg-slate-50 p-3 text-sm text-slate-700">
                    <span class="font-semibold">{{ $user->bank_name }}</span> · {{ $user->bank_account_name }} · {{ $user->maskedBankAccount() }}
                </p>
            @else
                <p class="mt-3 rounded-xl bg-amber-50 p-3 text-sm text-amber-800 ring-1 ring-amber-200">Save your bank details below before you withdraw.</p>
            @endif

            <form method="POST" action="{{ route('wallet.withdraw') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="label" for="withdraw_amount">Amount (RM)</label>
                    <input class="input" id="withdraw_amount" name="withdraw_amount" type="number" min="{{ $minWithdraw }}" max="{{ $user->wallet_balance }}" step="1" required value="{{ old('withdraw_amount') }}" @disabled(! $canWithdraw)>
                    @if($hasBank && $user->wallet_balance < $minWithdraw)
                        <p class="mt-1 text-xs text-slate-400">You need at least RM {{ $minWithdraw }} in your wallet to withdraw.</p>
                    @endif
                </div>
                <div class="flex gap-2">
                    <button class="btn-primary flex-1" @disabled(! $canWithdraw)>Request withdrawal</button>
                    @if($canWithdraw)
                        <button type="button" onclick="document.getElementById('withdraw_amount').value = {{ $user->wallet_balance }}" class="btn-ghost">All</button>
                    @endif
                </div>
            </form>
        </section>
    </div>

    {{-- Bank details --}}
    <details class="card mt-6 p-6" {{ $hasBank && ! $errors->has('bank_name') && ! $errors->has('bank_account_name') && ! $errors->has('bank_account_number') ? '' : 'open' }}>
        <summary class="cursor-pointer font-extrabold text-slate-900">Bank details {{ $hasBank ? '(saved)' : '(required to withdraw)' }}</summary>
        <p class="mt-2 text-xs text-slate-400">Please use a made-up account number, not a real one. It is stored encrypted and only the last 4 digits are ever shown.</p>

        <form method="POST" action="{{ route('wallet.bank') }}" class="mt-4 grid gap-4 sm:grid-cols-3">
            @csrf
            <div>
                <label class="label" for="bank_name">Bank</label>
                <select class="input" id="bank_name" name="bank_name" required>
                    <option value="">Choose a bank</option>
                    @foreach($banks as $bank)
                        <option value="{{ $bank }}" @selected(old('bank_name', $user->bank_name) === $bank)>{{ $bank }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="bank_account_name">Account holder name</label>
                <input class="input" id="bank_account_name" name="bank_account_name" maxlength="100" required value="{{ old('bank_account_name', $user->bank_account_name) }}">
            </div>
            <div>
                <label class="label" for="bank_account_number">Account number</label>
                <input class="input" id="bank_account_number" name="bank_account_number" inputmode="numeric" maxlength="20" required placeholder="{{ $hasBank ? $user->maskedBankAccount() : 'Digits only' }}" value="{{ old('bank_account_number') }}">
            </div>
            <div class="sm:col-span-3">
                <button class="btn-primary">Save bank details</button>
            </div>
        </form>
    </details>

    {{-- Withdrawals --}}
    @if($withdrawals->isNotEmpty())
        <section class="card mt-6 p-6">
            <h2 class="font-extrabold text-slate-900">My withdrawals</h2>
            <ul class="mt-3 divide-y divide-slate-100">
                @foreach($withdrawals as $w)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div>
                            <p class="font-semibold text-slate-800">RM {{ $w->amount }} to {{ $w->bank_name }} {{ $w->maskedAccount() }}</p>
                            <p class="text-xs text-slate-500">{{ $w->created_at->format('d M Y, H:i') }}
                                @if($w->admin_note) · Admin note: {{ $w->admin_note }} @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="badge {{ $w->statusClasses() }}">{{ $w->statusLabel() }}</span>
                            @if($w->status === 'pending')
                                <form method="POST" action="{{ route('wallet.withdrawals.cancel', $w) }}" onsubmit="return confirm('Cancel this withdrawal? The money returns to your wallet.')">
                                    @csrf
                                    <button class="text-sm font-semibold text-red-600 hover:underline">Cancel</button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- E-wallet top up requests --}}
    @if($topups->isNotEmpty())
        <section class="card mt-6 p-6">
            <h2 class="font-extrabold text-slate-900">My bank / e-wallet top ups</h2>
            <div class="mt-3 divide-y divide-slate-100">
                @foreach($topups as $t)
                    <div class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                        <div>
                            <p class="font-semibold text-slate-800">RM {{ $t->amount }} <span class="text-xs font-normal text-slate-500">{{ $t->methodLabel() }}</span> <span class="badge {{ $t->statusClasses() }}">{{ $t->statusLabel() }}</span></p>
                            <p class="text-xs text-slate-500">{{ $t->created_at->format('d M Y, H:i') }}
                                @if($t->status === 'rejected' && $t->admin_note) · Admin note: {{ $t->admin_note }} @endif</p>
                        </div>
                        <a href="{{ $t->proofUrl() }}" target="_blank" rel="noopener" class="text-xs font-semibold text-brand-700 hover:underline">View my screenshot</a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- History --}}
    <section class="card mt-6 overflow-x-auto">
        <h2 class="px-6 pt-6 font-extrabold text-slate-900">Transaction history</h2>
        <table class="mt-3 w-full min-w-[36rem] text-left text-sm">
            <thead class="border-y border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-6 py-3">Date</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Details</th>
                    <th class="px-4 py-3 text-right">Amount</th>
                    <th class="px-6 py-3 text-right">Balance</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($transactions as $t)
                    <tr>
                        <td class="whitespace-nowrap px-6 py-3 text-slate-500">{{ $t->created_at->format('d M Y, H:i') }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-700">{{ $t->label() }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $t->description }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-extrabold {{ $t->isCredit() ? 'text-emerald-600' : 'text-slate-800' }}">{{ $t->isCredit() ? '+' : '−' }} RM {{ abs($t->amount) }}</td>
                        <td class="whitespace-nowrap px-6 py-3 text-right text-slate-500">RM {{ $t->balance_after }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-10 text-center text-slate-500">No transactions yet. Top up to get started.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4">{{ $transactions->links() }}</div>
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const form   = document.getElementById('topup-form');
    const panel  = document.getElementById('ewallet-panel');
    const amount = document.getElementById('topup_amount');
    const proof  = document.getElementById('proof');
    const hint   = document.getElementById('proof-hint');
    const btn    = document.getElementById('topup-btn');

    const bankPanel  = document.getElementById('bank-panel');
    const proofPanel = document.getElementById('proof-panel');

    function method() {
        const r = form.querySelector('input[name=method]:checked');
        return r ? r.value : '';
    }
    function refresh() {
        const m = method();
        const manual = m === 'fpx' || m === 'ewallet';
        bankPanel.classList.toggle('hidden', m !== 'fpx');
        panel.classList.toggle('hidden', m !== 'ewallet');
        proofPanel.classList.toggle('hidden', !manual);
        document.getElementById('card-panel').classList.toggle('hidden', m !== 'card');
        proof.required = manual;
        btn.textContent = manual ? 'I have paid: send for admin to confirm'
            : (m === 'card' ? 'Pay RM ' + (amount.value || '0') + '' : 'Top up now');
        document.querySelectorAll('.topup-amount').forEach(el => el.textContent = amount.value || '0');
    }
    form.querySelectorAll('input[name=method]').forEach(r => r.addEventListener('change', refresh));
    amount.addEventListener('input', refresh);

    proof.addEventListener('change', () => {
        hint.classList.add('hidden');
        const f = proof.files[0];
        if (!f) return;
        const ext = f.name.split('.').pop().toLowerCase();
        let msg = '';
        if (!['jpg', 'jpeg', 'png', 'webp', 'pdf'].includes(ext)) msg = 'Only JPG, PNG, WEBP photos or PDF files can be uploaded.';
        else if (f.size > 2 * 1024 * 1024) msg = 'That file is bigger than 2 MB. Please choose a smaller one.';
        if (msg) { hint.textContent = msg; hint.classList.remove('hidden'); proof.value = ''; }
    });
    document.getElementById('copy-bank').addEventListener('click', async e => {
        const b = e.currentTarget, text = document.getElementById('bank-number').textContent.trim();
        try {
            await navigator.clipboard.writeText(text);
        } catch (err) {
            const t = document.createElement('textarea');
            t.value = text; document.body.appendChild(t); t.select();
            try { document.execCommand('copy'); } catch (e2) {}
            t.remove();
        }
        b.textContent = 'Copied!';
        setTimeout(() => b.textContent = 'Copy', 2000);
    });

    // ---- Card form: formatting and checks in the browser only; the card fields are never submitted ----
    const cn = document.getElementById('card_number'), ce = document.getElementById('card_exp'),
          cc = document.getElementById('card_cvc'), cname = document.getElementById('card_name');

    function brandOf(d) {
        if (/^4/.test(d)) return 'visa';
        if (/^(5[1-5]|2(2[2-9]|[3-6]|7[01]|720))/.test(d)) return 'mastercard';
        if (/^3[47]/.test(d)) return 'amex';
        if (/^62/.test(d)) return 'unionpay';
        return '';
    }
    function luhn(d) {
        let sum = 0, alt = false;
        for (let i = d.length - 1; i >= 0; i--) {
            let n = +d[i];
            if (alt) { n *= 2; if (n > 9) n -= 9; }
            sum += n; alt = !alt;
        }
        return d.length > 0 && sum % 10 === 0;
    }
    function showBrand() {
        const b = brandOf(cn.value.replace(/\D/g, ''));
        document.querySelectorAll('[data-brand]').forEach(el => {
            el.style.opacity = !b ? '0.6' : (el.dataset.brand === b ? '1' : '0.25');
        });
        cc.maxLength = b === 'amex' ? 4 : 3;
    }
    cn.addEventListener('input', () => {
        const d = cn.value.replace(/\D/g, '');
        const amex = brandOf(d) === 'amex';
        const digits = d.slice(0, amex ? 15 : 19);
        cn.value = (amex
            ? [digits.slice(0, 4), digits.slice(4, 10), digits.slice(10, 15)]
            : digits.match(/.{1,4}/g) || []).filter(Boolean).join(' ');
        showBrand();
    });
    ce.addEventListener('input', e => {
        let d = ce.value.replace(/\D/g, '').slice(0, 4);
        if (d.length === 1 && +d > 1) d = '0' + d;
        ce.value = d.length > 2 ? d.slice(0, 2) + ' / ' + d.slice(2) : (d.length === 2 && e.inputType !== 'deleteContentBackward' ? d + ' / ' : d);
    });
    cc.addEventListener('input', () => { cc.value = cc.value.replace(/\D/g, ''); });
    document.getElementById('fill-test-card').addEventListener('click', () => {
        cn.value = '4242 4242 4242 4242'; ce.value = '12 / 30'; cc.value = '123'; cname.value = cname.value || 'TEST USER';
        showBrand(); clearCardErrors();
    });

    function cardError(id, msg) {
        const el = document.querySelector('.card-err[data-for=' + id + ']');
        el.textContent = msg; el.classList.remove('hidden');
        return false;
    }
    function clearCardErrors() {
        document.querySelectorAll('.card-err').forEach(el => el.classList.add('hidden'));
    }
    function cardValid() {
        clearCardErrors();
        let ok = true, first = null;
        const fail = (id, msg) => { cardError(id, msg); ok = false; first = first || id; };

        const d = cn.value.replace(/\D/g, ''), b = brandOf(d);
        if (!d) fail('card_number', 'Enter your card number.');
        else if (d.length < (b === 'amex' ? 15 : 13) || !luhn(d)) fail('card_number', 'This card number is not valid.');

        const m = ce.value.match(/^(\d{2}) \/ (\d{2})$/);
        if (!m) fail('card_exp', 'Enter the expiry date as MM / YY.');
        else {
            const mm = +m[1], yy = 2000 + +m[2], now = new Date();
            if (mm < 1 || mm > 12) fail('card_exp', 'The month must be 01 to 12.');
            else if (yy < now.getFullYear() || (yy === now.getFullYear() && mm < now.getMonth() + 1)) fail('card_exp', 'This card has expired.');
            else if (yy > now.getFullYear() + 20) fail('card_exp', 'The expiry year is too far away.');
        }

        const need = b === 'amex' ? 4 : 3;
        if (!/^\d+$/.test(cc.value) || cc.value.length !== need) fail('card_cvc', 'Enter the ' + need + '-digit security code.');

        if (cname.value.trim().length < 2) fail('card_name', 'Enter the name on the card.');

        if (first) document.getElementById(first).focus();
        return ok;
    }
    form.addEventListener('submit', e => {
        if (method() === 'card' && !cardValid()) e.preventDefault();
    });
    showBrand();
    refresh();
})();
</script>
@endpush
