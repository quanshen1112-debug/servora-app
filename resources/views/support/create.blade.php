@extends('layouts.app')
@section('title', 'Customer service chat · Servora')

@section('content')
<div class="mx-auto max-w-2xl px-4 py-10">
    <h1 class="text-2xl font-extrabold text-slate-900">Customer service chat</h1>
    <p class="mt-1 mb-5 text-sm text-slate-500">Account suspended, payment problem, or want to report a scam? Chat with our team. You do <strong>not</strong> need to log in. Keep talking in the same chat, no need to wait for one reply at a time.</p>

    @include('partials.support-widget', ['inline' => true])

    <p class="mt-6 text-center text-sm text-slate-500">
        <a class="font-semibold text-brand-700 hover:underline" href="{{ route('login') }}">Back to log in</a>
    </p>
</div>
@endsection
