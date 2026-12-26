<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $data['name'] = trim((string) ($data['name'] ?? ''));
        $data['email'] = Str::lower(trim((string) ($data['email'] ?? '')));

        $errors = [];
        if (mb_strlen($data['name']) < 2 || mb_strlen($data['name']) > 100) {
            $errors['data.name'] = 'Nama harus 2–100 karakter.';
        }
        if (mb_strlen((string) ($data['password'] ?? '')) < 8) {
            $errors['data.password'] = 'Password minimal 8 karakter.';
        }

        $roleRaw = (string) ($data['role'] ?? UserRole::Eo->value);
        $role = UserRole::tryFrom($roleRaw);
        if (! $role) {
            $errors['data.role'] = 'Role tidak valid.';
        }
        unset($data['role']);

        if (isset($data['bank_details']) && is_array($data['bank_details'])) {
            if (count($data['bank_details']) > 5) {
                $errors['data.bank_details'] = 'Detail bank maksimal 5 pasang.';
            } else {
                foreach ($data['bank_details'] as $v) {
                    if (mb_strlen((string) $v) > 100) {
                        $errors['data.bank_details'] = 'Tiap nilai detail bank maksimal 100 karakter.';
                        break;
                    }
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $user = new User($data);
        $user->role = $role;
        $user->save();

        return $user;
    }
}
