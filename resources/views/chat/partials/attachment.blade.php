@php
    $url = $message->attachmentUrl();
    $name = $message->attachment_name;
    $size = $message->attachment_size;
    $sizeKb = $size ? round($size / 1024, 1).' KB' : '';
@endphp

@if ($message->isImage())
    <a href="{{ $url }}" target="_blank" rel="noopener" class="block">
        <img src="{{ $url }}" alt="{{ $name }}" loading="lazy" class="max-h-64 max-w-full rounded-md object-cover">
    </a>
@elseif ($message->isVideo())
    <video controls preload="metadata" class="max-h-64 max-w-full rounded-md">
        <source src="{{ $url }}" type="{{ $message->attachment_mime }}">
    </video>
@else
    <a href="{{ $url }}" target="_blank" rel="noopener"
        class="inline-flex items-center gap-2 rounded-md border border-current/20 px-2 py-1 text-xs underline">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        <span>{{ $name }}</span>
        @if ($sizeKb)
            <span class="opacity-70">{{ $sizeKb }}</span>
        @endif
    </a>
@endif
