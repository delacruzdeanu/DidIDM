@extends('layouts.app', ['title' => 'Chat'])

@push('scripts')
    @vite(['resources/js/chat.js'])
@endpush

@php
    $viewer = auth()->user();
    $readersByMessage = collect();
    $latestReadByUser = collect();
    $initialReads = [];

    if (isset($messages)) {
        $reads = $messages->flatMap(fn ($m) => $m->reads)
            ->filter(fn ($r) => $r->user_id !== $viewer->id);

        $latestReadByUser = $reads
            ->groupBy('user_id')
            ->map(fn ($group) => $group->sortByDesc('message_id')->first());

        $readersByMessage = $latestReadByUser->groupBy('message_id');

        $initialReads = $latestReadByUser->values()->map(fn ($r) => [
            'user_id' => $r->user_id,
            'user_name' => $r->user->name,
            'message_id' => $r->message_id,
            'read_at' => $r->read_at->toIso8601String(),
        ])->all();
    }
@endphp

@section('content')
    @php
        $unreadCounts = $unreadCounts ?? [];
        $inboxState = [
            'userId' => auth()->id(),
            'activeConversationId' => isset($activeConversation) ? $activeConversation->id : null,
            'unreadCounts' => $unreadCounts,
            'appName' => config('app.name'),
        ];
    @endphp

    <script type="application/json" id="inbox-state">@json($inboxState)</script>

    <div class="grid h-[calc(100vh-9rem)] grid-cols-12 gap-4">
        <aside class="col-span-12 overflow-y-auto rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-[#161615] md:col-span-4 lg:col-span-3">
            <button type="button" id="enable-notifications"
                class="mb-3 hidden w-full rounded-md border border-gray-300 px-2 py-1.5 text-xs text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                Enable desktop notifications
            </button>

            <section class="mb-6">
                <h2 class="mb-2 text-xs font-semibold uppercase tracking-wider text-gray-500">Rooms</h2>

                @forelse ($rooms as $room)
                    @include('chat.partials.conversation-link', [
                        'conversation' => $room,
                        'label' => '# '.$room->name,
                    ])
                @empty
                    <p class="px-2 text-xs text-gray-500">You haven't joined any rooms yet.</p>
                @endforelse

                <details class="mt-3 px-2">
                    <summary class="cursor-pointer text-xs text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100">+ Create room</summary>
                    <form method="POST" action="{{ route('rooms.store') }}" class="mt-2 flex gap-2">
                        @csrf
                        <input type="text" name="name" required maxlength="80" placeholder="room name"
                            class="w-full rounded-md border border-gray-300 px-2 py-1 text-sm dark:border-gray-700 dark:bg-[#1f1f1d]">
                        <button type="submit"
                            class="rounded-md bg-[#1b1b18] px-3 py-1 text-sm text-white hover:bg-black dark:bg-white dark:text-black">
                            Create
                        </button>
                    </form>
                </details>

                @if ($allRooms->isNotEmpty())
                    <details class="mt-2 px-2">
                        <summary class="cursor-pointer text-xs text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100">Join existing room</summary>
                        <ul class="mt-2 space-y-1">
                            @foreach ($allRooms as $room)
                                <li>
                                    <form method="POST" action="{{ route('rooms.join', $room) }}">
                                        @csrf
                                        <button type="submit"
                                            class="w-full rounded px-2 py-1 text-left text-sm hover:bg-gray-100 dark:hover:bg-gray-800">
                                            # {{ $room->name }}
                                        </button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </section>

            <section>
                <h2 class="mb-2 text-xs font-semibold uppercase tracking-wider text-gray-500">Direct messages</h2>

                @forelse ($dms as $dm)
                    @include('chat.partials.conversation-link', [
                        'conversation' => $dm,
                        'label' => '@ '.$dm->displayNameFor(auth()->user()),
                    ])
                @empty
                    <p class="px-2 text-xs text-gray-500">No direct messages yet.</p>
                @endforelse

                @if ($otherUsers->isNotEmpty())
                    <details class="mt-3 px-2">
                        <summary class="cursor-pointer text-xs text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100">+ Start a DM</summary>
                        <ul class="mt-2 space-y-1">
                            @foreach ($otherUsers as $other)
                                <li>
                                    <form method="POST" action="{{ route('dms.store', $other) }}">
                                        @csrf
                                        <button type="submit"
                                            class="w-full rounded px-2 py-1 text-left text-sm hover:bg-gray-100 dark:hover:bg-gray-800">
                                            @ {{ $other->name }}
                                        </button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </section>
        </aside>

        <section class="col-span-12 flex flex-col overflow-hidden rounded-lg border border-gray-200 bg-white dark:border-gray-800 dark:bg-[#161615] md:col-span-8 lg:col-span-9">
            @isset($activeConversation)
                <header class="border-b border-gray-200 px-4 py-3 dark:border-gray-800">
                    <h2 class="text-base font-semibold">
                        {{ $activeConversation->isRoom() ? '# '.$activeConversation->name : '@ '.$activeConversation->displayNameFor(auth()->user()) }}
                    </h2>
                    <p class="text-xs text-gray-500">
                        {{ $activeConversation->users->count() }} {{ Str::plural('member', $activeConversation->users->count()) }}
                    </p>
                </header>

                <script type="application/json" id="initial-reads">@json($initialReads)</script>

                <div id="messages"
                    data-conversation-id="{{ $activeConversation->id }}"
                    data-current-user-id="{{ auth()->id() }}"
                    data-conversation-type="{{ $activeConversation->type }}"
                    data-read-url="{{ route('messages.read', $activeConversation) }}"
                    class="flex flex-1 flex-col gap-2 overflow-y-auto px-4 py-4">
                    @foreach ($messages as $message)
                        @php $mine = $message->user_id === $viewer->id; @endphp
                        <article data-message-id="{{ $message->id }}"
                            class="flex flex-col {{ $mine ? 'items-end' : 'items-start' }}">
                            <div class="max-w-[70%] rounded-lg px-3 py-2 {{ $mine ? 'bg-[#1b1b18] text-white dark:bg-white dark:text-black' : 'bg-gray-100 text-gray-900 dark:bg-gray-800 dark:text-gray-100' }}">
                                <p class="text-xs opacity-70">{{ $message->user->name }}</p>
                                @if ($message->body)
                                    <p class="whitespace-pre-wrap break-words text-sm">{{ $message->body }}</p>
                                @endif
                                @if ($message->attachment_path)
                                    <div class="mt-2">
                                        @include('chat.partials.attachment', ['message' => $message])
                                    </div>
                                @endif
                            </div>
                            <time class="mt-1 text-[10px] text-gray-400">{{ $message->created_at->format('M j, H:i') }}</time>
                            @if ($mine)
                                <div class="readers mt-0.5 text-[10px] text-gray-500" data-readers-for="{{ $message->id }}">
                                    @if ($readersByMessage->has($message->id))
                                        @php $readers = $readersByMessage->get($message->id); @endphp
                                        @if ($activeConversation->isDm())
                                            <span>Seen at {{ $readers->first()->read_at->format('M j, H:i') }}</span>
                                        @else
                                            <span>Seen by {{ $readers->map(fn ($r) => $r->user->name.' '.$r->read_at->format('H:i'))->implode(', ') }}</span>
                                        @endif
                                    @endif
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>

                <form id="composer"
                    data-action="{{ route('messages.store', $activeConversation) }}"
                    enctype="multipart/form-data"
                    class="border-t border-gray-200 p-3 dark:border-gray-800">
                    <div id="attachment-preview" class="mb-2 hidden rounded-md border border-gray-200 p-2 text-sm dark:border-gray-800"></div>
                    <div class="flex items-end gap-2">
                        <label class="flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-md border border-gray-300 text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                            title="Attach a file">
                            <input id="attachment-input" type="file" name="attachment" class="hidden"
                                accept="image/*,video/*,application/pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.txt">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 17.93 8.8l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                        </label>
                        <textarea name="body" rows="1" maxlength="4000"
                            placeholder="Write a message..."
                            class="flex-1 resize-none rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-[#1f1f1d]"></textarea>
                        <button type="submit"
                            class="rounded-md bg-[#1b1b18] px-4 py-2 text-sm text-white hover:bg-black disabled:cursor-not-allowed disabled:opacity-50 dark:bg-white dark:text-black">
                            Send
                        </button>
                    </div>
                </form>
            @else
                <div class="flex flex-1 items-center justify-center text-sm text-gray-500">
                    Pick a room or start a DM from the sidebar to begin chatting.
                </div>
            @endisset
        </section>
    </div>
@endsection
