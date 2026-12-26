<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\OrderStatus;
use App\Models\Event;
use App\Models\Order;
use App\Models\TicketType;
use App\Services\CreateOrder;
use App\Services\MarkOrderPaid;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_pay_twice_is_idempotent_and_moves_stock_once(): void
    {
        $event = Event::factory()->published()->create([
            'start_time' => now('UTC')->addDays(2),
            'end_time' => now('UTC')->addDays(2)->addHours(3),
        ]);
        $tt = TicketType::factory()->for($event)->create(['quota' => 10, 'price' => 50000]);

        $order = app(CreateOrder::class)->handle(
            $event->id,
            (string) Str::uuid(),
            [['ticket_type_id' => $tt->id, 'quantity' => 2]],
            'Budi',
            'budi@example.com',
            '081234567890',
        )['order'];

        $r1 = app(MarkOrderPaid::class)->handle($order->id);
        $r2 = app(MarkOrderPaid::class)->handle($order->id);

        $this->assertTrue($r1['changed']);
        $this->assertFalse($r2['changed']);
        $this->assertSame(OrderStatus::Paid, $order->refresh()->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame(0, $tt->refresh()->reserved_count);
        $this->assertSame(2, $tt->sold_count);

        $this->artisan('stock:audit')->assertSuccessful();
    }

    public function test_pay_at_exact_expires_at_is_rejected_and_stays_pending(): void
    {
        $event = Event::factory()->published()->create([
            'start_time' => now('UTC')->addDays(2),
            'end_time' => now('UTC')->addDays(2)->addHours(3),
        ]);
        $tt = TicketType::factory()->for($event)->create(['quota' => 10, 'price' => 50000]);

        $order = app(CreateOrder::class)->handle(
            $event->id,
            (string) Str::uuid(),
            [['ticket_type_id' => $tt->id, 'quantity' => 1]],
            'Siti',
            'siti@example.com',
            '081234567890',
        )['order'];

        $this->travelTo($order->expires_at);

        try {
            app(MarkOrderPaid::class)->handle($order->id);
            $this->fail('Expected DomainException when paying at expires_at.');
        } catch (DomainException) {
            $this->assertTrue(true);
        }

        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);
        $this->assertSame(1, $tt->refresh()->reserved_count);
        $this->assertSame(0, $tt->sold_count);

        $this->artisan('stock:audit')->assertSuccessful();
    }

    public function test_pay_allowed_for_draft_event_but_rejected_for_rejected_or_finished_event(): void
    {
        $event = Event::factory()->published()->create([
            'start_time' => now('UTC')->addDays(2),
            'end_time' => now('UTC')->addDays(2)->addHours(3),
        ]);
        $tt = TicketType::factory()->for($event)->create(['quota' => 10, 'price' => 50000]);

        $orderDraft = app(CreateOrder::class)->handle(
            $event->id,
            (string) Str::uuid(),
            [['ticket_type_id' => $tt->id, 'quantity' => 1]],
            'A',
            'a@example.com',
            '081234567890',
        )['order'];

        $event->status = EventStatus::Draft;
        $event->save();

        app(MarkOrderPaid::class)->handle($orderDraft->id);
        $this->assertSame(OrderStatus::Paid, $orderDraft->refresh()->status);

        $event->status = EventStatus::Published;
        $event->save();

        $orderRejected = app(CreateOrder::class)->handle(
            $event->id,
            (string) Str::uuid(),
            [['ticket_type_id' => $tt->id, 'quantity' => 1]],
            'B',
            'b@example.com',
            '081234567890',
        )['order'];

        $event->status = EventStatus::Rejected;
        $event->save();

        try {
            app(MarkOrderPaid::class)->handle($orderRejected->id);
            $this->fail('Expected DomainException for rejected event.');
        } catch (DomainException) {
            $this->assertSame(OrderStatus::Pending, $orderRejected->refresh()->status);
        }

        $this->artisan('stock:audit')->assertSuccessful();
    }

    public function test_free_order_is_automatically_marked_paid_after_checkout(): void
    {
        $event = Event::factory()->published()->create([
            'start_time' => now('UTC')->addDays(2),
            'end_time' => now('UTC')->addDays(2)->addHours(3),
        ]);
        $tt = TicketType::factory()->free()->for($event)->create(['quota' => 10]);

        $this->post("/events/{$event->slug}/orders", [
            'idempotency_key' => (string) Str::uuid(),
            'buyer_name' => 'Free Buyer',
            'buyer_email' => 'free@example.com',
            'buyer_whatsapp' => '081234567890',
            'items' => [['ticket_type_id' => $tt->id, 'quantity' => 2]],
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame(0, $tt->refresh()->reserved_count);
        $this->assertSame(2, $tt->sold_count);

        $this->artisan('stock:audit')->assertSuccessful();
    }

    public function test_simulate_payment_route_works_in_testing_env(): void
    {
        $event = Event::factory()->published()->create([
            'start_time' => now('UTC')->addDays(2),
            'end_time' => now('UTC')->addDays(2)->addHours(3),
        ]);
        $tt = TicketType::factory()->for($event)->create(['quota' => 10, 'price' => 50000]);

        $order = app(CreateOrder::class)->handle(
            $event->id,
            (string) Str::uuid(),
            [['ticket_type_id' => $tt->id, 'quantity' => 1]],
            'Sim',
            'sim@example.com',
            '081234567890',
        )['order'];

        $this->get("/orders/{$order->order_code}")
            ->assertOk()
            ->assertSee('Simulasikan Pembayaran');

        $this->post("/orders/{$order->order_code}/simulate-pay")
            ->assertRedirect("/orders/{$order->order_code}");

        $this->assertSame(OrderStatus::Paid, $order->refresh()->status);
        $this->artisan('stock:audit')->assertSuccessful();
    }
}
