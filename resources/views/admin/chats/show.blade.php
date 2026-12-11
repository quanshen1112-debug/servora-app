@extends('layouts.app')
@section('title', 'Conversation · Servora admin')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10">
    <a href="{{ route('admin.chats.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">← All conversations</a>

    <div class="mt-3 grid gap-6 lg:grid-cols-[1fr_280px]">
        <section class="card overflow-hidden">
            <header class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4">
                <div>
                    <p class="font-extrabold text-slate-900">{{ $conversation->customer->name }} <span class="text-slate-400">↔</span> {{ $conversation->provider->name }}</p>
                    <p class="text-xs text-slate-500">{{ $conversation->skill?->name ?? 'General enquiry' }} · started {{ $conversation->created_at->format('d M Y, H:i') }}</p>
                </div>
                <span class="badge {{ $conversation->statusClasses() }}">{{ $conversation->statusLabel() }}</span>
            </header>

            <p class="border-b border-slate-100 bg-slate-50 px-5 py-2 text-xs text-slate-500">Read-only admin view. Handle this information confidentially.</p>

            <div class="space-y-3 bg-slate-50/60 px-5 py-4">
                @forelse($conversation->messages as $m)
                    @if($m->kind === 'system')
                        <div class="text-center">
                            <span class="inline-block rounded-full bg-slate-200/70 px-3 py-1 text-xs font-medium text-slate-600">{{ $m->body }}</span>
                        </div>
                    @else
                        @php $fromCustomer = $m->sender_id === $conversation->customer_id; @endphp
                        <div id="m{{ $m->id }}" class="flex scroll-mt-24 {{ $fromCustomer ? 'justify-start' : 'justify-end' }}">
                            <div class="max-w-[80%]">
                                <p class="mb-1 px-1 text-[11px] font-semibold {{ $fromCustomer ? '' : 'text-right' }} text-slate-500">
                                    {{ $m->sender->name }} · {{ $fromCustomer ? 'customer' : 'provider' }}
                                </p>
                                <div class="whitespace-pre-line break-words rounded-2xl px-4 py-2.5 text-sm {{ $fromCustomer ? 'rounded-bl-md bg-white text-slate-800 shadow-sm ring-1 ring-slate-200' : 'rounded-br-md bg-brand-600 text-white' }}">
                                    @if($att = $m->attachmentArray())
                                        @if($att['is_image'])
                                            <a href="{{ $att['url'] }}" target="_blank" rel="noopener"><img src="{{ $att['url'] }}" alt="{{ $att['name'] }}" class="mb-1 max-h-56 rounded-xl"></a>
                                        @else
                                            <a href="{{ $att['url'] }}" target="_blank" rel="noopener" class="mb-1 inline-block rounded-lg bg-black/10 px-3 py-1.5 text-xs font-semibold underline">📎 {{ $att['name'] }}</a>
                                        @endif
                                        @if($m->body !== '')<br>@endif
                                    @endif{{ $m->body }}</div>
                                @if($m->flag)
                                    <p class="mt-1 rounded-lg px-2 py-1 text-[11px] font-semibold {{ $m->flag->riskClasses() }}">
                                        ⚠ {{ ucfirst($m->flag->risk) }} risk ({{ $m->flag->sourceLabel() }}): {{ implode(' · ', $m->flag->reasons ?? []) }}
                                        @if($m->flag->status !== 'open') — {{ $m->flag->status }} @endif
                                    </p>
                                @endif
                                <p class="mt-1 px-1 text-[11px] text-slate-400 {{ $fromCustomer ? '' : 'text-right' }}">{{ $m->created_at->format('d M Y, H:i') }}</p>
                            </div>
                        </div>
                    @endif
                @empty
                    <p class="py-6 text-center text-sm text-slate-500">No messages.</p>
                @endforelse
            </div>
        </section>

        <aside class="space-y-4">
            <div class="card p-5 text-sm">
                <h2 class="font-extrabold text-slate-900">Deal details</h2>
                <dl class="mt-3 space-y-2">
                    <div class="flex justify-between"><dt class="text-slate-500">Agreed price</dt><dd class="font-bold">{{ $conversation->agreed_price ? 'RM ' . $conversation->agreed_price : '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Scheduled</dt><dd class="font-semibold">{{ $conversation->scheduled_at?->format('d M Y, H:i') ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Completed</dt><dd class="font-semibold">{{ $conversation->completed_at?->format('d M Y') ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Payment</dt><dd><span class="badge {{ $conversation->paymentClasses() }}">{{ $conversation->paymentLabel() }}</span></dd></div>
                </dl>
            </div>

            <div class="card p-5 text-sm">
                <h2 class="font-extrabold text-slate-900">Review</h2>
                @if($conversation->review)
                    <div class="mt-2">@include('partials.stars', ['value' => $conversation->review->rating])</div>
                    <p class="text-xs text-slate-500">Efficiency {{ $conversation->review->efficiency_rating }}/5</p>
                    @if($conversation->review->comment)
                        <p class="mt-2 text-slate-700">{{ $conversation->review->comment }}</p>
                    @endif
                @else
                    <p class="mt-2 text-slate-500">No review yet.</p>
                @endif
            </div>
        </aside>
    </div>
</div>
@endsection
