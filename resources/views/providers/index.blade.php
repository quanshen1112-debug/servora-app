@extends('layouts.app')
@section('title', 'Find providers · Servora')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-10">
    <h1 class="text-3xl font-extrabold text-slate-900">Find a provider</h1>
    <p class="mt-1 text-sm text-slate-500">Search, filter and tick up to 4 providers to compare them side by side.</p>

    <form method="GET" action="{{ route('providers.index') }}" class="card mt-6 space-y-4 p-5">
        <div class="grid gap-4 md:grid-cols-4">
            <div class="md:col-span-2">
                <label class="label" for="q">Search</label>
                <input class="input" id="q" name="q" value="{{ request('q') }}" placeholder="Name, skill, area… or describe a problem, e.g. washing machine very noisy">
                <button type="submit" formaction="{{ route('diagnose') }}" class="mt-2 text-sm font-semibold text-brand-700 hover:underline">✨ Not sure what's wrong? Ask AI to find the likely cause</button>
            </div>
            <div>
                <label class="label" for="skill">Service</label>
                <select class="input" id="skill" name="skill">
                    <option value="">Any service</option>
                    @foreach($skills as $skill)
                        <option value="{{ $skill->id }}" @selected((int) request('skill') === $skill->id)>{{ $skill->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="state">State</label>
                <select class="input" id="state" name="state">
                    <option value="">All Malaysia</option>
                    @foreach(config('servora.states') as $state)
                        <option value="{{ $state }}" @selected(request('state') === $state)>{{ $state }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label class="label" for="day">Day needed</label>
                <select class="input" id="day" name="day">
                    <option value="">Any day</option>
                    @foreach(config('servora.days') as $key => $label)
                        <option value="{{ $key }}" @selected(request('day') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label" for="sort">Sort by</label>
                <select class="input" id="sort" name="sort">
                    @foreach([
                        'best'       => 'Best rated',
                        'price_low'  => 'Price: low to high',
                        'price_high' => 'Price: high to low',
                        'efficiency' => 'Work efficiency',
                        'response'   => 'Fastest replies',
                        'reviews'    => 'Most reviews',
                    ] as $value => $label)
                        <option value="{{ $value }}" @selected(request('sort', 'best') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <label class="flex items-center gap-2 text-sm font-medium text-slate-600">
                <input type="checkbox" name="licensed" value="1" @checked(request()->boolean('licensed')) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400">
                Verified licence only
            </label>
            <div class="flex gap-2">
                <a href="{{ route('providers.index') }}" class="btn-ghost">Reset</a>
                <button class="btn-primary">Apply filters</button>
            </div>
        </div>
    </form>

    <p class="mt-6 text-sm text-slate-500">{{ $providers->total() }} {{ \Illuminate\Support\Str::plural('provider', $providers->total()) }} found</p>

    @if($providers->isEmpty())
        <div class="card mt-4 p-10 text-center">
            <p class="font-bold text-slate-800">No providers match these filters.</p>
            <p class="mt-1 text-sm text-slate-500">Try another service, another day, or all of Malaysia.</p>
        </div>
    @else
        <div class="mt-4 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach($providers as $p)
                @include('partials.provider-card', ['p' => $p, 'skillId' => $skillId, 'selectable' => true])
            @endforeach
        </div>

        <div class="mt-8">{{ $providers->links() }}</div>
    @endif
</div>

{{-- Floating compare bar --}}
<div id="compare-bar" class="fixed inset-x-0 bottom-4 z-40 hidden px-4">
    <div class="mx-auto flex max-w-xl items-center justify-between gap-4 rounded-2xl bg-slate-900 px-5 py-3 text-white shadow-2xl">
        <p class="text-sm"><span id="compare-count" class="font-extrabold">0</span> selected <span class="text-slate-400">(max 4)</span></p>
        <div class="flex gap-2">
            <button type="button" id="compare-clear" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-300 hover:text-white">Clear</button>
            <a id="compare-link" href="#" class="btn-accent">Compare now</a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const boxes = Array.from(document.querySelectorAll('.compare-box'));
    const bar   = document.getElementById('compare-bar');
    const count = document.getElementById('compare-count');
    const link  = document.getElementById('compare-link');
    const clear = document.getElementById('compare-clear');
    const base  = @json(route('providers.compare'));
    const skill = @json($skillId);

    function refresh() {
        const checked = boxes.filter(b => b.checked);
        count.textContent = checked.length;
        bar.classList.toggle('hidden', checked.length === 0);

        const params = new URLSearchParams();
        checked.forEach(b => params.append('ids[]', b.value));
        if (skill) params.set('skill', skill);
        link.href = base + '?' + params.toString();
        link.classList.toggle('pointer-events-none', checked.length < 2);
        link.classList.toggle('opacity-50', checked.length < 2);
        link.textContent = checked.length < 2 ? 'Pick at least 2' : 'Compare now';
    }

    boxes.forEach(b => b.addEventListener('change', () => {
        if (boxes.filter(x => x.checked).length > 4) {
            b.checked = false;
            alert('You can compare up to 4 providers at a time.');
        }
        refresh();
    }));
    clear.addEventListener('click', () => { boxes.forEach(b => b.checked = false); refresh(); });
    refresh();
})();
</script>
@endpush
