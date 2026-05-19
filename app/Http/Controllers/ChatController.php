<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('chat.index', $this->layoutData($user));
    }

    public function show(Request $request, Conversation $conversation): View
    {
        $this->authorize('view', $conversation);

        $user = $request->user();

        $conversation->load(['users:id,name']);

        $messages = $conversation->messages()
            ->with(['user:id,name', 'reads.user:id,name'])
            ->orderBy('created_at')
            ->limit(200)
            ->get();

        return view('chat.index', array_merge(
            $this->layoutData($user),
            [
                'activeConversation' => $conversation,
                'messages' => $messages,
            ]
        ));
    }

    private function layoutData(User $user): array
    {
        $conversations = $user->conversations()
            ->with('users:id,name')
            ->orderByDesc('updated_at')
            ->get();

        $unreadCounts = $user->unreadCountsByConversation();

        return [
            'rooms' => $conversations->where('type', Conversation::TYPE_ROOM)->values(),
            'dms' => $conversations->where('type', Conversation::TYPE_DM)->values(),
            'unreadCounts' => $unreadCounts,
            'allRooms' => Conversation::rooms()
                ->whereDoesntHave('users', fn ($q) => $q->whereKey($user->id))
                ->orderBy('name')
                ->get(),
            'otherUsers' => User::query()
                ->where('id', '!=', $user->id)
                ->orderBy('name')
                ->get(['id', 'name']),
        ];
    }
}
