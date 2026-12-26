<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->using(function (Model $record): bool {
                    /** @var User $record */
                    if ($record->events()->exists()) {
                        Notification::make()
                            ->title('Akun tidak dapat dihapus')
                            ->body('Akun EO ini masih memiliki event. Pindahkan atau hapus event terlebih dahulu.')
                            ->danger()
                            ->send();

                        return false;
                    }

                    return (bool) $record->delete();
                }),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $actor */
        $actor = Auth::user();

        if (array_key_exists('name', $data)) {
            $data['name'] = trim((string) $data['name']);
        }
        if (array_key_exists('email', $data)) {
            $data['email'] = Str::lower(trim((string) $data['email']));
        }

        return DB::transaction(function () use ($record, $actor, $data): Model {
            /** @var User $locked */
            $locked = User::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
            $errors = [];

            if (array_key_exists('name', $data) && (mb_strlen($data['name']) < 2 || mb_strlen($data['name']) > 100)) {
                $errors['data.name'] = 'Nama harus 2–100 karakter.';
            }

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

            if (isset($data['role'])) {
                $newRole = UserRole::tryFrom((string) $data['role']);
                unset($data['role']);

                if (! $newRole) {
                    $errors['data.role'] = 'Role tidak valid.';
                } elseif ($actor->id === $locked->id && $newRole !== UserRole::Admin) {
                    $errors['data.role'] = 'Admin tidak dapat menurunkan role dirinya sendiri.';
                } elseif ($locked->role === UserRole::Admin && $newRole !== UserRole::Admin) {
                    $adminCount = User::query()
                        ->where('role', UserRole::Admin->value)
                        ->lockForUpdate()
                        ->count();

                    if ($adminCount <= 1) {
                        $errors['data.role'] = 'Minimal harus selalu ada satu akun admin.';
                    }
                }

                if ($errors === [] && $newRole) {
                    $locked->role = $newRole;
                }
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            if (blank($data['password'] ?? null)) {
                unset($data['password']);
            }

            $locked->fill($data);
            $locked->save();

            return $locked;
        }, 3);
    }
}
