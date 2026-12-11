@extends('layouts.app')
@section('title', 'Providers & licences · Servora admin')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-10">
    <h1 class="text-3xl font-extrabold text-slate-900">Providers & licences</h1>
    <p class="mt-1 text-sm text-slate-500">Verify licence documents. Verified providers can set higher prices and get a ✔ Licensed badge.</p>

    <div class="mt-6 flex flex-wrap gap-2">
        @foreach([null => 'All', 'pending' => 'Pending verification', 'verified' => 'Verified', 'none' => 'No licence'] as $value => $label)
            <a href="{{ route('admin.providers.index', $value ? ['filter' => $value] : []) }}"
               class="rounded-xl px-4 py-2 text-sm font-semibold {{ (string) request('filter') === (string) $value ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="card mt-6 overflow-x-auto">
        <table class="w-full min-w-[40rem] text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Provider</th>
                    <th class="px-4 py-3">Area</th>
                    <th class="px-4 py-3">Skills</th>
                    <th class="px-4 py-3">Licence</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($profiles as $p)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <a href="{{ route('providers.show', $p->id) }}" class="font-semibold text-slate-800 hover:text-brand-700">{{ $p->user->name }}</a>
                            <p class="text-xs text-slate-500">{{ $p->user->email }}</p>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $p->state }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $p->skills_count }}</td>
                        <td class="px-4 py-3">
                            @if($p->license_verified)
                                <span class="badge bg-emerald-100 text-emerald-800">✔ Verified</span>
                            @elseif($p->hasLicense())
                                <span class="badge bg-amber-100 text-amber-800">Pending</span>
                            @else
                                <span class="text-slate-400">None</span>
                            @endif
                            @if($p->license_number)
                                <p class="mt-1 text-xs text-slate-500">No. {{ $p->license_number }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-3">
                                @if($p->hasLicense())
                                    <a href="{{ route('licenses.show', $p) }}" target="_blank" class="font-semibold text-brand-700 hover:underline">View file</a>
                                    @if($p->license_verified)
                                        <form method="POST" action="{{ route('admin.providers.revoke', $p) }}" onsubmit="return confirm('Remove verification? Their prices will be capped.')">
                                            @csrf
                                            <button class="font-semibold text-red-600 hover:underline">Revoke</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.providers.verify', $p) }}">
                                            @csrf
                                            <button class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700">Verify</button>
                                        </form>
                                    @endif
                                @else
                                    <span class="text-xs text-slate-400">No file</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">No providers found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $profiles->links() }}</div>
</div>
@endsection
