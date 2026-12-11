@extends('layouts.app')
@section('title', 'Sign up · Servora')

@section('content')
@php $selectedRole = old('role', $role === 'provider' ? 'provider' : 'customer'); @endphp
<div class="mx-auto max-w-xl px-4 py-12">
    <div class="card p-8">
        <h1 class="text-2xl font-extrabold text-slate-900">Create your Servora account</h1>
        <p class="mt-1 text-sm text-slate-500">It takes less than a minute.</p>

        <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-5">
            @csrf
            @include('partials.errors')

            <fieldset>
                <legend class="label">I want to…</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="cursor-pointer">
                        <input type="radio" name="role" value="customer" class="peer sr-only" {{ $selectedRole === 'customer' ? 'checked' : '' }}>
                        <div class="rounded-xl border-2 border-slate-200 p-4 transition peer-checked:border-brand-600 peer-checked:bg-brand-50">
                            <p class="font-bold text-slate-900">Find a provider</p>
                            <p class="mt-0.5 text-xs text-slate-500">Get repairs, cleaning and more at home.</p>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="role" value="provider" class="peer sr-only" {{ $selectedRole === 'provider' ? 'checked' : '' }}>
                        <div class="rounded-xl border-2 border-slate-200 p-4 transition peer-checked:border-brand-600 peer-checked:bg-brand-50">
                            <p class="font-bold text-slate-900">Offer my services</p>
                            <p class="mt-0.5 text-xs text-slate-500">List your skills and get hired.</p>
                        </div>
                    </label>
                </div>
            </fieldset>

            <div>
                <label class="label" for="name">Full name</label>
                <input class="input" id="name" name="name" value="{{ old('name') }}" required autocomplete="name">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="email">Email</label>
                    <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
                </div>
                <div>
                    <label class="label" for="phone">Phone</label>
                    <input class="input" id="phone" name="phone" value="{{ old('phone') }}" placeholder="01x-xxxxxxx" required autocomplete="tel">
                </div>
            </div>

            <div>
                <label class="label" for="state">State</label>
                <select class="input" id="state" name="state" required>
                    <option value="">Choose your state</option>
                    @foreach(config('servora.states') as $state)
                        <option value="{{ $state }}" @selected(old('state') === $state)>{{ $state }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="password">Password</label>
                    <input class="input" id="password" type="password" name="password" minlength="8" required autocomplete="new-password">
                </div>
                <div>
                    <label class="label" for="password_confirmation">Confirm password</label>
                    <input class="input" id="password_confirmation" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
                </div>
            </div>

            <button type="submit" class="btn-primary w-full">Create account</button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-500">
            Already have an account? <a class="font-semibold text-brand-700 hover:underline" href="{{ route('login') }}">Log in</a>
        </p>
    </div>
</div>
@endsection
