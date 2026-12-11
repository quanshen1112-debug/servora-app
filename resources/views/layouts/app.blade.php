<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Servora – trusted help at home')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Tailwind via CDN keeps this project free of any Node/Vite build step. --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
                    colors: {
                        brand: {
                            50: '#effaf8', 100: '#d4f1ec', 200: '#a9e3da', 300: '#74cfc3', 400: '#43b5a8',
                            500: '#2a9a8e', 600: '#1f7c74', 700: '#1c635e', 800: '#1a504d', 900: '#194341',
                        },
                        coral: { 400: '#ff8f73', 500: '#ff7a59', 600: '#f0623f' },
                        cream: '#fbf7f2',
                    },
                },
            },
        };
    </script>
    <style type="text/tailwindcss">
        @layer components {
            .btn-primary { @apply inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-400 focus:ring-offset-2 disabled:opacity-50; }
            .btn-accent  { @apply inline-flex items-center justify-center gap-2 rounded-xl bg-coral-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-coral-600 focus:outline-none focus:ring-2 focus:ring-coral-400 focus:ring-offset-2 disabled:opacity-50; }
            .btn-ghost   { @apply inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-brand-400 focus:ring-offset-2; }
            .btn-danger  { @apply inline-flex items-center justify-center gap-2 rounded-xl border border-red-200 bg-white px-4 py-2.5 text-sm font-semibold text-red-600 transition hover:bg-red-50; }
            .input       { @apply block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 shadow-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200; }
            .label       { @apply mb-1.5 block text-sm font-semibold text-slate-700; }
            .card        { @apply rounded-2xl border border-slate-200 bg-white shadow-sm; }
            .badge       { @apply inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold; }
        }
    </style>
    @stack('head')
</head>
<body class="min-h-screen bg-cream font-sans text-slate-800 antialiased">

@php
    $authUser = auth()->user();
    // Admin alert: open flagged chat messages (shown as a red badge and a banner on every admin page).
    $openFlags = 0;
    $openHighFlags = 0;
    $openTickets = 0;
    $pendingTopups = 0;
    if ($authUser && $authUser->role === 'admin') {
        try {
            $openFlags     = \App\Models\MessageFlag::where('status', 'open')->count();
            $openHighFlags = \App\Models\MessageFlag::where('status', 'open')->where('risk', 'high')->count();
            $openTickets   = \App\Models\SupportTicket::where('status', 'open')->count();
            $pendingTopups = \App\Models\TopupRequest::where('status', 'pending')->count();
        } catch (\Throwable $e) {
            // message_flags table not migrated yet: skip the alert instead of breaking the page
        }
    }
@endphp

<header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 backdrop-blur">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
        <a href="{{ route('home') }}" class="flex items-center gap-2 text-xl font-extrabold tracking-tight text-brand-800">
            <span class="grid h-8 w-8 place-items-center rounded-lg bg-brand-600 text-white">S</span>
            Servora
            @if($authUser && $authUser->role === 'admin')
                <span class="rounded-md bg-brand-100 px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider text-brand-700">Admin</span>
            @endif
        </a>

        <nav class="flex flex-wrap items-center gap-1 text-sm font-semibold text-slate-600">
            @guest
                <a class="rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('providers.index') }}">Find providers</a>
                <a class="rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('register', ['role' => 'provider']) }}">Become a provider</a>
                <a class="rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('login') }}">Log in</a>
                <a class="btn-primary ml-1" href="{{ route('register') }}">Sign up</a>
            @endguest

            @auth
                @if($authUser->role === 'admin')
                    {{-- Admin links are in the tab bar below the header --}}
                @elseif($authUser->role === 'provider')
                    <a class="rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('provider.dashboard') }}">Dashboard</a>
                    <a class="rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('provider.profile.edit') }}">My profile</a>
                    <a class="rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('provider.earnings') }}">Earnings</a>
                    <a class="rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('wallet.index') }}">Wallet <span class="ml-1 rounded-full bg-brand-100 px-2 py-0.5 text-xs font-bold text-brand-700">RM {{ number_format($authUser->wallet_balance) }}</span></a>
                    <a class="rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('conversations.index') }}">Chats</a>
                    <a class="rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('providers.index') }}">Directory</a>
                @else
                    <a class="rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('providers.index') }}">Find providers</a>
                    <a class="rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('conversations.index') }}">My chats</a>
                    <a class="rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('wallet.index') }}">Wallet <span class="ml-1 rounded-full bg-brand-100 px-2 py-0.5 text-xs font-bold text-brand-700">RM {{ number_format($authUser->wallet_balance) }}</span></a>
                    <a class="rounded-lg px-3 py-2 hover:bg-slate-100" href="{{ route('account.edit') }}">My account</a>
                @endif

                <span class="mx-1 hidden h-5 w-px bg-slate-300 sm:block"></span>
                <span class="hidden px-2 text-slate-500 sm:inline">{{ $authUser->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg px-3 py-2 text-slate-600 hover:bg-slate-100">Log out</button>
                </form>
            @endauth
        </nav>
    </div>

    @if($authUser && $authUser->role === 'admin')
        @php
            $adminGroups = [
                [['Dashboard', 'admin.dashboard', 'admin.dashboard', 0]],
                [['Chats', 'admin.chats.index', 'admin.chats.*', 0], ['Providers', 'admin.providers.index', 'admin.providers.*', 0], ['Users', 'admin.users.index', 'admin.users.*', 0]],
                [['Payments', 'admin.payments.index', 'admin.payments.*', 0], ['Withdrawals', 'admin.withdrawals.index', 'admin.withdrawals.*', 0], ['Top ups', 'admin.topups.index', 'admin.topups.*', $pendingTopups]],
                [['Flags', 'admin.flags.index', 'admin.flags.*', $openFlags], ['Support', 'admin.support.index', 'admin.support.*', $openTickets]],
            ];
        @endphp
        <div class="border-t border-slate-200/80 bg-white/60">
            <nav class="mx-auto flex max-w-6xl items-center gap-1 overflow-x-auto overflow-y-hidden px-4 text-sm font-semibold" aria-label="Admin">
                @foreach($adminGroups as $gi => $group)
                    @if($gi > 0)<span class="mx-2 h-5 w-px shrink-0 bg-slate-200"></span>@endif
                    @foreach($group as [$label, $route, $pattern, $count])
                        @php $active = request()->routeIs($pattern); @endphp
                        <a href="{{ route($route) }}" @if($active) aria-current="page" @endif
                           class="-mb-px flex shrink-0 items-center gap-1.5 whitespace-nowrap border-b-2 px-3 py-2.5 transition {{ $active ? 'border-brand-600 text-brand-700' : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-800' }}">
                            {{ $label }}
                            @if($count > 0)<span class="rounded-full bg-red-600 px-1.5 py-0.5 text-[11px] font-bold leading-none text-white">{{ $count }}</span>@endif
                        </a>
                    @endforeach
                @endforeach
            </nav>
        </div>
    @endif
</header>

@if($openFlags > 0 && ! request()->routeIs('admin.flags.*'))
    <div class="mx-auto mt-4 max-w-6xl px-4">
        <a href="{{ route('admin.flags.index') }}" class="block rounded-xl border px-4 py-3 text-sm font-semibold {{ $openHighFlags ? 'border-red-300 bg-red-50 text-red-800' : 'border-amber-300 bg-amber-50 text-amber-800' }}">
            ⚠ Safety alert: {{ $openFlags }} chat {{ \Illuminate\Support\Str::plural('message', $openFlags) }} flagged by the checker{{ $openHighFlags ? " ({$openHighFlags} high risk)" : '' }}. Click to review →
        </a>
    </div>
@endif

@if(session('status'))
    <div class="mx-auto mt-4 max-w-6xl px-4">
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('status') }}
        </div>
    </div>
@endif

@if(session('warning'))
    <div class="mx-auto mt-4 max-w-6xl px-4">
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800">
            {{ session('warning') }}
        </div>
    </div>
@endif

<main>
    @yield('content')
</main>

<footer class="mt-16 border-t border-slate-200 bg-white">
    <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-8 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between">
        <p><span class="font-bold text-brand-800">Servora</span> · Everyday home help, from people you can compare and trust.</p>
        <p>Serving all of Malaysia · Class project</p>
    </div>
</footer>

@if(! ($authUser && $authUser->role === 'admin') && ! request()->routeIs('support.*'))
    @include('partials.support-widget')
@endif

<script>
// Shows a visible warning (and blocks sending) when a textarea with data-max is too long, instead of silently cutting the text.
document.querySelectorAll('textarea[data-max]').forEach(function (ta) {
    var max = parseInt(ta.dataset.max, 10);
    var hint = document.createElement('p');
    hint.className = 'mt-1 hidden text-xs font-semibold';
    hint.setAttribute('role', 'alert');
    ta.insertAdjacentElement('afterend', hint);
    function check() {
        var n = ta.value.length;
        if (n > max) {
            hint.textContent = 'Too long: the maximum is ' + max + ' characters and you typed ' + n + '. Please shorten it.';
            hint.className = 'mt-1 text-xs font-semibold text-red-600';
            ta.setCustomValidity('Please shorten this text to ' + max + ' characters or less.');
        } else if (n >= max - 100) {
            hint.textContent = n + ' / ' + max + ' characters';
            hint.className = 'mt-1 text-xs font-semibold text-amber-600';
            ta.setCustomValidity('');
        } else {
            hint.className = 'mt-1 hidden text-xs font-semibold';
            ta.setCustomValidity('');
        }
    }
    ta.addEventListener('input', check);
    check();
});
</script>
@stack('scripts')
</body>
</html>
