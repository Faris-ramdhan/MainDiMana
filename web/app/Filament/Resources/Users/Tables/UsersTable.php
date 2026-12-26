<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('role')
                    ->badge()
                    ->formatStateUsing(fn (UserRole $state): string => strtoupper($state->value)),
                TextColumn::make('events_count')
                    ->counts('events')
                    ->label('Event')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->options(collect(UserRole::cases())->mapWithKeys(fn (UserRole $r) => [$r->value => strtoupper($r->value)])),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->using(function (User $record): bool {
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
            ]);
    }
}
