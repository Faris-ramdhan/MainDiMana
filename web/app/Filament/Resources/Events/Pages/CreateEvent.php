<?php

namespace App\Filament\Resources\Events\Pages;

use App\Enums\EventStatus;
use App\Filament\Resources\Events\EventResource;
use App\Models\Event;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CreateEvent extends CreateRecord
{
    protected static string $resource = EventResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $user */
        $user = Auth::user();
        unset($data['status'], $data['gate_token_hash']);

        $ownerId = $user->isAdmin()
            ? (int) ($data['user_id'] ?? $user->id)
            : $user->id;
        unset($data['user_id']);

        if (! User::query()->whereKey($ownerId)->exists()) {
            throw ValidationException::withMessages(['user_id' => 'Pemilik event tidak valid.']);
        }

        $data['slug'] = Event::generateUniqueSlug($data['title']);

        $event = new Event($data);
        $event->user_id = $ownerId;
        $event->status = EventStatus::Draft;
        $event->save();

        return $event;
    }
}
