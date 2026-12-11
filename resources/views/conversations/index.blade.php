@extends('layouts.app')
@section('title', 'Chats · Servora')

@section('content')
@php $me = auth()->user(); @endphp
<div class="mx-auto max-w-3xl px-4 py-10">
    <h1 class="text-3xl font-extrabold text-slate-900">{{ $me->isProvider() ? 'Customer chats' : 'My chats' }}</h1>
    <p class="mt-1 text-sm text-slate-500">Negotiate price and time, then confirm the deal here.</p>

    @if($conversations->isEmpty())
        <div class="card mt-6 p-10 text-center">
            <p class="font-bold text-slate-800">No conversations yet.</p>
            @if($me->isCustomer())
                <p class="mt-1 text-sm text-slate-500">Find a provider and send your first message.</p>
                <a href="{{ route('providers.index') }}" class="btn-primary mt-4">Find providers</a>
            @else
                <p class="mt-1 text-sm text-slate-500">When customers contact you, their chats will appear here.</p>
            @endif
        </div>
    @else
        <ul class="mt-6 space-y-3">
            @foreach($conversations as $c)
                @php $other = $me->id === $c->customer_id ? $c->provider : $c->customer; @endphp
                <li>
                    <a href="{{ route('conversations.show', $c) }}" class="card flex items-center gap-4 p-4 transition hover:border-brand-400 hover:shadow-md">
                        <div class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand-100 font-bold text-brand-700">
                            {{ mb_strtoupper(mb_substr($other->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="truncate font-bold text-slate-900">{{ $other->name }}</p>
                                <span class="badge {{ $c->statusClasses() }}">{{ $c->statusLabel() }}</span>
                            </div>
                            <p class="truncate text-sm text-slate-500">
                                @if($c->skill)<span class="font-medium text-slate-600">{{ $c->skill->name }}</span> · @endif
                                {{ $c->latestMessage ? ($c->latestMessage->body ?: '📎 Sent a file') : 'No messages yet' }}
                            </p>
                        </div>
                        <div class="shrink-0 text-right text-xs text-slate-400">
                            {{ $c->updated_at->diffForHumans() }}
                            @if($c->agreed_price)
                                <p class="mt-1 text-sm font-extrabold text-brand-700">RM {{ $c->agreed_price }}</p>
                            @endif
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</div>
@endsection
