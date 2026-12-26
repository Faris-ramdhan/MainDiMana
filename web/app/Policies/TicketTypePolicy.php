<?php

namespace App\Policies;

use App\Enums\EventStatus;
use App\Models\TicketType;
use App\Models\User;

class TicketTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isEo();
    }

    public function view(User $user, TicketType $ticketType): bool
    {
        return $user->isAdmin() || $ticketType->event->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isEo();
    }

    public function update(User $user, TicketType $ticketType): bool
    {
        return $user->isAdmin() || $ticketType->event->user_id === $user->id;
    }

    public function delete(User $user, TicketType $ticketType): bool
    {
        if (! $user->isAdmin() && $ticketType->event->user_id !== $user->id) {
            return false;
        }

        if ($ticketType->orderItems()->exists()) {
            return false;
        }

        if (
            $ticketType->event->status === EventStatus::Published
            && $ticketType->event->ticketTypes()->count() <= 1
        ) {
            return false;
        }

        return true;
    }
}
