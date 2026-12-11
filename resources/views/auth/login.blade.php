@extends('layouts.app')
@section('title', 'Log in · Servora')

@section('content')
<div class="mx-auto max-w-md px-4 py-14">
    <div class="card p-8">
        <h1 class="text-2xl font-extrabold text-slate-900">Welcome back</h1>
        <p class="mt-1 text-sm text-slate-500">Log in to chat with providers and manage your jobs.</p>

        <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
            @csrf
            @include('partials.errors')

            <div>
                <label class="label" for="email">Email</label>
                <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
            </div>
            <div>
                <label class="label" for="password">Password</label>
                <input class="input" id="password" type="password" name="password" required autocomplete="current-password">
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400"> Remember me
            </label>

            <button type="submit" class="btn-primary w-full">Log in</button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-500">
            New to Servora? <a class="font-semibold text-brand-700 hover:underline" href="{{ route('register') }}">Create an account</a>
        </p>

        @if(session('suspended'))
            <div class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <p class="font-semibold">Your account is suspended.</p>
                <p class="mt-1 text-xs">Contact customer service to find out why. We will reply with the reason and what you can do next.</p>
                <a class="btn-primary mt-3 w-full" href="{{ route('support.create', ['email' => old('email'), 'subject' => 'My account is suspended']) }}">Contact customer service</a>
            </div>
        @endif

        <p class="mt-4 text-center text-sm text-slate-500">
            Problem with your account or a payment?
            <a class="font-semibold text-brand-700 hover:underline" href="{{ route('support.create', ['email' => old('email')]) }}">Contact customer service</a>
            · <a class="font-semibold text-brand-700 hover:underline" href="{{ route('support.track') }}">Check my reply</a>
        </p>

        <div class="mt-6 rounded-xl bg-slate-50 p-4 text-xs text-slate-500">
            <p class="mb-1 font-semibold text-slate-600">Sample accounts (password: <code>password</code>)</p>
            <p>Admin: admin@servora.test</p>
            <p>Customer: aina@servora.test</p>
            <p>Provider: faizal@servora.test</p>
        </div>
    </div>
</div>
@endsection
