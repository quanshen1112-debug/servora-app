@extends('layouts.app')
@section('title', 'Verify your email · Servora')

@section('content')
<div class="mx-auto max-w-md px-4 py-12">
    <div class="card p-8">
        <h1 class="text-2xl font-extrabold text-slate-900">Check your email</h1>
        <p class="mt-1 text-sm text-slate-500">We sent a 6-digit code to <strong>{{ $email }}</strong>. Type it below to finish creating your account.</p>

        @if(session('status'))
            <p class="mt-4 rounded-lg bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-700">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('register.verify.check') }}" class="mt-6 space-y-4">
            @csrf
            @include('partials.errors')
            <div>
                <label class="label" for="code">Verification code</label>
                <input class="input text-center text-2xl font-bold tracking-[0.5em]" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required autofocus placeholder="000000">
            </div>
            <button class="btn-primary w-full" type="submit">Verify and create account</button>
        </form>

        <div class="mt-5 flex items-center justify-between text-sm">
            <form method="POST" action="{{ route('register.resend') }}">
                @csrf
                <button class="font-semibold text-brand-700 hover:underline" type="submit">Send a new code</button>
                @if($cooldown > 0)<span class="text-xs text-slate-400"> (wait {{ $cooldown }}s)</span>@endif
            </form>
            <form method="POST" action="{{ route('register.cancel') }}">
                @csrf
                <button class="font-semibold text-slate-500 hover:underline" type="submit">Wrong email? Start again</button>
            </form>
        </div>
        <p class="mt-4 text-xs text-slate-400">The code works for 10 minutes. Check the spam folder if you do not see it.</p>
    </div>
</div>
@endsection
