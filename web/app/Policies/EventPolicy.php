<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isEo();
    }

    public function view(User $user, Event $event): bool
    {
        return $user->isAdmin() || $event->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isEo();
    }

    public function update(User $user, Event $event): bool
    {
        return $user->isAdmin() || $event->user_id === $user->id;
    }

    public function delete(User $user, Event $event): bool
    {
        if (! $user->isAdmin() && $event->user_id !== $user->id) {
            return false;
        }

        return ! $event->orders()->exists();
    }

    public function publish(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    public function reject(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    public function generateGateToken(User $user, Event $event): bool
    {
        return $user->isAdmin() || $event->user_id === $user->id;
    }
}
