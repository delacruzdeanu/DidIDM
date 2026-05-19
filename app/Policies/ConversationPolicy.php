<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        return $this->isMember($user, $conversation);
    }

    public function send(User $user, Conversation $conversation): bool
    {
        return $this->isMember($user, $conversation);
    }

    public function join(User $user, Conversation $conversation): bool
    {
        return $conversation->isRoom();
    }

    private function isMember(User $user, Conversation $conversation): bool
    {
        return $conversation->users()->whereKey($user->id)->exists();
    }
}
