<?php

namespace App\Filament\Resources\Events\Schemas;

use App\Enums\EventStatus;
use App\Enums\Genre;
use App\Enums\UserRole;
use App\Models\User;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class EventForm
{
    public static function configure(Schema $schema): Schema
    {
        $displayTz = config('app.display_timezone', 'Asia/Jakarta');

        return $schema
            ->components([
                Select::make('user_id')
                    ->label('Pemilik (EO)')
                    ->options(fn () => User::query()
                        ->whereIn('role', [UserRole::Eo->value, UserRole::Admin->value])
                        ->orderBy('name')
                        ->pluck('name', 'id'))
                    ->searchable()
                    ->required(fn (): bool => Auth::user()?->isAdmin() ?? false)
                    ->visible(fn (): bool => Auth::user()?->isAdmin() ?? false),
                TextInput::make('title')
                    ->label('Judul Event')
                    ->required()
                    ->maxLength(255),
                TextInput::make('slug')
                    ->label('Slug')
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('Otomatis & unik; tidak berubah setelah event dibuat.'),
                Select::make('genre')
                    ->options(collect(Genre::cases())->mapWithKeys(fn (Genre $g) => [$g->value => $g->value]))
                    ->required(),
                FileUpload::make('poster_path')
                    ->label('Poster')
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(2048)
                    ->disk('public')
                    ->directory('posters')
                    ->nullable(),
                TextInput::make('venue_name')
                    ->label('Nama Venue')
                    ->required()
                    ->maxLength(255),
                Textarea::make('address')
                    ->label('Alamat Lengkap')
                    ->required()
                    ->rows(2),
                ViewField::make('map_picker')
                    ->label('Pilih Lokasi di Peta')
                    ->view('filament.forms.components.map-picker')
                    ->dehydrated(false),
                TextInput::make('latitude')
                    ->numeric()
                    ->default(-6.9175)
                    ->minValue(-90)
                    ->maxValue(90)
                    ->required(),
                TextInput::make('longitude')
                    ->numeric()
                    ->default(107.6191)
                    ->minValue(-180)
                    ->maxValue(180)
                    ->required(),
                DateTimePicker::make('start_time')
                    ->label('Waktu Mulai (WIB)')
                    ->timezone($displayTz)
                    ->required(),
                DateTimePicker::make('end_time')
                    ->label('Waktu Selesai (WIB)')
                    ->timezone($displayTz)
                    ->after('start_time')
                    ->required(),
                Select::make('status')
                    ->options(collect(EventStatus::cases())->mapWithKeys(fn (EventStatus $s) => [$s->value => ucfirst($s->value)]))
                    ->default(EventStatus::Draft->value)
                    ->visible(fn (string $operation): bool => $operation === 'edit' && (Auth::user()?->isAdmin() ?? false))
                    ->dehydrated(fn (string $operation): bool => $operation === 'edit' && (Auth::user()?->isAdmin() ?? false))
                    ->required(fn (string $operation): bool => $operation === 'edit' && (Auth::user()?->isAdmin() ?? false)),
            ]);
    }
}
