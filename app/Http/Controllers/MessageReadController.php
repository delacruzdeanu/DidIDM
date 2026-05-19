<?php

namespace App\Http\Controllers;

use App\Events\InboxUpdated;
use App\Events\MessageRead;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageRead as MessageReadModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MessageReadController extends Controller
{
    public function store(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('view', $conversation);

        $validated = $request->validate([
            'up_to_id' => ['required', 'integer', 'min:1'],
        ]);

        $user = $request->user();
        $readAt = Carbon::now();

        $messageIds = Message::query()
            ->where('conversation_id', $conversation->id)
            ->where('id', '<=', $validated['up_to_id'])
            ->where('user_id', '!=', $user->id)
            ->whereDoesntHave('reads', fn ($q) => $q->where('user_id', $user->id))
            ->pluck('id')
            ->all();

        if (empty($messageIds)) {
            return response()->json([
                'message_ids' => [],
                'read_at' => $readAt->toIso8601String(),
            ]);
        }

        $rows = array_map(fn ($id) => [
            'message_id' => $id,
            'user_id' => $user->id,
            'read_at' => $readAt,
        ], $messageIds);

        MessageReadModel::insertOrIgnore($rows);

        $conversation->users()->updateExistingPivot($user->id, [
            'last_read_at' => $readAt,
        ]);

        broadcast(new MessageRead(
            conversationId: $conversation->id,
            messageIds: $messageIds,
            user: $user,
            readAt: $readAt,
        ))->toOthers();

        $conversation->load('users:id,name');
        broadcast(InboxUpdated::fromConversationRead($conversation, $user))->toOthers();

        return response()->json([
            'message_ids' => $messageIds,
            'read_at' => $readAt->toIso8601String(),
        ]);
    }
}
