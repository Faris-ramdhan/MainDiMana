<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Event;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Services\CreateOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_creates_order_normalizes_whatsapp_and_snapshots_price(): void
    {
        $event = Event::factory()->published()->create([
            'start_time' => now('UTC')->addDays(2),
            'end_time' => now('UTC')->addDays(2)->addHours(3),
        ]);
        $tt = TicketType::factory()->for($event)->create(['price' => 50000, 'quota' => 10]);
        $key = (string) Str::uuid();

        $response = $this->post("/events/{$event->slug}/orders", [
            'idempotency_key' => $key,
            'buyer_name' => 'Budi Santoso',
            'buyer_email' => 'BUDI@example.com',
            'buyer_whatsapp' => '0812-3456-7890',
            'items' => [
                ['ticket_type_id' => $tt->id, 'quantity' => 2],
            ],
        ]);

        $order = Order::firstOrFail();
        $response->assertRedirect("/orders/{$order->order_code}");

        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame('budi@example.com', $order->buyer_email);
        $this->assertSame('6281234567890', $order->buyer_whatsapp);
        $this->assertSame(100000, $order->total_amount);
        $this->assertSame(2, $tt->refresh()->reserved_count);

        // Changing ticket price later must not alter existing order snapshot.
        $tt->update(['price' => 99000]);
        $this->assertSame(50000, $order->items()->firstOrFail()->unit_price);
        $this->assertSame(100000, $order->refresh()->total_amount);

        // Order page must include noindex header and meta tag.
        $this->get("/orders/{$order->order_code}")
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('name="robots" content="noindex, nofollow"', false)
            ->assertSee($order->order_code);

        $this->artisan('stock:audit')->assertSuccessful();
    }

    public function test_double_submit_with_same_idempotency_key_creates_only_one_order(): void
    {
        $event = Event::factory()->published()->create([
            'start_time' => now('UTC')->addDays(2),
            'end_time' => now('UTC')->addDays(2)->addHours(3),
        ]);
        $tt = TicketType::factory()->for($event)->create(['price' => 50000, 'quota' => 10]);
        $key = (string) Str::uuid();

        $payload = [
            'idempotency_key' => $key,
            'buyer_name' => 'Siti',
            'buyer_email' => 'siti@example.com',
            'buyer_whatsapp' => '081234567890',
            'items' => [['ticket_type_id' => $tt->id, 'quantity' => 2]],
        ];

        $r1 = $this->post("/events/{$event->slug}/orders", $payload);
        $r2 = $this->post("/events/{$event->slug}/orders", $payload);

        $this->assertSame(1, Order::count());
        $order = Order::firstOrFail();
        $r1->assertRedirect("/orders/{$order->order_code}");
        $r2->assertRedirect("/orders/{$order->order_code}");
        $this->assertSame(2, $tt->refresh()->reserved_count);
    }

    public function test_partial_stock_failure_rolls_back_all_items(): void
    {
        $event = Event::factory()->published()->create([
            'start_time' => now('UTC')->addDays(2),
            'end_time' => now('UTC')->addDays(2)->addHours(3),
        ]);
        $ttA = TicketType::factory()->for($event)->create(['quota' => 5]);
        $ttB = TicketType::factory()->for($event)->create(['quota' => 1]);

        $this->expectException(ValidationException::class);

        try {
            app(CreateOrder::class)->handle(
                eventId: $event->id,
                idempotencyKey: (string) Str::uuid(),
                items: [
                    ['ticket_type_id' => $ttA->id, 'quantity' => 2],
                    ['ticket_type_id' => $ttB->id, 'quantity' => 2],
                ],
                buyerName: 'Rina',
                buyerEmail: 'rina@example.com',
                buyerWhatsapp: '081234567890',
            );
        } finally {
            $this->assertSame(0, Order::count());
            $this->assertSame(0, $ttA->refresh()->reserved_count);
            $this->assertSame(0, $ttB->refresh()->reserved_count);
        }
    }

    public function test_rejects_invalid_inputs_and_other_event_ticket_type(): void
    {
        $event = Event::factory()->published()->create([
            'start_time' => now('UTC')->addDays(2),
            'end_time' => now('UTC')->addDays(2)->addHours(3),
        ]);
        $otherEvent = Event::factory()->published()->create([
            'start_time' => now('UTC')->addDays(2),
            'end_time' => now('UTC')->addDays(2)->addHours(3),
        ]);
        $tt = TicketType::factory()->for($event)->create(['quota' => 10]);
        $otherTt = TicketType::factory()->for($otherEvent)->create(['quota' => 10]);
        $svc = app(CreateOrder::class);

        $invalidCases = [
            // Total 0
            [[['ticket_type_id' => $tt->id, 'quantity' => 0]], '081234567890'],
            // Total > 5
            [[['ticket_type_id' => $tt->id, 'quantity' => 6]], '081234567890'],
            // Duplicate ticket_type_id
            [[['ticket_type_id' => $tt->id, 'quantity' => 1], ['ticket_type_id' => $tt->id, 'quantity' => 1]], '081234567890'],
            // Negative quantity
            [[['ticket_type_id' => $tt->id, 'quantity' => -1]], '081234567890'],
            // Ticket type from another event
            [[['ticket_type_id' => $otherTt->id, 'quantity' => 1]], '081234567890'],
            // Invalid WhatsApp
            [[['ticket_type_id' => $tt->id, 'quantity' => 1]], '1234'],
        ];

        foreach ($invalidCases as [$items, $wa]) {
            try {
                $svc->handle($event->id, (string) Str::uuid(), $items, 'Test', 'test@example.com', $wa);
                $this->fail('Expected ValidationException for invalid checkout input.');
            } catch (ValidationException) {
                $this->assertTrue(true);
            }
        }

        // Draft event rejected
        $draft = Event::factory()->draft()->create([
            'start_time' => now('UTC')->addDays(2),
            'end_time' => now('UTC')->addDays(2)->addHours(3),
        ]);
        $draftTt = TicketType::factory()->for($draft)->create(['quota' => 10]);
        $this->post("/events/{$draft->slug}/orders", [
            'idempotency_key' => (string) Str::uuid(),
            'buyer_name' => 'A',
            'buyer_email' => 'a@example.com',
            'buyer_whatsapp' => '081234567890',
            'items' => [['ticket_type_id' => $draftTt->id, 'quantity' => 1]],
        ])->assertNotFound();

        $this->assertSame(0, Order::count());
    }

    public function test_orders_expire_restores_stock_once(): void
    {
        $event = Event::factory()->published()->create([
            'start_time' => now('UTC')->addDays(2),
            'end_time' => now('UTC')->addDays(2)->addHours(3),
        ]);
        $tt = TicketType::factory()->for($event)->create(['quota' => 10]);

        $res = app(CreateOrder::class)->handle(
            $event->id,
            (string) Str::uuid(),
            [['ticket_type_id' => $tt->id, 'quantity' => 3]],
            'Deni',
            'deni@example.com',
            '081234567890',
        );

        $order = $res['order'];
        $this->assertSame(3, $tt->refresh()->reserved_count);

        // Not yet expired
        $this->artisan('orders:expire')->assertSuccessful();
        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);
        $this->assertSame(3, $tt->refresh()->reserved_count);

        // Exactly at expires_at -> expired
        $this->travelTo($order->expires_at);
        $this->artisan('orders:expire')->assertSuccessful();
        $this->assertSame(OrderStatus::Expired, $order->refresh()->status);
        $this->assertSame(0, $tt->refresh()->reserved_count);

        // Running expire again must not decrement stock twice
        $this->artisan('orders:expire')->assertSuccessful();
        $this->assertSame(0, $tt->refresh()->reserved_count);

        $this->artisan('stock:audit')->assertSuccessful();
    }

    public function test_stock_audit_detects_invariant_violations(): void
    {
        $event = Event::factory()->published()->create();
        $tt = TicketType::factory()->for($event)->create(['quota' => 5]);
        DB::table('ticket_types')->where('id', $tt->id)->update(['reserved_count' => 2]);

        $this->artisan('stock:audit')->assertFailed();

        DB::table('ticket_types')->where('id', $tt->id)->update(['reserved_count' => 0]);
        $pendingOrder = Order::factory()->pending()->for($event)->create();
        Ticket::factory()->for($pendingOrder)->for($tt)->for($event)->create();

        $this->artisan('stock:audit')->assertFailed();
    }
}
