<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\Genre;
use App\Enums\OrderStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_eloquent_relations_casts_remaining_and_hidden_attributes(): void
    {
        $eo = User::factory()->eo()->create(['bank_details' => ['bank' => 'BCA', 'account' => '123456']]);
        $event = Event::factory()->published()->for($eo)->create([
            'genre' => Genre::Indie,
            'gate_token_hash' => hash('sha256', 'secret-token'),
        ]);
        $ticketType = TicketType::factory()->free()->for($event)->create([
            'quota' => 50,
            'sold_count' => 10,
            'reserved_count' => 5,
        ]);
        $order = Order::factory()->paid()->free()->for($event)->create();
        $item = OrderItem::factory()->for($order)->for($ticketType)->create(['quantity' => 2, 'unit_price' => 0]);
        $ticket = Ticket::factory()->unused()->for($order)->for($ticketType)->for($event)->create();

        $this->assertSame(UserRole::Eo, $eo->refresh()->role);
        $this->assertSame(['bank' => 'BCA', 'account' => '123456'], $eo->bank_details);
        $this->assertSame(EventStatus::Published, $event->refresh()->status);
        $this->assertSame(Genre::Indie, $event->genre);
        $this->assertSame(OrderStatus::Paid, $order->refresh()->status);
        $this->assertSame(TicketStatus::Unused, $ticket->refresh()->status);
        $this->assertSame(35, $ticketType->refresh()->remaining());

        $this->assertArrayNotHasKey('password', $eo->toArray());
        $this->assertArrayNotHasKey('gate_token_hash', $event->toArray());

        $this->assertTrue($eo->events->contains($event));
        $this->assertTrue($event->user->is($eo));
        $this->assertTrue($event->ticketTypes->contains($ticketType));
        $this->assertTrue($event->orders->contains($order));
        $this->assertTrue($event->tickets->contains($ticket));
        $this->assertTrue($ticketType->event->is($event));
        $this->assertTrue($ticketType->orderItems->contains($item));
        $this->assertTrue($ticketType->tickets->contains($ticket));
        $this->assertTrue($order->event->is($event));
        $this->assertTrue($order->items->contains($item));
        $this->assertTrue($order->tickets->contains($ticket));
        $this->assertTrue($item->order->is($order));
        $this->assertTrue($item->ticketType->is($ticketType));
        $this->assertTrue($ticket->order->is($order));
        $this->assertTrue($ticket->ticketType->is($ticketType));
        $this->assertTrue($ticket->event->is($event));
    }

    public function test_sensitive_fields_are_not_mass_assignable(): void
    {
        $user = new User;
        $user->fill(['role' => UserRole::Admin]);
        $this->assertNull($user->role);

        $event = new Event;
        $event->fill(['user_id' => 99, 'status' => EventStatus::Published, 'gate_token_hash' => 'abc']);
        $this->assertNull($event->user_id);
        $this->assertNull($event->status);
        $this->assertNull($event->gate_token_hash);

        $ticketType = new TicketType;
        $ticketType->fill(['sold_count' => 5, 'reserved_count' => 3]);
        $this->assertNull($ticketType->sold_count);
        $this->assertNull($ticketType->reserved_count);

        $order = new Order;
        $order->fill(['status' => OrderStatus::Paid]);
        $this->assertNull($order->status);

        $ticket = new Ticket;
        $ticket->fill(['status' => TicketStatus::Used]);
        $this->assertNull($ticket->status);
    }

    public function test_factory_consistency_for_order_item_and_ticket(): void
    {
        $item = OrderItem::factory()->create();
        $this->assertSame($item->order->event_id, $item->ticketType->event_id);

        $ticket = Ticket::factory()->create();
        $this->assertSame($ticket->order->event_id, $ticket->event_id);
        $this->assertSame($ticket->event_id, $ticket->ticketType->event_id);
    }

    public function test_ticket_type_price_cannot_be_negative(): void
    {
        $this->expectException(QueryException::class);
        TicketType::factory()->create(['price' => -1]);
    }

    public function test_ticket_type_quota_cannot_be_negative(): void
    {
        $this->expectException(QueryException::class);
        TicketType::factory()->create(['quota' => -1]);
    }

    public function test_ticket_type_sold_count_cannot_be_negative(): void
    {
        $this->expectException(QueryException::class);
        TicketType::factory()->create(['sold_count' => -1]);
    }

    public function test_ticket_type_reserved_count_cannot_be_negative(): void
    {
        $this->expectException(QueryException::class);
        TicketType::factory()->create(['reserved_count' => -1]);
    }

    public function test_ticket_type_sold_plus_reserved_cannot_exceed_quota(): void
    {
        $this->expectException(QueryException::class);
        TicketType::factory()->create(['quota' => 10, 'sold_count' => 6, 'reserved_count' => 5]);
    }

    public function test_order_item_quantity_must_be_positive(): void
    {
        $this->expectException(QueryException::class);
        OrderItem::factory()->create(['quantity' => 0]);
    }

    public function test_order_item_unit_price_cannot_be_negative(): void
    {
        $this->expectException(QueryException::class);
        OrderItem::factory()->create(['unit_price' => -100]);
    }

    public function test_order_total_amount_cannot_be_negative(): void
    {
        $this->expectException(QueryException::class);
        Order::factory()->create(['total_amount' => -1]);
    }

    public function test_event_end_time_must_be_after_start_time(): void
    {
        $start = now()->addDays(2);
        $this->expectException(QueryException::class);
        Event::factory()->create(['start_time' => $start, 'end_time' => $start]);
    }

    public function test_event_latitude_out_of_range_is_rejected(): void
    {
        $this->expectException(QueryException::class);
        Event::factory()->create(['latitude' => 90.1]);
    }

    public function test_event_longitude_out_of_range_is_rejected(): void
    {
        $this->expectException(QueryException::class);
        Event::factory()->create(['longitude' => -180.1]);
    }

    public function test_unique_constraints_are_enforced(): void
    {
        User::factory()->create(['email' => 'dup@maindimana.local']);
        try {
            User::factory()->create(['email' => 'dup@maindimana.local']);
            $this->fail('Duplicate email should fail.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }

        Event::factory()->create(['slug' => 'dup-slug']);
        try {
            Event::factory()->create(['slug' => 'dup-slug']);
            $this->fail('Duplicate slug should fail.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }

        $order = Order::factory()->create();
        try {
            Order::factory()->create(['order_code' => $order->order_code]);
            $this->fail('Duplicate order_code should fail.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }

        $ticket = Ticket::factory()->create();
        try {
            Ticket::factory()->create(['ticket_code' => $ticket->ticket_code]);
            $this->fail('Duplicate ticket_code should fail.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }
    }

    public function test_deleting_event_with_order_is_restricted(): void
    {
        $order = Order::factory()->create();

        $this->expectException(QueryException::class);
        $order->event->delete();
    }

    public function test_create_user_command_creates_user_and_rejects_duplicate_email(): void
    {
        $this->artisan('app:create-user')
            ->expectsQuestion('Nama', 'Admin Utama')
            ->expectsQuestion('Email', 'admin@maindimana.local')
            ->expectsChoice('Role', 'admin', ['admin', 'eo'])
            ->expectsQuestion('Password', 'secret12345')
            ->assertSuccessful();

        $admin = User::where('email', 'admin@maindimana.local')->firstOrFail();
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue(Hash::check('secret12345', $admin->password));

        $this->artisan('app:create-user')
            ->expectsQuestion('Nama', 'Admin Kedua')
            ->expectsQuestion('Email', 'admin@maindimana.local')
            ->expectsChoice('Role', 'eo', ['admin', 'eo'])
            ->expectsQuestion('Password', 'secret12345')
            ->assertFailed();
    }
}
