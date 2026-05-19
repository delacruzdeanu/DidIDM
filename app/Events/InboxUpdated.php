<?php

namespace App\Events;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class InboxUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $conversationId,
        public int $unreadCount,
        public User $recipient,
        public string $conversationLabel,
        public ?array $sender = null,
        public ?string $preview = null,
    ) {
    }

    public static function fromMessage(Message $message, User $recipient, int $unreadCount): self
    {
        $conversation = $message->relationLoaded('conversation')
            ? $message->conversation
            : $message->conversation()->with('users:id,name')->first();

        return new self(
            conversationId: $message->conversation_id,
            unreadCount: $unreadCount,
            recipient: $recipient,
            conversationLabel: self::labelFor($conversation, $recipient),
            sender: [
                'id' => $message->user_id,
                'name' => $message->user?->name ?? 'Unknown',
            ],
            preview: self::previewFor($message),
        );
    }

    public static function fromConversationRead(Conversation $conversation, User $recipient): self
    {
        if (! $conversation->relationLoaded('users')) {
            $conversation->load('users:id,name');
        }

        return new self(
            conversationId: $conversation->id,
            unreadCount: 0,
            recipient: $recipient,
            conversationLabel: self::labelFor($conversation, $recipient),
        );
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('App.Models.User.'.$this->recipient->id);
    }

    public function broadcastAs(): string
    {
        return 'InboxUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'conversation_id' => $this->conversationId,
            'unread_count' => $this->unreadCount,
            'conversation_label' => $this->conversationLabel,
            'sender' => $this->sender,
            'preview' => $this->preview,
        ];
    }

    private static function labelFor(Conversation $conversation, User $recipient): string
    {
        if ($conversation->isRoom()) {
            return '# '.($conversation->name ?? $conversation->slug);
        }

        return $conversation->displayNameFor($recipient);
    }

    private static function previewFor(Message $message): string
    {
        if ($message->body) {
            return Str::limit($message->body, 120);
        }

        if ($message->attachment_path) {
            return 'Sent an attachment';
        }

        return 'New message';
    }
}
