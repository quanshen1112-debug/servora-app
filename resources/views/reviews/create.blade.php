@extends('layouts.app')
@section('title', 'Rate your provider · Servora')

@section('content')
<div class="mx-auto max-w-xl px-4 py-12">
    <div class="card p-8">
        <h1 class="text-2xl font-extrabold text-slate-900">How did it go?</h1>
        <p class="mt-1 text-sm text-slate-500">
            Rate <strong>{{ $conversation->provider->name }}</strong>
            @if($conversation->skill) for {{ $conversation->skill->name }} @endif.
            Your review is posted <strong>anonymously</strong>: your name is never shown.
        </p>

        <form method="POST" action="{{ route('reviews.store', $conversation) }}" class="mt-6 space-y-6">
            @csrf
            @include('partials.errors')

            @foreach([
                'rating'            => ['Overall experience', 'Was the job done well and was the provider respectful?'],
                'efficiency_rating' => ['Work efficiency', 'Was the work done on time and without wasted effort?'],
            ] as $field => [$title, $hint])
                <fieldset>
                    <legend class="label">{{ $title }}</legend>
                    <p class="mb-2 text-xs text-slate-500">{{ $hint }}</p>
                    <div class="flex gap-2">
                        @for($i = 1; $i <= 5; $i++)
                            <label class="cursor-pointer">
                                <input type="radio" name="{{ $field }}" value="{{ $i }}" class="peer sr-only" @checked((int) old($field) === $i) required>
                                <span class="grid h-12 w-12 place-items-center rounded-xl border-2 border-slate-200 text-lg font-bold text-slate-500 transition peer-checked:border-amber-400 peer-checked:bg-amber-50 peer-checked:text-amber-600 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-400">{{ $i }}</span>
                            </label>
                        @endfor
                    </div>
                    <p class="mt-1 text-xs text-slate-400">1 = poor · 5 = excellent</p>
                </fieldset>
            @endforeach

            <div>
                <label class="label" for="comment">Comment (optional)</label>
                <textarea class="input" id="comment" name="comment" rows="4" maxlength="1000" placeholder="Share what other customers should know…">{{ old('comment') }}</textarea>
            </div>

            <div class="flex gap-3">
                <button class="btn-primary flex-1">Post anonymous review</button>
                <a href="{{ route('conversations.show', $conversation) }}" class="btn-ghost">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
