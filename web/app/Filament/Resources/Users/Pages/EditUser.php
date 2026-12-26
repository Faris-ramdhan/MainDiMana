<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (isset($data['role'])) {
            $record->role = UserRole::from($data['role']);
            unset($data['role']);
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $record->fill($data);
        $record->save();

        return $record;
    }
}
