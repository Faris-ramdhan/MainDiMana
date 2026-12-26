<?php

namespace App\Filament\Resources\Events\RelationManagers;

use App\Models\Event;
use App\Models\TicketType;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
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
                    ->required()
                    ->maxLength(255),
                TextInput::make('price')
                    ->label('Harga (Rp)')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->required(),
                TextInput::make('quota')
                    ->label('Kuota')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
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
                        /** @var \App\Models\User $user */
                        $user = Auth::user();
                        Gate::authorize('update', $event);

                        return DB::transaction(function () use ($event, $user, $data) {
                            $price = (int) $data['price'];
                            $quota = (int) $data['quota'];

                            if ($price < 0) {
                                throw ValidationException::withMessages(['price' => 'Harga tidak boleh negatif.']);
                            }
                            if ($quota < 0) {
                                throw ValidationException::withMessages(['quota' => 'Kuota tidak boleh negatif.']);
                            }

                            $ticketType = $event->ticketTypes()->create([
                                'name' => $data['name'],
                                'price' => $price,
                                'quota' => $quota,
                            ]);

                            $event->revertToDraftIfNeeded($user);

                            return $ticketType;
                        });
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->using(function (Model $record, array $data): Model {
                        /** @var TicketType $record */
                        /** @var \App\Models\User $user */
                        $user = Auth::user();
                        Gate::authorize('update', $record);

                        return DB::transaction(function () use ($record, $user, $data) {
                            $locked = TicketType::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
                            $price = (int) $data['price'];
                            $quota = (int) $data['quota'];

                            if ($price < 0) {
                                throw ValidationException::withMessages(['price' => 'Harga tidak boleh negatif.']);
                            }

                            $minimumQuota = $locked->sold_count + $locked->reserved_count;
                            if ($quota < $minimumQuota) {
                                throw ValidationException::withMessages([
                                    'quota' => "Kuota tidak boleh lebih kecil dari {$minimumQuota} (terjual + dipesan).",
                                ]);
                            }

                            $locked->fill([
                                'name' => $data['name'],
                                'price' => $price,
                                'quota' => $quota,
                            ]);
                            $locked->save();

                            $locked->event->revertToDraftIfNeeded($user);

                            return $locked;
                        });
                    }),
                DeleteAction::make()
                    ->after(function (Model $record): void {
                        /** @var TicketType $record */
                        /** @var \App\Models\User $user */
                        $user = Auth::user();
                        $record->event->revertToDraftIfNeeded($user);
                    }),
            ]);
    }
}
