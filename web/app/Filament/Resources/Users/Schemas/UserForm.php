<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama')
                    ->trim()
                    ->dehydrateStateUsing(fn ($state) => is_string($state) ? trim($state) : $state)
                    ->required()
                    ->minLength(2)
                    ->maxLength(100),
                TextInput::make('email')
                    ->trim()
                    ->email()
                    ->dehydrateStateUsing(fn ($state) => is_string($state) ? Str::lower(trim($state)) : $state)
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(150),
                Select::make('role')
                    ->options(collect(UserRole::cases())->mapWithKeys(fn (UserRole $r) => [$r->value => strtoupper($r->value)]))
                    ->default(UserRole::Eo->value)
                    ->required(),
                TextInput::make('password')
                    ->password()
                    ->revealable()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->minLength(8),
                KeyValue::make('bank_details')
                    ->label('Detail Bank (opsional, maks 5 pasang)')
                    ->nullable(),
            ]);
    }
}
