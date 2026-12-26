<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\Genre;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicEventController extends Controller
{
    public function index(Request $request): View
    {
        $displayTz = config('app.display_timezone', 'Asia/Jakarta');

        $weekend = $request->boolean('weekend');
        $price = in_array($request->query('price'), ['free', 'paid'], true)
            ? (string) $request->query('price')
            : null;
        $genre = Genre::tryFrom((string) $request->query('genre'))?->value;

        $events = Event::query()
            ->publicVisible()
            ->when($weekend, fn ($q) => $q->thisWeekend())
            ->priceFilter($price)
            ->genreFilter($genre)
            ->with('ticketTypes')
            ->get();

        // Only expose public fields to JavaScript (never user_id, gate_token_hash, or owner data).
        $mapEvents = $events->map(fn (Event $event) => [
            'title' => $event->title,
            'genre' => $event->genre->value,
            'venue_name' => $event->venue_name,
            'latitude' => $event->latitude,
            'longitude' => $event->longitude,
            'start_time' => $event->start_time->timezone($displayTz)->format('d M Y, H:i').' WIB',
            'price_label' => $event->priceLabel(),
            'url' => route('events.show', $event->slug),
        ])->values();

        return view('events.index', [
            'events' => $events,
            'mapEvents' => $mapEvents,
            'genres' => Genre::cases(),
            'displayTz' => $displayTz,
            'filters' => [
                'weekend' => $weekend,
                'price' => $price,
                'genre' => $genre,
            ],
        ]);
    }

    public function show(string $slug): View
    {
        $event = Event::query()
            ->where('slug', $slug)
            ->where('status', EventStatus::Published->value)
            ->with('ticketTypes')
            ->firstOrFail();

        return view('events.show', [
            'event' => $event,
            'displayTz' => config('app.display_timezone', 'Asia/Jakarta'),
            'isFinished' => $event->end_time->isPast(),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }
}
