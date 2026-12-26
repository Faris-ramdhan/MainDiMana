<?php

namespace App\Models;

use App\Enums\EventStatus;
use App\Enums\Genre;
use Carbon\CarbonInterface;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'title',
    'slug',
    'poster_path',
    'venue_name',
    'address',
    'latitude',
    'longitude',
    'start_time',
    'end_time',
    'genre',
])]
#[Hidden(['gate_token_hash'])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'genre' => Genre::class,
            'status' => EventStatus::class,
        ];
    }

    public function scopePublicVisible(Builder $query): Builder
    {
        return $query
            ->where('status', EventStatus::Published->value)
            ->where('end_time', '>', now('UTC'))
            ->orderBy('start_time');
    }

    public function scopeThisWeekend(Builder $query): Builder
    {
        $tz = config('app.display_timezone', 'Asia/Jakarta');
        $nowJkt = now($tz);

        if ($nowJkt->isSaturday()) {
            $saturday = $nowJkt->copy()->startOfDay();
        } elseif ($nowJkt->isSunday()) {
            $saturday = $nowJkt->copy()->subDay()->startOfDay();
        } else {
            $saturday = $nowJkt->copy()->next(CarbonInterface::SATURDAY)->startOfDay();
        }

        $sundayEnd = $saturday->copy()->addDay()->endOfDay();

        return $query
            ->where('start_time', '<=', $sundayEnd->utc())
            ->where('end_time', '>=', $saturday->utc());
    }

    public function scopePriceFilter(Builder $query, ?string $price): Builder
    {
        return match ($price) {
            'free' => $query
                ->whereHas('ticketTypes')
                ->whereDoesntHave('ticketTypes', fn (Builder $q) => $q->where('price', '>', 0)),
            'paid' => $query
                ->whereHas('ticketTypes', fn (Builder $q) => $q->where('price', '>', 0)),
            default => $query,
        };
    }

    public function scopeGenreFilter(Builder $query, ?string $genre): Builder
    {
        $parsed = $genre ? Genre::tryFrom($genre) : null;

        return $parsed ? $query->where('genre', $parsed->value) : $query;
    }

    public function isFree(): bool
    {
        $types = $this->ticketTypes;

        return $types->isNotEmpty() && $types->every(fn (TicketType $tt) => $tt->price === 0);
    }

    public function priceLabel(): string
    {
        $types = $this->ticketTypes;

        if ($types->isEmpty()) {
            return 'Belum ada tiket';
        }

        if ($this->isFree()) {
            return 'Gratis';
        }

        $min = $types->min('price');

        return 'Mulai Rp '.number_format($min, 0, ',', '.');
    }

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'event';
        $slug = $base;
        $suffix = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    public function generateGateToken(): string
    {
        $plain = bin2hex(random_bytes(32));
        $this->gate_token_hash = hash('sha256', $plain);
        $this->save();

        return $plain;
    }

    public function deleteIfNoOrders(): bool
    {
        $posterPath = null;

        $deleted = DB::transaction(function () use (&$posterPath): bool {
            $locked = static::query()->whereKey($this->id)->lockForUpdate()->first();
            if (! $locked || $locked->orders()->exists()) {
                return false;
            }

            $posterPath = $locked->poster_path;
            $locked->ticketTypes()->delete();

            return (bool) $locked->delete();
        }, 3);

        if ($deleted && $posterPath) {
            Storage::disk('public')->delete($posterPath);
        }

        return $deleted;
    }

    public function revertToDraftIfNeeded(User $actor): void
    {
        if ($actor->isEo() && in_array($this->status, [EventStatus::Published, EventStatus::Rejected], true)) {
            $this->status = EventStatus::Draft;
            $this->save();
        }
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<TicketType, $this> */
    public function ticketTypes(): HasMany
    {
        return $this->hasMany(TicketType::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<Ticket, $this> */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
