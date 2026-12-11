{{-- Usage: @include('partials.provider-card', ['p' => $profile, 'skillId' => null, 'selectable' => true]) --}}
@php
    $skillId    = $skillId ?? null;
    $selectable = $selectable ?? false;
@endphp

<article class="card min-w-0 flex flex-col p-5 transition hover:shadow-md">
    <div class="flex items-start gap-4">
        <a href="{{ route('providers.show', $p->id) }}" class="shrink-0">
            @if($p->photoUrl())
                <img src="{{ $p->photoUrl() }}" alt="{{ $p->user->name }}" class="h-16 w-16 rounded-2xl object-cover">
            @else
                <div class="grid h-16 w-16 place-items-center rounded-2xl bg-brand-100 text-lg font-bold text-brand-700">{{ $p->initials() }}</div>
            @endif
        </a>

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <a href="{{ route('providers.show', $p->id) }}" class="truncate font-bold text-slate-900 hover:text-brand-700">{{ $p->user->name }}</a>
                @if($p->license_verified)
                    <span class="badge bg-emerald-100 text-emerald-800">✔ Licensed</span>
                @endif
            </div>
            <p class="truncate text-sm text-slate-500">{{ $p->headline ?: 'Home service provider' }}</p>
            <p class="mt-0.5 text-xs text-slate-500">📍 {{ $p->city ? $p->city . ', ' : '' }}{{ $p->state }}</p>
        </div>

        @if($selectable)
            <label class="flex shrink-0 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 px-2 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                <input type="checkbox" class="compare-box h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400" value="{{ $p->id }}">
                Compare
            </label>
        @endif
    </div>

    <div class="mt-3 flex flex-wrap gap-1.5">
        @foreach($p->skills->take(4) as $skill)
            <span class="badge {{ $skillId && $skill->id === $skillId ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $skill->name }}</span>
        @endforeach
        @if($p->skills->count() > 4)
            <span class="badge bg-slate-100 text-slate-500">+{{ $p->skills->count() - 4 }}</span>
        @endif
    </div>

    <dl class="mt-4 grid grid-cols-4 gap-2 border-t border-slate-100 pt-4 text-center">
        <div>
            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">From</dt>
            <dd class="mt-0.5 text-sm font-extrabold text-brand-700">{{ $p->display_price !== null ? 'RM ' . $p->display_price : '—' }}</dd>
        </div>
        <div>
            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Rating</dt>
            <dd class="mt-0.5 text-sm font-bold">
                @if($p->reviews_count)
                    {{ number_format($p->reviews_avg_rating, 1) }} <span class="text-amber-400">★</span>
                    <span class="font-normal text-slate-400">({{ $p->reviews_count }})</span>
                @else
                    <span class="font-medium text-slate-400">New</span>
                @endif
            </dd>
        </div>
        <div>
            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Efficiency</dt>
            <dd class="mt-0.5 text-sm font-bold">
                {{ $p->reviews_count ? number_format($p->reviews_avg_efficiency_rating, 1) . ' / 5' : '—' }}
            </dd>
        </div>
        <div>
            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Replies</dt>
            <dd class="mt-0.5 text-sm font-bold">{{ $p->responseLabel() }}</dd>
        </div>
    </dl>

    <a href="{{ route('providers.show', $p->id) }}" class="btn-ghost mt-4 w-full">View profile</a>
</article>
