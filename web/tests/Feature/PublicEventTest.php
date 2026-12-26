<?php

namespace Tests\Feature;

use App\Enums\Genre;
use App\Models\Event;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PublicEventTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_shows_only_published_future_events_ordered_by_start_time(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 23, 10, 0, 0, 'Asia/Jakarta'));

        $later = Event::factory()->published()->create([
            'title' => 'Later Event',
            'start_time' => now('UTC')->addDays(5),
            'end_time' => now('UTC')->addDays(5)->addHours(2),
        ]);
        $sooner = Event::factory()->published()->create([
            'title' => 'Sooner Event',
            'start_time' => now('UTC')->addDays(2),
            'end_time' => now('UTC')->addDays(2)->addHours(2),
        ]);
        $draft = Event::factory()->draft()->create([
            'title' => 'Draft Event',
            'start_time' => now('UTC')->addDays(1),
            'end_time' => now('UTC')->addDays(1)->addHours(2),
        ]);
        $rejected = Event::factory()->rejected()->create([
            'title' => 'Rejected Event',
            'start_time' => now('UTC')->addDays(1),
            'end_time' => now('UTC')->addDays(1)->addHours(2),
        ]);
        $past = Event::factory()->published()->create([
            'title' => 'Past Event',
            'start_time' => now('UTC')->subDays(2),
            'end_time' => now('UTC')->subHour(),
        ]);

        $response = $this->get('/')->assertOk();

        $response->assertSeeInOrder([$sooner->title, $later->title]);
        $response->assertDontSee($draft->title);
        $response->assertDontSee($rejected->title);
        $response->assertDontSee($past->title);
    }

    public function test_weekend_filter_on_wednesday_and_midnight_jakarta_boundary(): void
    {
        // Wednesday 2026-12-23 12:00 WIB -> upcoming weekend is Sat 2026-12-26 00:00 WIB .. Sun 2026-12-27 23:59:59 WIB
        $this->travelTo(Carbon::create(2026, 12, 23, 12, 0, 0, 'Asia/Jakarta'));

        $fridayNight = Event::factory()->published()->create([
            'title' => 'Friday Night WIB',
            'start_time' => Carbon::create(2026, 12, 25, 20, 0, 0, 'Asia/Jakarta')->utc(),
            'end_time' => Carbon::create(2026, 12, 25, 23, 55, 0, 'Asia/Jakarta')->utc(),
        ]);
        $saturdayMidnight = Event::factory()->published()->create([
            'title' => 'Saturday Early WIB',
            // 2026-12-26 00:30 WIB == 2026-12-25 17:30 UTC
            'start_time' => Carbon::create(2026, 12, 26, 0, 30, 0, 'Asia/Jakarta')->utc(),
            'end_time' => Carbon::create(2026, 12, 26, 2, 0, 0, 'Asia/Jakarta')->utc(),
        ]);
        $overlap = Event::factory()->published()->create([
            'title' => 'Spanning Into Saturday',
            'start_time' => Carbon::create(2026, 12, 25, 22, 0, 0, 'Asia/Jakarta')->utc(),
            'end_time' => Carbon::create(2026, 12, 26, 1, 0, 0, 'Asia/Jakarta')->utc(),
        ]);
        $monday = Event::factory()->published()->create([
            'title' => 'Monday Event',
            'start_time' => Carbon::create(2026, 12, 28, 0, 30, 0, 'Asia/Jakarta')->utc(),
            'end_time' => Carbon::create(2026, 12, 28, 2, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        $response = $this->get('/?weekend=1')->assertOk();

        $response->assertSee($saturdayMidnight->title);
        $response->assertSee($overlap->title);
        $response->assertDontSee($fridayNight->title);
        $response->assertDontSee($monday->title);
    }

    public function test_weekend_filter_on_saturday_and_sunday_night(): void
    {
        $satEvent = Event::factory()->published()->create([
            'title' => 'Saturday Gig',
            'start_time' => Carbon::create(2026, 12, 26, 19, 0, 0, 'Asia/Jakarta')->utc(),
            'end_time' => Carbon::create(2026, 12, 26, 22, 0, 0, 'Asia/Jakarta')->utc(),
        ]);
        $sunLate = Event::factory()->published()->create([
            'title' => 'Sunday Late Gig',
            'start_time' => Carbon::create(2026, 12, 27, 22, 0, 0, 'Asia/Jakarta')->utc(),
            'end_time' => Carbon::create(2026, 12, 27, 23, 55, 0, 'Asia/Jakarta')->utc(),
        ]);
        $nextWeekend = Event::factory()->published()->create([
            'title' => 'Next Weekend Gig',
            'start_time' => Carbon::create(2027, 1, 2, 19, 0, 0, 'Asia/Jakarta')->utc(),
            'end_time' => Carbon::create(2027, 1, 2, 22, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        // On Saturday afternoon
        $this->travelTo(Carbon::create(2026, 12, 26, 15, 0, 0, 'Asia/Jakarta'));
        $this->get('/?weekend=1')
            ->assertOk()
            ->assertSee($satEvent->title)
            ->assertSee($sunLate->title)
            ->assertDontSee($nextWeekend->title);

        // On Sunday night 23:30 WIB
        $this->travelTo(Carbon::create(2026, 12, 27, 23, 30, 0, 'Asia/Jakarta'));
        $this->get('/?weekend=1')
            ->assertOk()
            ->assertSee($sunLate->title)
            ->assertDontSee($satEvent->title) // already finished
            ->assertDontSee($nextWeekend->title);
    }

    public function test_price_genre_and_combined_filters_ignore_invalid_values(): void
    {
        $this->travelTo(Carbon::create(2026, 12, 23, 12, 0, 0, 'Asia/Jakarta'));

        $freeIndie = Event::factory()->published()->create([
            'title' => 'Free Indie',
            'genre' => Genre::Indie,
            'start_time' => now('UTC')->addDays(2),
            'end_time' => now('UTC')->addDays(2)->addHours(2),
        ]);
        TicketType::factory()->free()->for($freeIndie)->create();

        $paidIndie = Event::factory()->published()->create([
            'title' => 'Paid Indie',
            'genre' => Genre::Indie,
            'start_time' => now('UTC')->addDays(2),
            'end_time' => now('UTC')->addDays(2)->addHours(2),
        ]);
        TicketType::factory()->free()->for($paidIndie)->create();
        TicketType::factory()->paid(50000)->for($paidIndie)->create();

        $noTickets = Event::factory()->published()->create([
            'title' => 'No Tickets Event',
            'genre' => Genre::Jazz,
            'start_time' => now('UTC')->addDays(2),
            'end_time' => now('UTC')->addDays(2)->addHours(2),
        ]);

        $this->get('/?price=free')
            ->assertOk()
            ->assertSee($freeIndie->title)
            ->assertDontSee($paidIndie->title)
            ->assertDontSee($noTickets->title);

        $this->get('/?price=paid')
            ->assertOk()
            ->assertSee($paidIndie->title)
            ->assertDontSee($freeIndie->title)
            ->assertDontSee($noTickets->title);

        $this->get('/?price=free&genre=Indie')
            ->assertOk()
            ->assertSee($freeIndie->title)
            ->assertDontSee($paidIndie->title)
            ->assertDontSee($noTickets->title);

        // Invalid filter values are ignored
        $this->get('/?price=bogus&genre=Unknown')
            ->assertOk()
            ->assertSee($freeIndie->title)
            ->assertSee($paidIndie->title)
            ->assertSee($noTickets->title);
    }

    public function test_detail_page_returns_404_for_non_published_and_shows_finished_label(): void
    {
        $draft = Event::factory()->draft()->create();
        $rejected = Event::factory()->rejected()->create();

        $this->get("/events/{$draft->slug}")->assertNotFound();
        $this->get("/events/{$rejected->slug}")->assertNotFound();
        $this->get('/events/tidak-ada')->assertNotFound();

        $finished = Event::factory()->published()->create([
            'start_time' => now('UTC')->subDays(2),
            'end_time' => now('UTC')->subHour(),
        ]);
        TicketType::factory()->for($finished)->create(['quota' => 5, 'sold_count' => 5, 'price' => 0]);

        $this->get("/events/{$finished->slug}")
            ->assertOk()
            ->assertSee('Sudah selesai')
            ->assertSee('Gratis')
            ->assertSee('Habis');
    }

    public function test_public_responses_do_not_leak_sensitive_fields(): void
    {
        $secretHash = hash('sha256', 'super-secret-gate-token');
        $eo = User::factory()->eo()->create([
            'email' => 'private-eo@maindimana.local',
            'bank_details' => ['account' => '9988776655'],
        ]);
        $event = Event::factory()->published()->for($eo)->create([
            'title' => 'Safe Event',
            'gate_token_hash' => $secretHash,
            'start_time' => now('UTC')->addDays(2),
            'end_time' => now('UTC')->addDays(2)->addHours(2),
        ]);

        foreach (['/', "/events/{$event->slug}"] as $url) {
            $response = $this->get($url)->assertOk();
            $response->assertDontSee($secretHash);
            $response->assertDontSee('gate_token_hash');
            $response->assertDontSee('user_id');
            $response->assertDontSee('private-eo@maindimana.local');
            $response->assertDontSee('9988776655');
        }
    }
}
