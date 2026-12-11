@if(isset($files) && $files->isNotEmpty())
    <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Evidence</p>
    <div class="mt-1 flex flex-wrap gap-2">
        @foreach($files as $f)
            @if($f->isImage())
                <a href="{{ $f->url() }}" target="_blank" rel="noopener" title="{{ $f->original_name }}"><img src="{{ $f->url() }}" alt="{{ $f->original_name }}" class="h-20 w-20 rounded-lg object-cover ring-1 ring-slate-200"></a>
            @else
                <a href="{{ $f->url() }}" target="_blank" rel="noopener" class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 underline">📎 {{ $f->original_name }}</a>
            @endif
        @endforeach
    </div>
@endif
