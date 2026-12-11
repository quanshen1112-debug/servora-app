@extends('layouts.app')
@section('title', 'My account · Servora')

@section('content')
<div class="mx-auto max-w-2xl px-4 py-10">
    <a href="{{ route('providers.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">← Find providers</a>
    <h1 class="mt-1 text-3xl font-extrabold text-slate-900">My account</h1>
    <p class="mt-1 text-sm text-slate-500">Update your details, or delete your account.</p>

    {{-- Edit profile --}}
    <form method="POST" action="{{ route('account.update') }}" class="card mt-6 space-y-5 p-6">
        @csrf
        @method('PUT')
        @include('partials.errors')
        <h2 class="font-extrabold text-slate-900">Profile</h2>

        <div>
            <label class="label" for="name">Name</label>
            <input class="input" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="100">
        </div>
        <div>
            <label class="label" for="email">Email</label>
            <input class="input bg-slate-50 text-slate-500" id="email" value="{{ $user->email }}" disabled>
            <p class="mt-1 text-xs text-slate-400">To use a different email, use "Change email" below. We send a code to the new address.</p>
        </div>
        <div>
            <label class="label" for="phone">Phone number</label>
            <input class="input" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" required maxlength="30" inputmode="tel" placeholder="012-345 6789">
        </div>
        <div>
            <label class="label" for="state">State</label>
            <select class="input" id="state" name="state" required>
                @foreach(config('servora.states') as $s)
                    <option value="{{ $s }}" @selected(old('state', $user->state) === $s)>{{ $s }}</option>
                @endforeach
            </select>
        </div>
        <button class="btn-primary" type="submit">Save changes</button>
    </form>

    {{-- Change email --}}
    <form method="POST" action="{{ route('account.email.request') }}" class="card mt-8 space-y-4 p-6">
        @csrf
        <h2 class="font-extrabold text-slate-900">Change email</h2>
        <p class="text-sm text-slate-500">We will send a 6-digit code to the <strong>new</strong> address. Your email changes only after you type the code.</p>
        @if($errors->email->any())
            <div class="rounded-lg bg-red-50 px-3 py-2 text-sm font-semibold text-red-700">
                @foreach($errors->email->all() as $e)<p>{{ $e }}</p>@endforeach
            </div>
        @endif
        <div>
            <label class="label" for="new_email">New email</label>
            <input class="input" id="new_email" type="email" name="new_email" value="{{ old('new_email') }}" required maxlength="150" autocomplete="email">
        </div>
        <div>
            <label class="label" for="email-password">Your password</label>
            <input class="input" id="email-password" type="password" name="password" required autocomplete="current-password">
        </div>
        <button class="btn-primary" type="submit">Send verification code</button>
    </form>

    {{-- Delete account --}}
    <section class="card mt-8 border-red-200 p-6">
        <h2 class="font-extrabold text-red-700">Delete my account</h2>
        <p class="mt-1 text-sm text-slate-600">This is <strong>permanent</strong>. Your profile, chats, messages and reviews are removed and cannot be recovered. You will be logged out.</p>

        @if($blockers)
            <div class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">
                <p class="font-bold">You cannot delete your account yet:</p>
                <ul class="mt-1 list-disc space-y-1 pl-5">
                    @foreach($blockers as $b)<li>{{ $b }}</li>@endforeach
                </ul>
                <a href="{{ route('wallet.index') }}" class="mt-2 inline-block font-semibold text-brand-700 hover:underline">Go to Wallet →</a>
            </div>
        @else
            <form method="POST" action="{{ route('account.destroy') }}" id="delete-form" class="mt-4 space-y-4">
                @csrf
                @method('DELETE')
                @if($errors->delete->any())
                    <div class="rounded-lg bg-red-50 px-3 py-2 text-sm font-semibold text-red-700">
                        @foreach($errors->delete->all() as $e)<p>{{ $e }}</p>@endforeach
                    </div>
                @endif
                <div>
                    <label class="label" for="del-password">Your password</label>
                    <input class="input" id="del-password" type="password" name="password" required autocomplete="current-password">
                </div>
                <div>
                    <label class="label" for="del-confirm">Type <code>DELETE</code> to confirm</label>
                    <input class="input" id="del-confirm" name="confirm" required autocomplete="off" placeholder="DELETE">
                </div>
                <button type="button" id="delete-open" class="inline-flex items-center rounded-xl bg-red-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-red-700">Delete my account permanently</button>
            </form>

            {{-- Final warning window --}}
            <dialog id="delete-dialog" class="w-[92vw] max-w-md rounded-2xl p-0 shadow-2xl backdrop:bg-slate-900/60">
                <div class="p-6">
                    <div class="flex items-center gap-3">
                        <span class="grid h-10 w-10 place-items-center rounded-full bg-red-100 text-xl">&#9888;</span>
                        <h3 class="text-lg font-extrabold text-slate-900">Delete your account permanently?</h3>
                    </div>
                    <p class="mt-4 text-sm text-slate-600">Your data will be <strong>permanently removed</strong> and <strong>cannot be recovered</strong>:</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-slate-600">
                        <li>Your profile: name, email, phone number and state</li>
                        <li>All your chats and messages with providers</li>
                        <li>Your reviews</li>
                        <li>Your wallet history</li>
                    </ul>
                    <p class="mt-3 text-sm font-semibold text-red-700">You will be logged out straight away. This cannot be undone.</p>
                    <div class="mt-6 flex justify-end gap-3">
                        <button type="button" id="delete-cancel" class="btn-ghost">No, keep my account</button>
                        <button type="button" id="delete-confirm" class="inline-flex items-center rounded-xl bg-red-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-red-700">Yes, delete permanently</button>
                    </div>
                </div>
            </dialog>
        @endif
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('delete-form');
    if (!form) return;
    const dlg = document.getElementById('delete-dialog');
    document.getElementById('delete-open').addEventListener('click', () => {
        if (!form.reportValidity()) return; // password and DELETE must be filled first
        dlg.showModal();
    });
    document.getElementById('delete-cancel').addEventListener('click', () => dlg.close());
    document.getElementById('delete-confirm').addEventListener('click', () => { dlg.close(); form.submit(); });
})();
</script>
@endpush
