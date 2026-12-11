@extends('layouts.app')
@section('title', 'Message sent · Servora')

@section('content')
<div class="mx-auto max-w-xl px-4 py-14">
    <div class="card p-8 text-center">
        <p class="text-4xl">✅</p>
        <h1 class="mt-2 text-2xl font-extrabold text-slate-900">Message sent</h1>
        <p class="mt-1 text-sm text-slate-500">Our customer service team will reply as soon as possible. Save this reference code. You need it, with your email, to read the reply.</p>

        <p class="mx-auto mt-5 inline-block rounded-xl bg-brand-50 px-6 py-3 text-2xl font-extrabold tracking-widest text-brand-700">{{ $code }}</p>

        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <a class="btn-primary" href="{{ route('support.track') }}">Check my reply</a>
            <a class="btn-ghost" href="{{ route('login') }}">Back to log in</a>
        </div>
    </div>
</div>
@endsection
