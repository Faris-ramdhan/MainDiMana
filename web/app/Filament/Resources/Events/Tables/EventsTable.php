<?php

namespace App\Filament\Resources\Events\Tables;

use App\Enums\EventStatus;
use App\Models\Event;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class EventsTable
{
    public static function configure(Table $table): Table
    {
        $displayTz = config('app.display_timezone', 'Asia/Jakarta');

        return $table
            ->columns([
                ImageColumn::make('poster_path')
                    ->disk('public')
                    ->label('Poster'),
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('EO')
                    ->visible(fn (): bool => Auth::user()?->isAdmin() ?? false),
                TextColumn::make('genre')
                    ->badge(),
                TextColumn::make('start_time')
                    ->label('Mulai (WIB)')
                    ->dateTime('d M Y H:i', timezone: $displayTz)
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (EventStatus $state): string => match ($state) {
                        EventStatus::Published => 'success',
                        EventStatus::Draft => 'warning',
                        EventStatus::Rejected => 'danger',
                    })
                    ->formatStateUsing(fn (EventStatus $state): string => ucfirst($state->value)),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(EventStatus::cases())->mapWithKeys(fn (EventStatus $s) => [$s->value => ucfirst($s->value)])),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('generateGateToken')
                    ->label('Buat token gate')
                    ->requiresConfirmation()
                    ->visible(fn (Event $record): bool => Gate::allows('generateGateToken', $record))
                    ->action(function (Event $record): void {
                        Gate::authorize('generateGateToken', $record);
                        $token = $record->generateGateToken();

                        Notification::make()
                            ->title('Token gate dibuat (tampil sekali)')
                            ->body("Simpan token ini sekarang: {$token}")
                            ->success()
                            ->persistent()
                            ->send();
                    }),
                DeleteAction::make()
                    ->using(function (Event $record): bool {
                        $deleted = $record->deleteIfNoOrders();
                        if (! $deleted) {
                            Notification::make()
                                ->title('Event tidak dapat dihapus')
                                ->body('Event ini sudah memiliki pesanan sehingga riwayatnya tidak boleh dihapus.')
                                ->danger()
                                ->send();
                        }

                        return $deleted;
                    }),
            ]);
    }
}
