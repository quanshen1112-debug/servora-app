@extends('layouts.app')
@section('title', 'Edit profile · Servora')

@section('content')
@php
    $workDays = old('work_days', $profile->work_days ?? []);
    $workFrom = old('work_from', substr($profile->work_from ?? '09:00', 0, 5));
    $workTo   = old('work_to', substr($profile->work_to ?? '18:00', 0, 5));
@endphp
<div class="mx-auto max-w-4xl px-4 py-10">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <a href="{{ route('provider.dashboard') }}" class="text-sm font-semibold text-brand-700 hover:underline">← Dashboard</a>
            <h1 class="mt-1 text-3xl font-extrabold text-slate-900">Your profile</h1>
        </div>
        <a href="{{ route('providers.show', $profile->id) }}" class="btn-ghost">Preview public profile</a>
    </div>

    <div class="mt-6 space-y-6">

        {{-- Profile details --}}
        <form method="POST" action="{{ route('provider.profile.update') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @include('partials.errors')

            <section class="card space-y-5 p-6">
                <h2 class="font-extrabold text-slate-900">About you</h2>

                <div class="flex items-center gap-4">
                    @if($profile->photoUrl())
                        <img src="{{ $profile->photoUrl() }}" class="h-20 w-20 rounded-2xl object-cover" alt="Profile photo">
                    @else
                        <div class="grid h-20 w-20 place-items-center rounded-2xl bg-brand-100 text-xl font-extrabold text-brand-700">{{ $profile->initials() }}</div>
                    @endif
                    <div class="flex-1">
                        <label class="label" for="photo">Profile photo</label>
                        <input class="input" id="photo" type="file" name="photo" accept="image/*">
                        <p class="mt-1 text-xs text-slate-400">JPG or PNG, up to 2 MB. A clear face photo builds trust.</p>
                    </div>
                </div>

                <div>
                    <label class="label" for="headline">Headline</label>
                    <input class="input" id="headline" name="headline" maxlength="120" value="{{ old('headline', $profile->headline) }}" placeholder="e.g. Plumber for leaks, pipes and water heaters">
                </div>

                <div>
                    <label class="label" for="bio">About / how you work</label>
                    <textarea class="input" id="bio" name="bio" rows="4" maxlength="2000" placeholder="Tell customers about your experience and how you work…">{{ old('bio', $profile->bio) }}</textarea>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="label" for="state">State</label>
                        <select class="input" id="state" name="state" required>
                            @foreach(config('servora.states') as $state)
                                <option value="{{ $state }}" @selected(old('state', $profile->state) === $state)>{{ $state }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label" for="city">Town / city</label>
                        <input class="input" id="city" name="city" maxlength="80" value="{{ old('city', $profile->city) }}">
                    </div>
                    <div>
                        <label class="label" for="years_experience">Years of experience</label>
                        <input class="input" id="years_experience" name="years_experience" type="number" min="0" max="60" required value="{{ old('years_experience', $profile->years_experience) }}">
                    </div>
                </div>

                <div>
                    <label class="label" for="phone">Phone</label>
                    <input class="input sm:max-w-xs" id="phone" name="phone" required value="{{ old('phone', $profile->user->phone) }}">
                </div>
            </section>

            <section class="card space-y-5 p-6">
                <h2 class="font-extrabold text-slate-900">Availability</h2>

                <fieldset>
                    <legend class="label">Working days</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach(config('servora.days') as $key => $label)
                            <label class="cursor-pointer">
                                <input type="checkbox" name="work_days[]" value="{{ $key }}" class="peer sr-only" @checked(in_array($key, $workDays, true))>
                                <span class="inline-flex rounded-xl border-2 border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 transition peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:text-brand-700">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="grid gap-4 sm:max-w-md sm:grid-cols-2">
                    <div>
                        <label class="label" for="work_from">From</label>
                        <input class="input" id="work_from" name="work_from" type="time" required value="{{ $workFrom }}">
                    </div>
                    <div>
                        <label class="label" for="work_to">Until</label>
                        <input class="input" id="work_to" name="work_to" type="time" required value="{{ $workTo }}">
                    </div>
                </div>

                <label class="flex items-start gap-3 rounded-xl bg-slate-50 p-4">
                    <input type="checkbox" name="is_published" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-400" @checked(old('is_published', $profile->is_published))>
                    <span>
                        <span class="block text-sm font-semibold text-slate-800">Show my profile in the directory</span>
                        <span class="block text-xs text-slate-500">Customers can find, compare and contact you. Untick to hide it any time.</span>
                    </span>
                </label>
            </section>

            <section class="card space-y-4 p-6">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-extrabold text-slate-900">Licence (optional)</h2>
                    @if($profile->license_verified)
                        <span class="badge bg-emerald-100 text-emerald-800">✔ Verified</span>
                    @elseif($profile->hasLicense())
                        <span class="badge bg-amber-100 text-amber-800">Pending admin check</span>
                    @endif
                </div>

                <p class="rounded-xl bg-brand-50 p-4 text-sm text-brand-900">
                    Price limit per skill: <strong>RM {{ $profile->maxRate() }}</strong>.
                    @if(! $profile->license_verified)
                        Upload your trade licence (PDF, JPG or PNG). Once an admin verifies it, you can charge up to <strong>RM {{ config('servora.max_rate_licensed') }}</strong> and get a ✔ Licensed badge.
                    @endif
                </p>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="license_number">Licence number</label>
                        <input class="input" id="license_number" name="license_number" maxlength="60" value="{{ old('license_number', $profile->license_number) }}">
                    </div>
                    <div>
                        <label class="label" for="license">{{ $profile->hasLicense() ? 'Replace licence file' : 'Licence file' }}</label>
                        <input class="input" id="license" type="file" name="license" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                </div>

                @if($profile->hasLicense())
                    <div class="flex flex-wrap items-center gap-4 text-sm">
                        <a href="{{ route('licenses.show', $profile) }}" target="_blank" class="font-semibold text-brand-700 hover:underline">View uploaded licence</a>
                        <label class="flex items-center gap-2 text-slate-600">
                            <input type="checkbox" name="remove_license" value="1" class="h-4 w-4 rounded border-slate-300 text-red-600 focus:ring-red-300"> Remove licence
                        </label>
                    </div>
                    <p class="text-xs text-slate-400">Only you and Servora admins can open this file. Uploading a new file resets verification.</p>
                @endif
            </section>

            <div class="flex justify-end">
                <button class="btn-primary px-8">Save profile</button>
            </div>
        </form>

        {{-- Skills --}}
        <section id="skills" class="card space-y-5 p-6">
            <div>
                <h2 class="font-extrabold text-slate-900">Skills & prices</h2>
                <p class="text-sm text-slate-500">List what you are good at and your starting price (RM) for each. Customers compare these prices.</p>
            </div>

            @if($profile->skills->isEmpty())
                <p class="rounded-xl bg-amber-50 p-4 text-sm text-amber-800">You have not added any skills yet. Customers only see providers with at least one skill.</p>
            @else
                <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                    @foreach($profile->skills as $skill)
                        <li class="flex items-center justify-between gap-4 px-4 py-3">
                            <div>
                                <p class="font-semibold text-slate-800">{{ $skill->name }}</p>
                                <p class="text-xs capitalize text-slate-500">{{ $skill->pivot->level }}</p>
                            </div>
                            <div class="flex items-center gap-4">
                                <p class="font-extrabold text-brand-700">RM {{ $skill->pivot->price }}</p>
                                <form method="POST" action="{{ route('provider.skills.destroy', $skill) }}" onsubmit="return confirm('Remove {{ addslashes($skill->name) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-sm font-semibold text-red-600 hover:underline">Remove</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif

            <form method="POST" action="{{ route('provider.skills.store') }}" class="space-y-4 rounded-xl bg-slate-50 p-5">
                @csrf
                <p class="text-sm font-semibold text-slate-700">Add or update a skill</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="skill_id">Choose a skill</label>
                        <select class="input" id="skill_id" name="skill_id">
                            <option value="">Select…</option>
                            @foreach($allSkills as $skill)
                                <option value="{{ $skill->id }}">{{ $skill->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label" for="new_skill">…or type a new skill</label>
                        <input class="input" id="new_skill" name="new_skill" maxlength="60" placeholder="e.g. Water heater installation">
                    </div>
                    <div>
                        <label class="label" for="price">Starting price (RM, max {{ $profile->maxRate() }})</label>
                        <input class="input" id="price" name="price" type="number" min="1" max="{{ $profile->maxRate() }}" required>
                    </div>
                    <div>
                        <label class="label" for="level">Your level</label>
                        <select class="input" id="level" name="level">
                            <option value="expert">Expert</option>
                            <option value="experienced">Experienced</option>
                            <option value="learning">Still learning</option>
                        </select>
                    </div>
                </div>
                <button class="btn-primary">Save skill</button>
            </form>
        </section>
    </div>
</div>
@endsection
