@extends('layouts.app')
@section('title', $profile->user->name . ' · Servora')

@section('content')
@php $viewer = auth()->user(); @endphp
<div class="mx-auto max-w-6xl px-4 py-10">
    <a href="{{ route('providers.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">← Back to providers</a>

    @unless($profile->is_published)
        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            This profile is hidden from the public directory.
        </div>
    @endunless

    <div class="mt-4 grid gap-6 lg:grid-cols-[1fr_360px]">

        {{-- Left column --}}
        <div class="space-y-6">
            <section class="card p-6">
                <div class="flex flex-col gap-5 sm:flex-row">
                    @if($profile->photoUrl())
                        <img src="{{ $profile->photoUrl() }}" alt="{{ $profile->user->name }}" class="h-28 w-28 rounded-3xl object-cover">
                    @else
                        <div class="grid h-28 w-28 shrink-0 place-items-center rounded-3xl bg-brand-100 text-3xl font-extrabold text-brand-700">{{ $profile->initials() }}</div>
                    @endif

                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-2xl font-extrabold text-slate-900">{{ $profile->user->name }}</h1>
                            @if($profile->license_verified)
                                <span class="badge bg-emerald-100 text-emerald-800">✔ Verified licence</span>
                            @elseif($profile->hasLicense())
                                <span class="badge bg-amber-100 text-amber-800">Licence pending check</span>
                            @endif
                        </div>
                        <p class="mt-1 text-slate-600">{{ $profile->headline ?: 'Home service provider' }}</p>
                        <p class="mt-1 text-sm text-slate-500">📍 {{ $profile->city ? $profile->city . ', ' : '' }}{{ $profile->state }} · {{ $profile->years_experience }} {{ \Illuminate\Support\Str::plural('year', $profile->years_experience) }} experience</p>
                        <p class="mt-1 text-sm text-slate-500">🕘 {{ $profile->workTimeLabel() }}</p>
                    </div>
                </div>

                <dl class="mt-6 grid grid-cols-2 gap-4 border-t border-slate-100 pt-5 sm:grid-cols-4">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Rating</dt>
                        <dd class="mt-1 font-extrabold">
                            @if($profile->reviews_count)
                                {{ number_format($profile->reviews_avg_rating, 1) }} <span class="text-amber-400">★</span>
                                <span class="text-sm font-normal text-slate-400">({{ $profile->reviews_count }})</span>
                            @else
                                <span class="font-medium text-slate-400">No reviews yet</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Work efficiency</dt>
                        <dd class="mt-1 font-extrabold">{{ $profile->reviews_count ? number_format($profile->reviews_avg_efficiency_rating, 1) . ' / 5' : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Replies in</dt>
                        <dd class="mt-1 font-extrabold">{{ $profile->responseLabel() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Jobs done</dt>
                        <dd class="mt-1 font-extrabold">{{ $profile->completed_jobs_count }}</dd>
                    </div>
                </dl>
            </section>

            @if($profile->bio)
                <section class="card p-6">
                    <h2 class="font-extrabold text-slate-900">About</h2>
                    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $profile->bio }}</p>
                </section>
            @endif

            <section class="card p-6">
                <h2 class="font-extrabold text-slate-900">Skills & starting prices</h2>
                @if($skills->isEmpty())
                    <p class="mt-2 text-sm text-slate-500">No skills listed yet.</p>
                @else
                    <ul class="mt-3 divide-y divide-slate-100">
                        @foreach($skills as $skill)
                            <li class="flex items-center justify-between gap-4 py-3">
                                <div>
                                    <p class="font-semibold text-slate-800">{{ $skill->name }}</p>
                                    <p class="text-xs capitalize text-slate-500">{{ $skill->pivot->level }}</p>
                                </div>
                                <p class="font-extrabold text-brand-700">RM {{ $skill->pivot->price }}</p>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-2 text-xs text-slate-400">Final price is agreed with the provider in chat.</p>
                @endif
            </section>

            <section class="card p-6">
                <h2 class="font-extrabold text-slate-900">Reviews</h2>
                <p class="text-xs text-slate-400">Reviews are posted anonymously to protect customers' privacy.</p>

                @forelse($reviews as $review)
                    <article class="border-b border-slate-100 py-4 last:border-0">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            @include('partials.stars', ['value' => $review->rating])
                            <span class="text-xs text-slate-500">Efficiency {{ $review->efficiency_rating }}/5</span>
                            <span class="text-xs text-slate-400">· Anonymous customer · {{ $review->created_at->format('d M Y') }}</span>
                        </div>
                        @if($review->comment)
                            <p class="mt-2 text-sm text-slate-700">{{ $review->comment }}</p>
                        @endif
                    </article>
                @empty
                    <p class="mt-4 text-sm text-slate-500">No reviews yet.</p>
                @endforelse

                <div class="mt-4">{{ $reviews->links() }}</div>
            </section>
        </div>

        {{-- Right column: contact --}}
        <aside class="lg:sticky lg:top-24 lg:self-start">
            <div class="card p-6">
                <h2 class="font-extrabold text-slate-900">Request this provider</h2>

                @guest
                    <p class="mt-2 text-sm text-slate-500">Log in as a customer to chat and negotiate the price.</p>
                    <a href="{{ route('login') }}" class="btn-primary mt-4 w-full">Log in</a>
                    <a href="{{ route('register') }}" class="btn-ghost mt-2 w-full">Create account</a>
                @endguest

                @auth
                    @if($viewer->role === 'customer')
                        <form method="POST" action="{{ route('conversations.store') }}" class="mt-4 space-y-4">
                            @csrf
                            @include('partials.errors')
                            <input type="hidden" name="provider_id" value="{{ $profile->user_id }}">

                            <div>
                                <label class="label" for="skill_id">What do you need?</label>
                                <select class="input" id="skill_id" name="skill_id">
                                    <option value="">Choose a service</option>
                                    @foreach($skills as $skill)
                                        <option value="{{ $skill->id }}" @selected((int) old('skill_id', $issueBrief['skill_id'] ?? 0) === $skill->id)>{{ $skill->name }} – from RM {{ $skill->pivot->price }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="label" for="body">Your message</label>
                                @if(! empty($issueBrief['message']))
                                    <p class="mb-1 text-xs font-semibold text-brand-700">✨ Filled in from your AI problem summary. You can edit it.</p>
                                @endif
                                <textarea class="input" id="body" name="body" rows="4" required minlength="3" data-max="2000" placeholder="Describe the problem and when you need help…">{{ old('body', $issueBrief['message'] ?? '') }}</textarea>
                            </div>
                            <button class="btn-primary w-full">Start chat</button>
                            <p class="text-xs text-slate-400">You can negotiate the price and time in chat. Nothing is charged by Servora.</p>
                        </form>
                    @elseif($viewer->id === $profile->user_id)
                        <p class="mt-2 text-sm text-slate-500">This is how customers see your profile.</p>
                        <a href="{{ route('provider.profile.edit') }}" class="btn-primary mt-4 w-full">Edit my profile</a>
                    @else
                        <p class="mt-2 text-sm text-slate-500">Only customer accounts can start a chat.</p>
                    @endif
                @endauth
            </div>

            @auth
                @if($viewer->isAdmin() && $profile->hasLicense())
                    <a href="{{ route('licenses.show', $profile) }}" target="_blank" class="btn-ghost mt-3 w-full">View licence document</a>
                @endif
            @endauth
        </aside>
    </div>
</div>
@endsection
