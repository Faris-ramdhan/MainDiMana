<?php

namespace App\Filament\Resources\Events\Schemas;

use App\Enums\EventStatus;
use App\Enums\Genre;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class EventForm
{
    public static function configure(Schema $schema): Schema
    {
        $displayTz = config('app.display_timezone', 'Asia/Jakarta');
        $trim = fn ($state) => is_string($state) ? trim($state) : $state;
        $lockedForEo = fn (?Event $record): bool => $record !== null
            && ! (Auth::user()?->isAdmin() ?? false)
            && $record->orders()->exists();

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
                    ->trim()
                    ->dehydrateStateUsing($trim)
                    ->required()
                    ->minLength(5)
                    ->maxLength(150),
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
                    ->dehydrateStateUsing($trim)
                    ->disabled($lockedForEo)
                    ->required()
                    ->maxLength(150),
                Textarea::make('address')
                    ->label('Alamat Lengkap')
                    ->dehydrateStateUsing($trim)
                    ->required()
                    ->minLength(10)
                    ->maxLength(500)
                    ->rows(2),
                ViewField::make('map_picker')
                    ->label('Pilih Lokasi di Peta')
                    ->view('filament.forms.components.map-picker')
                    ->dehydrated(false),
                TextInput::make('latitude')
                    ->numeric()
                    ->minValue(-7.30)
                    ->maxValue(-6.60)
                    ->disabled($lockedForEo)
                    ->required()
                    ->helperText('Area Bandung Raya: -7.30 sampai -6.60'),
                TextInput::make('longitude')
                    ->numeric()
                    ->minValue(107.25)
                    ->maxValue(107.95)
                    ->disabled($lockedForEo)
                    ->required()
                    ->helperText('Area Bandung Raya: 107.25 sampai 107.95'),
                DateTimePicker::make('start_time')
                    ->label('Waktu Mulai (WIB)')
                    ->timezone($displayTz)
                    ->rule(fn (string $operation) => $operation === 'create'
                        ? function (string $attribute, mixed $value, \Closure $fail) use ($displayTz): void {
                            if ($value && \Illuminate\Support\Carbon::parse($value, $displayTz)->utc()->lte(now('UTC'))) {
                                $fail('Waktu mulai event baru harus di masa depan.');
                            }
                        }
                        : null)
                    ->disabled($lockedForEo)
                    ->required(),
                DateTimePicker::make('end_time')
                    ->label('Waktu Selesai (WIB)')
                    ->timezone($displayTz)
                    ->after('start_time')
                    ->rule(fn (Get $get) => function (string $attribute, mixed $value, \Closure $fail) use ($get, $displayTz): void {
                        $startRaw = $get('start_time');
                        if (! $value || ! $startRaw) {
                            return;
                        }
                        $start = \Illuminate\Support\Carbon::parse($startRaw, 'UTC');
                        $end = \Illuminate\Support\Carbon::parse($value, $displayTz)->utc();
                        if ($end->gt($start->copy()->addDays(7))) {
                            $fail('Durasi event maksimal 7 hari.');
                        }
                    })
                    ->disabled($lockedForEo)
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
