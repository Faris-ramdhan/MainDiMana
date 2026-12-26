<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CreateUserCommand extends Command
{
    protected $signature = 'app:create-user';

    protected $description = 'Create a user (admin or eo) for MainDiMana';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Nama'));
        $email = Str::lower(trim((string) $this->ask('Email')));
        $role = (string) $this->choice('Role', array_column(UserRole::cases(), 'value'), UserRole::Admin->value);
        $password = (string) $this->secret('Password');

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'role' => $role, 'password' => $password],
            [
                'name' => ['required', 'string', 'min:2', 'max:100'],
                'email' => ['required', 'email', 'max:150', 'unique:users,email'],
                'role' => ['required', Rule::enum(UserRole::class)],
                'password' => ['required', 'string', 'min:8'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);
        $user->role = UserRole::from($role);
        $user->save();

        $this->info("User {$user->email} ({$user->role->value}) berhasil dibuat.");

        return self::SUCCESS;
    }
}
