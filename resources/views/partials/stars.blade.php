{{-- Usage: @include('partials.stars', ['value' => 4.5]) --}}
@php $rounded = round((float) ($value ?? 0)); @endphp
<span class="inline-flex text-base leading-none" title="{{ $value ? number_format($value, 1) . ' out of 5' : 'No ratings yet' }}">
    @for($i = 1; $i <= 5; $i++)
        <span class="{{ $i <= $rounded ? 'text-amber-400' : 'text-slate-300' }}">★</span>
    @endfor
</span>
