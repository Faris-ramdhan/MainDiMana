<?php

namespace App\Filament\Resources\Events\RelationManagers;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\TicketType;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TicketTypesRelationManager extends RelationManager
{
    protected static string $relationship = 'ticketTypes';

    protected static ?string $title = 'Jenis Tiket';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama Tiket')
                    ->trim()
                    ->dehydrateStateUsing(fn ($state) => is_string($state) ? trim($state) : $state)
                    ->required()
                    ->minLength(2)
                    ->maxLength(60)
                    ->unique(
                        table: 'ticket_types',
                        column: 'name',
                        ignoreRecord: true,
                        modifyRuleUsing: fn (\Illuminate\Validation\Rules\Unique $rule) => $rule->where('event_id', $this->getOwnerRecord()->getKey()),
                    ),
                TextInput::make('price')
                    ->label('Harga (Rp)')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(100000000)
                    ->required(),
                TextInput::make('quota')
                    ->label('Kuota')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(100000)
                    ->required(),
                TextInput::make('sold_count')
                    ->label('Terjual')
                    ->disabled()
                    ->dehydrated(false)
                    ->visible(fn (string $operation): bool => $operation === 'edit'),
                TextInput::make('reserved_count')
                    ->label('Dipesan')
                    ->disabled()
                    ->dehydrated(false)
                    ->visible(fn (string $operation): bool => $operation === 'edit'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable(),
                TextColumn::make('price')
                    ->label('Harga')
                    ->formatStateUsing(fn (int $state): string => 'Rp '.number_format($state, 0, ',', '.')),
                TextColumn::make('quota')
                    ->label('Kuota'),
                TextColumn::make('sold_count')
                    ->label('Terjual'),
                TextColumn::make('reserved_count')
                    ->label('Dipesan'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->using(function (array $data): Model {
                        /** @var Event $event */
                        $event = $this->getOwnerRecord();
                        /** @var User $user */
                        $user = Auth::user();
                        Gate::authorize('update', $event);

                        return DB::transaction(function () use ($event, $user, $data) {
                            // Lock order: events -> ticket_types
                            $lockedEvent = Event::query()->whereKey($event->id)->lockForUpdate()->firstOrFail();

                            $name = trim((string) ($data['name'] ?? ''));
                            $price = (int) $data['price'];
                            $quota = (int) $data['quota'];

                            $nameLen = mb_strlen($name);
                            if ($nameLen < 2 || $nameLen > 60) {
                                throw ValidationException::withMessages(['name' => 'Nama tiket harus 2–60 karakter.']);
                            }
                            if ($lockedEvent->ticketTypes()->where('name', $name)->exists()) {
                                Notification::make()
                                    ->title('Nama tiket sudah ada')
                                    ->body("Nama tiket \"{$name}\" sudah digunakan pada event ini.")
                                    ->danger()
                                    ->send();
                                throw ValidationException::withMessages(['name' => 'Nama tiket harus unik per event.']);
                            }
                            if ($price < 0 || $price > 100000000) {
                                throw ValidationException::withMessages(['price' => 'Harga harus antara 0 dan 100.000.000.']);
                            }
                            if ($quota < 0 || $quota > 100000) {
                                throw ValidationException::withMessages(['quota' => 'Kuota harus antara 0 dan 100.000.']);
                            }

                            $ticketType = $lockedEvent->ticketTypes()->create([
                                'name' => $name,
                                'price' => $price,
                                'quota' => $quota,
                            ]);

                            $lockedEvent->revertToDraftIfNeeded($user);

                            return $ticketType;
                        }, 3);
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->using(function (Model $record, array $data): Model {
                        /** @var TicketType $record */
                        /** @var User $user */
                        $user = Auth::user();
                        Gate::authorize('update', $record);

                        return DB::transaction(function () use ($record, $user, $data) {
                            // Lock order: events -> ticket_types
                            $lockedEvent = Event::query()->whereKey($record->event_id)->lockForUpdate()->firstOrFail();
                            $locked = TicketType::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();

                            $name = trim((string) ($data['name'] ?? ''));
                            $price = (int) $data['price'];
                            $quota = (int) $data['quota'];

                            $nameLen = mb_strlen($name);
                            if ($nameLen < 2 || $nameLen > 60) {
                                throw ValidationException::withMessages(['name' => 'Nama tiket harus 2–60 karakter.']);
                            }
                            if ($lockedEvent->ticketTypes()->where('name', $name)->whereKeyNot($locked->id)->exists()) {
                                Notification::make()
                                    ->title('Nama tiket sudah ada')
                                    ->body("Nama tiket \"{$name}\" sudah digunakan pada event ini.")
                                    ->danger()
                                    ->send();
                                throw ValidationException::withMessages(['name' => 'Nama tiket harus unik per event.']);
                            }
                            if ($price < 0 || $price > 100000000) {
                                throw ValidationException::withMessages(['price' => 'Harga harus antara 0 dan 100.000.000.']);
                            }
                            if ($quota < 0 || $quota > 100000) {
                                throw ValidationException::withMessages(['quota' => 'Kuota harus antara 0 dan 100.000.']);
                            }

                            $minimumQuota = $locked->sold_count + $locked->reserved_count;
                            if ($quota < $minimumQuota) {
                                Notification::make()
                                    ->title('Kuota tidak valid')
                                    ->body("Kuota tidak boleh lebih kecil dari {$minimumQuota} (terjual + dipesan).")
                                    ->danger()
                                    ->send();

                                throw ValidationException::withMessages([
                                    'quota' => "Kuota tidak boleh lebih kecil dari {$minimumQuota} (terjual + dipesan).",
                                ]);
                            }

                            $locked->fill([
                                'name' => $name,
                                'price' => $price,
                                'quota' => $quota,
                            ]);
                            $locked->save();

                            $lockedEvent->revertToDraftIfNeeded($user);

                            return $locked;
                        }, 3);
                    }),
                DeleteAction::make()
                    ->using(function (Model $record): bool {
                        /** @var TicketType $record */
                        /** @var User $user */
                        $user = Auth::user();
                        Gate::authorize('delete', $record);

                        return DB::transaction(function () use ($record, $user) {
                            // Lock order: events -> ticket_types
                            $lockedEvent = Event::query()->whereKey($record->event_id)->lockForUpdate()->firstOrFail();
                            $locked = TicketType::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();

                            if ($locked->orderItems()->exists()) {
                                Notification::make()
                                    ->title('Jenis tiket tidak dapat dihapus')
                                    ->body('Jenis tiket ini sudah digunakan pada pesanan.')
                                    ->danger()
                                    ->send();

                                return false;
                            }

                            if ($lockedEvent->status === EventStatus::Published && $lockedEvent->ticketTypes()->count() <= 1) {
                                Notification::make()
                                    ->title('Jenis tiket tidak dapat dihapus')
                                    ->body('Event yang sudah dipublikasikan harus memiliki minimal satu jenis tiket.')
                                    ->danger()
                                    ->send();

                                return false;
                            }

                            $deleted = (bool) $locked->delete();
                            if ($deleted) {
                                $lockedEvent->revertToDraftIfNeeded($user);
                            }

                            return $deleted;
                        }, 3);
                    }),
            ]);
    }
}
