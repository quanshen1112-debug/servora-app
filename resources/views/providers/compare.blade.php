@extends('layouts.app')
@section('title', 'Compare providers · Servora')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-10">
    <a href="{{ route('providers.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">← Back to providers</a>
    <h1 class="mt-2 text-3xl font-extrabold text-slate-900">Compare providers</h1>

    @if($profiles->count() < 2)
        <div class="card mt-6 p-10 text-center">
            <p class="font-bold text-slate-800">Pick at least two providers to compare.</p>
            <a href="{{ route('providers.index') }}" class="btn-primary mt-4">Browse providers</a>
        </div>
    @else
        {{-- Service selector: compares the price for one specific service. --}}
        <form method="GET" action="{{ route('providers.compare') }}" class="mt-4 flex flex-wrap items-end gap-3">
            @foreach($profiles as $p)
                <input type="hidden" name="ids[]" value="{{ $p->id }}">
            @endforeach
            <div>
                <label class="label" for="skill">Compare price for</label>
                <select class="input min-w-[14rem]" id="skill" name="skill" onchange="this.form.submit()">
                    <option value="">Lowest starting price</option>
                    @foreach($skills as $skill)
                        <option value="{{ $skill->id }}" @selected($skillId === $skill->id)>{{ $skill->name }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        @php $cols = $profiles->count(); @endphp
        <div class="card mt-6 overflow-x-auto">
            <table class="w-full min-w-[40rem] text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50">
                        <th class="w-40 px-4 py-4"></th>
                        @foreach($profiles as $p)
                            <th class="px-4 py-4 align-top">
                                <a href="{{ route('providers.show', $p->id) }}" class="block font-extrabold text-slate-900 hover:text-brand-700">{{ $p->user->name }}</a>
                                <span class="block text-xs font-normal text-slate-500">{{ $p->city ? $p->city . ', ' : '' }}{{ $p->state }}</span>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr>
                        <th class="px-4 py-3 font-semibold text-slate-500">Price</th>
                        @foreach($profiles as $p)
                            <td class="px-4 py-3">
                                @if($p->display_price === null)
                                    <span class="text-slate-400">Does not offer this</span>
                                @else
                                    <span class="text-lg font-extrabold {{ $p->display_price == $bestPrice ? 'text-emerald-600' : 'text-slate-900' }}">RM {{ $p->display_price }}</span>
                                    @if($p->display_price == $bestPrice)<span class="badge ml-1 bg-emerald-100 text-emerald-800">Lowest</span>@endif
                                @endif
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="px-4 py-3 font-semibold text-slate-500">Rating</th>
                        @foreach($profiles as $p)
                            <td class="px-4 py-3">
                                @if($p->reviews_count)
                                    <span class="font-bold {{ $p->reviews_avg_rating == $bestRating ? 'text-emerald-600' : '' }}">{{ number_format($p->reviews_avg_rating, 1) }}</span>
                                    @include('partials.stars', ['value' => $p->reviews_avg_rating])
                                    <span class="text-xs text-slate-400">({{ $p->reviews_count }})</span>
                                @else
                                    <span class="text-slate-400">No reviews yet</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="px-4 py-3 font-semibold text-slate-500">Work efficiency</th>
                        @foreach($profiles as $p)
                            <td class="px-4 py-3 font-bold {{ $p->reviews_count && $p->reviews_avg_efficiency_rating == $bestEff ? 'text-emerald-600' : '' }}">
                                {{ $p->reviews_count ? number_format($p->reviews_avg_efficiency_rating, 1) . ' / 5' : '—' }}
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="px-4 py-3 font-semibold text-slate-500">Reply speed</th>
                        @foreach($profiles as $p)
                            <td class="px-4 py-3 font-bold {{ $p->response_avg_minutes !== null && $p->response_avg_minutes == $bestResp ? 'text-emerald-600' : '' }}">
                                {{ $p->responseLabel() }}
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="px-4 py-3 font-semibold text-slate-500">Jobs completed</th>
                        @foreach($profiles as $p)
                            <td class="px-4 py-3 font-semibold">{{ $p->completed_jobs_count }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="px-4 py-3 font-semibold text-slate-500">Licence</th>
                        @foreach($profiles as $p)
                            <td class="px-4 py-3">
                                @if($p->license_verified)
                                    <span class="badge bg-emerald-100 text-emerald-800">✔ Verified</span>
                                @elseif($p->hasLicense())
                                    <span class="badge bg-amber-100 text-amber-800">Pending check</span>
                                @else
                                    <span class="text-slate-400">None</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="px-4 py-3 font-semibold text-slate-500">Experience</th>
                        @foreach($profiles as $p)
                            <td class="px-4 py-3">{{ $p->years_experience }} {{ \Illuminate\Support\Str::plural('year', $p->years_experience) }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="px-4 py-3 font-semibold text-slate-500">Available</th>
                        @foreach($profiles as $p)
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $p->workTimeLabel() }}</td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="px-4 py-3 align-top font-semibold text-slate-500">Skills & prices</th>
                        @foreach($profiles as $p)
                            <td class="px-4 py-3">
                                <ul class="space-y-1 text-xs">
                                    @foreach($p->skills->sortBy('pivot.price') as $skill)
                                        <li class="flex justify-between gap-3">
                                            <span class="text-slate-600">{{ $skill->name }}</span>
                                            <span class="font-bold text-slate-800">RM {{ $skill->pivot->price }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </td>
                        @endforeach
                    </tr>
                    <tr class="bg-slate-50">
                        <th class="px-4 py-4"></th>
                        @foreach($profiles as $p)
                            <td class="px-4 py-4">
                                <a href="{{ route('providers.show', $p->id) }}" class="btn-primary w-full">View & chat</a>
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-xs text-slate-400">Green marks the best value in each row. Prices are starting prices and can be negotiated in chat.</p>
    @endif
</div>
@endsection
