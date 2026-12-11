@extends('layouts.app')
@section('title', 'Find the cause · Servora')

@section('content')
<div class="mx-auto max-w-3xl px-4 py-10">
    <h1 class="text-3xl font-extrabold text-slate-900">What is really wrong?</h1>
    <p class="mt-1 text-sm text-slate-500">Not sure what the problem is? Describe what you see, hear or smell. Our AI suggests the likely causes and the right service, so the provider knows what to check before arriving.</p>

    <form method="GET" action="{{ route('diagnose') }}" class="card mt-6 space-y-3 p-5">
        <label class="label" for="q">Describe the problem</label>
        <textarea class="input" id="q" name="q" rows="3" required minlength="6" maxlength="600"
                  placeholder="e.g. My washing machine keeps making a loud noise and my electric bill is much higher than usual">{{ $q }}</textarea>
        @if($error)
            <p class="text-sm font-semibold text-red-600">{{ $error }}</p>
        @endif
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-slate-400">Please do not type phone numbers, emails or addresses. They are removed before the AI reads your text.</p>
            <button class="btn-primary">Find the likely cause</button>
        </div>
    </form>

    @if($result)
        @if($result['urgency'] === 'urgent')
            <div class="mt-6 rounded-2xl border border-red-300 bg-red-50 p-4">
                <p class="font-extrabold text-red-700">Safety first</p>
                <p class="mt-1 text-sm text-red-700">{{ $result['safety_tip'] !== '' ? $result['safety_tip'] : 'This may be unsafe. Stop using it and keep everyone away until a professional checks it.' }}</p>
            </div>
        @endif

        @if($result['source'] === 'ai')
            <div class="card mt-6 p-6">
                @if($result['summary'] !== '')
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-400">What we understood</p>
                    <p class="mt-1 font-semibold text-slate-800">{{ $result['summary'] }}</p>
                @endif

                <p class="mt-5 text-xs font-bold uppercase tracking-wide text-slate-400">Possible causes</p>
                <div class="mt-2 space-y-3">
                    @foreach($result['causes'] as $c)
                        @php
                            $badge = match($c['likelihood']) {
                                'high'   => ['Most likely', 'bg-emerald-100 text-emerald-800'],
                                'medium' => ['Possible', 'bg-amber-100 text-amber-800'],
                                default  => ['Less likely', 'bg-slate-100 text-slate-600'],
                            };
                        @endphp
                        <div class="rounded-xl border border-slate-200 p-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-slate-900">{{ $loop->iteration }}. {{ $c['cause'] }}</span>
                                <span class="badge {{ $badge[1] }}">{{ $badge[0] }}</span>
                            </div>
                            @if($c['why'] !== '')
                                <p class="mt-1 text-sm text-slate-600">{{ $c['why'] }}</p>
                            @endif
                            @if($c['provider_check'] !== '')
                                <p class="mt-2 text-sm text-slate-500"><span class="font-semibold text-slate-700">Provider will check:</span> {{ $c['provider_check'] }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>

                <p class="mt-4 text-xs text-slate-400">These are possibilities from AI, not a confirmed diagnosis. The provider will inspect the problem and confirm the real cause before quoting.</p>
            </div>
        @else
            <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                The AI is not available right now, so we matched a service by keywords only.
            </div>
        @endif

        <div class="card mt-6 p-6">
            <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Recommended service</p>
            @if($result['skill_id'])
                <p class="mt-1 text-lg font-extrabold text-slate-900">{{ $result['skill_name'] }}</p>
                <a href="{{ route('providers.index', ['skill' => $result['skill_id']]) }}" class="btn-accent mt-3">Find {{ $result['skill_name'] }} providers</a>
            @else
                <p class="mt-1 text-sm text-slate-600">We could not match one service. Browse all providers or search with other words.</p>
                <a href="{{ route('providers.index', ['q' => $q]) }}" class="btn-ghost mt-3">Search providers</a>
            @endif

            @php($preview = session('issue_brief.message'))
            @if($preview)
                <div class="mt-5 rounded-xl bg-slate-50 p-4">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-400">Message for the provider (filled in for you)</p>
                    <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $preview }}</p>
                    <p class="mt-2 text-xs text-slate-400">When you open a provider and start a chat, this message is pre-filled. You can edit it first.</p>
                </div>
            @endif
        </div>
    @endif

    <p class="mt-6 text-center text-xs text-slate-400">
        @if($aiOn) AI: {{ $provider === 'deepseek' ? 'DeepSeek' : 'Claude' }} on @else AI: off (no key set), keyword matching only @endif
    </p>
</div>
@endsection
