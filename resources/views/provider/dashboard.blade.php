@extends('layouts.app')
@section('title', 'Provider dashboard · Servora')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-10">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900">Hello, {{ auth()->user()->name }}</h1>
            <p class="mt-1 text-sm text-slate-500">Manage your profile, skills and customer chats.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('providers.show', $profile->id) }}" class="btn-ghost">View public profile</a>
            <a href="{{ route('provider.earnings') }}" class="btn-ghost">Earnings</a>
            <a href="{{ route('provider.profile.edit') }}" class="btn-primary">Edit profile</a>
        </div>
    </div>

    @unless($profile->is_published)
        <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Your profile is hidden. Turn on "Show my profile in the directory" in <a class="font-semibold underline" href="{{ route('provider.profile.edit') }}">Edit profile</a> so customers can find you.
        </div>
    @endunless

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Open chats</p>
            <p class="mt-1 text-3xl font-extrabold text-slate-900">{{ $counts['open'] }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Deals to do</p>
            <p class="mt-1 text-3xl font-extrabold text-sky-600">{{ $counts['deals'] }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Jobs completed</p>
            <p class="mt-1 text-3xl font-extrabold text-emerald-600">{{ $counts['completed'] }}</p>
        </div>
        <div class="card p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Rating</p>
            <p class="mt-1 text-3xl font-extrabold text-slate-900">
                {{ $profile->reviews_count ? number_format($profile->reviews_avg_rating, 1) : '—' }}
                <span class="text-base font-medium text-slate-400">({{ $profile->reviews_count }} reviews)</span>
            </p>
            <p class="mt-1 text-xs text-slate-500">Replies in {{ $profile->responseLabel() }}</p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]">
        <section class="card min-w-0 p-6">
            <div class="flex items-center justify-between">
                <h2 class="font-extrabold text-slate-900">Recent chats</h2>
                <a href="{{ route('conversations.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">View all</a>
            </div>

            @forelse($recent as $c)
                <a href="{{ route('conversations.show', $c) }}" class="mt-3 flex items-center justify-between gap-3 rounded-xl border border-slate-100 p-3 transition hover:bg-slate-50">
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-slate-800">{{ $c->customer->name }}
                            @if($c->skill)<span class="font-normal text-slate-500">· {{ $c->skill->name }}</span>@endif
                        </p>
                        <p class="truncate text-sm text-slate-500">{{ $c->latestMessage?->body ?: ($c->latestMessage?->attachment_path ? '📎 Sent a file' : '') }}</p>
                    </div>
                    <span class="badge shrink-0 {{ $c->statusClasses() }}">{{ $c->statusLabel() }}</span>
                </a>
            @empty
                <p class="mt-4 text-sm text-slate-500">No chats yet. Complete your profile to start getting requests.</p>
            @endforelse
        </section>

        <aside class="space-y-4">
            <section class="card p-6">
                <div class="flex items-center justify-between">
                    <h2 class="font-extrabold text-slate-900">Profile strength</h2>
                    <span class="text-sm font-extrabold text-brand-700">{{ $completeness }}%</span>
                </div>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full bg-brand-500" style="width: {{ $completeness }}%"></div>
                </div>
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach($checks as $label => $done)
                        <li class="flex items-center gap-2 {{ $done ? 'text-slate-700' : 'text-slate-400' }}">
                            <span class="grid h-5 w-5 place-items-center rounded-full text-xs {{ $done ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100' }}">{{ $done ? '✓' : '' }}</span>
                            {{ $label }}
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="card p-6">
                <h2 class="font-extrabold text-slate-900">Your licence</h2>
                @if($profile->license_verified)
                    <p class="mt-2 text-sm text-emerald-700">✔ Verified. You can charge up to RM {{ config('servora.max_rate_licensed') }} per skill.</p>
                @elseif($profile->hasLicense())
                    <p class="mt-2 text-sm text-amber-700">Waiting for an admin to verify it. Until then the limit is RM {{ config('servora.max_rate_unlicensed') }} per skill.</p>
                @else
                    <p class="mt-2 text-sm text-slate-600">A licence is optional, but verified providers can charge up to RM {{ config('servora.max_rate_licensed') }} per skill instead of RM {{ config('servora.max_rate_unlicensed') }}.</p>
                    <a href="{{ route('provider.profile.edit') }}" class="btn-ghost mt-3 w-full">Upload licence</a>
                @endif
            </section>
        </aside>
    </div>
</div>
@endsection
