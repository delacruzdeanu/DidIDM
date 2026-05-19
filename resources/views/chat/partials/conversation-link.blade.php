@php
    $unread = (int) ($unreadCounts[$conversation->id] ?? 0);
    $isActive = isset($activeConversation) && $activeConversation->id === $conversation->id;
    $badgeLabel = $unread > 99 ? '99+' : (string) $unread;
@endphp
<a href="{{ route('chat.show', $conversation) }}"
    data-conversation-id="{{ $conversation->id }}"
    class="flex items-center gap-2 rounded px-2 py-1.5 text-sm hover:bg-gray-100 dark:hover:bg-gray-800 {{ $isActive ? 'bg-gray-100 font-medium dark:bg-gray-800' : '' }} {{ $unread > 0 && ! $isActive ? 'font-semibold' : '' }}">
    <span class="min-w-0 flex-1 truncate">{{ $label }}</span>
    <span data-unread-badge
        class="{{ $unread > 0 && ! $isActive ? 'inline-flex' : 'hidden' }} min-w-[1.25rem] shrink-0 items-center justify-center rounded-full bg-[#e74c3c] px-1.5 py-0.5 text-[10px] font-semibold leading-none text-white">
        {{ $badgeLabel }}
    </span>
</a>
