@extends('layouts.app')
@section('title', 'Servora – trusted help at home, anywhere in Malaysia')

@section('content')

{{-- Hero --}}
<section class="relative overflow-hidden bg-gradient-to-br from-brand-800 via-brand-700 to-brand-600 text-white">
    <div class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-brand-500/30 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-32 left-10 h-80 w-80 rounded-full bg-coral-500/20 blur-3xl"></div>

    <div class="relative mx-auto max-w-6xl px-4 py-16 sm:py-24">
        <p class="mb-4 inline-flex rounded-full bg-white/15 px-3 py-1 text-xs font-semibold tracking-wide">Made for people living on their own</p>
        <h1 class="max-w-2xl text-4xl font-extrabold leading-tight sm:text-5xl">
            Something broke at home? Find someone you can trust to fix it.
        </h1>
        <p class="mt-5 max-w-xl text-lg text-brand-100">
            Compare price, quality, reviews and reply speed of local pipe, aircond and cleaning
            providers in every state of Malaysia. Chat, agree the price, done.
        </p>

        <form action="{{ route('providers.index') }}" method="GET" class="mt-8 flex max-w-2xl flex-col gap-3 rounded-2xl bg-white p-3 shadow-xl sm:flex-row">
            <input name="q" class="min-w-0 flex-1 rounded-xl border-0 bg-slate-50 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:ring-2 focus:ring-brand-400" placeholder="What do you need? e.g. leaking pipe, aircond…">
            <select name="state" class="rounded-xl border-0 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:ring-2 focus:ring-brand-400">
                <option value="">All Malaysia</option>
                @foreach(config('servora.states') as $state)
                    <option value="{{ $state }}">{{ $state }}</option>
                @endforeach
            </select>
            <button class="btn-accent px-6 py-3">Search</button>
        </form>

        <dl class="mt-10 flex flex-wrap gap-x-10 gap-y-4 text-sm">
            <div><dt class="text-brand-200">Providers</dt><dd class="text-2xl font-extrabold">{{ $stats['providers'] }}</dd></div>
            <div><dt class="text-brand-200">Jobs completed</dt><dd class="text-2xl font-extrabold">{{ $stats['jobs'] }}</dd></div>
            <div><dt class="text-brand-200">States covered</dt><dd class="text-2xl font-extrabold">{{ $stats['states'] }}</dd></div>
        </dl>
    </div>
</section>

{{-- Services --}}
<section class="mx-auto max-w-6xl px-4 py-14">
    <div class="flex items-end justify-between">
        <div>
            <h2 class="text-2xl font-extrabold text-slate-900">Browse by service</h2>
            <p class="mt-1 text-sm text-slate-500">Pick what you need and compare providers side by side.</p>
        </div>
        <a href="{{ route('providers.index') }}" class="hidden text-sm font-semibold text-brand-700 hover:underline sm:block">See all providers →</a>
    </div>

    <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @foreach($skills as $skill)
            <a href="{{ route('providers.index', ['skill' => $skill->id]) }}" class="card group p-4 transition hover:border-brand-400 hover:shadow-md">
                <p class="font-bold text-slate-900 group-hover:text-brand-700">{{ $skill->name }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $skill->providers_count }} {{ \Illuminate\Support\Str::plural('provider', $skill->providers_count) }}</p>
            </a>
        @endforeach
    </div>
</section>

{{-- How it works --}}
<section class="bg-white">
    <div class="mx-auto max-w-6xl px-4 py-14">
        <h2 class="text-2xl font-extrabold text-slate-900">How Servora works</h2>
        <div class="mt-8 grid gap-6 md:grid-cols-4">
            @foreach([
                ['1', 'Search & filter', 'Filter by state, price range, and the day and time you need help.'],
                ['2', 'Compare', 'See price, rating, work efficiency and reply speed for up to 4 providers.'],
                ['3', 'Chat & agree', 'Negotiate the price and time in our chat. Both sides confirm the deal.'],
                ['4', 'Review anonymously', 'After the job, rate your provider. Your name is never shown.'],
            ] as [$n, $title, $text])
                <div>
                    <div class="mb-3 grid h-10 w-10 place-items-center rounded-xl bg-brand-100 font-extrabold text-brand-700">{{ $n }}</div>
                    <h3 class="font-bold text-slate-900">{{ $title }}</h3>
                    <p class="mt-1 text-sm text-slate-500">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Top providers --}}
@if($topProviders->isNotEmpty())
<section class="mx-auto max-w-6xl px-4 py-14">
    <h2 class="text-2xl font-extrabold text-slate-900">Top-rated providers</h2>
    <div class="mt-6 grid gap-5 md:grid-cols-3">
        @foreach($topProviders as $p)
            @include('partials.provider-card', ['p' => $p])
        @endforeach
    </div>
</section>
@endif

{{-- Provider CTA --}}
<section class="mx-auto max-w-6xl px-4 pb-6">
    <div class="rounded-3xl bg-gradient-to-r from-coral-500 to-coral-400 p-8 text-white sm:p-12">
        <h2 class="text-2xl font-extrabold sm:text-3xl">Have a skill? Get hired on Servora.</h2>
        <p class="mt-2 max-w-xl text-white/90">Create a free profile, list what you are expert at, upload your licence for higher pricing, and let customers come to you.</p>
        <a href="{{ route('register', ['role' => 'provider']) }}" class="mt-6 inline-flex rounded-xl bg-white px-5 py-3 text-sm font-bold text-coral-600 shadow hover:bg-cream">Become a provider</a>
    </div>
</section>

@endsection
