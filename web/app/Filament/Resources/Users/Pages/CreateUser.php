<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $role = UserRole::from($data['role'] ?? UserRole::Eo->value);
        unset($data['role']);

        $user = new User($data);
        $user->role = $role;
        $user->save();

        return $user;
    }
}
