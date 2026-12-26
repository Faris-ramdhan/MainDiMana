<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Event;
use App\Models\TicketType;
use App\Services\CreateOrder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentConcurrencyTest extends TestCase
{
    use DatabaseTruncation;

    protected function tearDown(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (['tickets', 'order_items', 'orders', 'ticket_types', 'events', 'users'] as $table) {
            DB::table($table)->truncate();
        }
        Schema::enableForeignKeyConstraints();

        parent::tearDown();
    }

    public function test_two_concurrent_payments_move_stock_only_once_20_rounds(): void
    {
        $worker = base_path('tests/Fixtures/pay_or_expire_worker.php');

        for ($round = 1; $round <= 20; $round++) {
            $event = Event::factory()->published()->create([
                'start_time' => now('UTC')->addDays(2),
                'end_time' => now('UTC')->addDays(2)->addHours(3),
            ]);
            $tt = TicketType::factory()->for($event)->create(['quota' => 5, 'price' => 50000]);

            $order = app(CreateOrder::class)->handle(
                $event->id,
                (string) Str::uuid(),
                [['ticket_type_id' => $tt->id, 'quantity' => 2]],
                'Concurrent Buyer',
                'cb@example.com',
                '081234567890',
            )['order'];

            $startAt = microtime(true) + 0.35;
            $procs = [];
            $pipes = [];

            for ($i = 0; $i < 2; $i++) {
                $payload = json_encode(['action' => 'pay', 'order_id' => $order->id, 'start_at' => $startAt], JSON_THROW_ON_ERROR);
                $procs[$i] = proc_open([PHP_BINARY, $worker, $payload], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$i]);
            }

            $changedCount = 0;
            for ($i = 0; $i < 2; $i++) {
                $out = stream_get_contents($pipes[$i][1]);
                fclose($pipes[$i][1]);
                fclose($pipes[$i][2]);
                proc_close($procs[$i]);

                $decoded = json_decode((string) $out, true);
                $this->assertTrue($decoded['ok'] ?? false, "Round {$round}: payment call failed: {$out}");
                if (($decoded['changed'] ?? false) === true) {
                    $changedCount++;
                }
            }

            $this->assertSame(1, $changedCount, "Round {$round}: exactly 1 call should transition order.");
            $this->assertSame(OrderStatus::Paid, $order->refresh()->status);
            $this->assertSame(0, $tt->refresh()->reserved_count);
            $this->assertSame(2, $tt->sold_count);
        }

        $this->artisan('stock:audit')->assertSuccessful();
    }

    public function test_concurrent_payment_and_expire_leaves_valid_final_state_20_rounds(): void
    {
        $worker = base_path('tests/Fixtures/pay_or_expire_worker.php');

        for ($round = 1; $round <= 20; $round++) {
            $event = Event::factory()->published()->create([
                'start_time' => now('UTC')->addDays(2),
                'end_time' => now('UTC')->addDays(2)->addHours(3),
            ]);
            $tt = TicketType::factory()->for($event)->create(['quota' => 5, 'price' => 50000]);

            $order = app(CreateOrder::class)->handle(
                $event->id,
                (string) Str::uuid(),
                [['ticket_type_id' => $tt->id, 'quantity' => 1]],
                'Race Buyer',
                'race@example.com',
                '081234567890',
            )['order'];

            // Expire the order so expire command actually competes with payment.
            DB::table('orders')->where('id', $order->id)->update(['expires_at' => now('UTC')->subSecond()]);

            $startAt = microtime(true) + 0.35;
            $payloads = [
                ['action' => 'pay', 'order_id' => $order->id, 'start_at' => $startAt],
                ['action' => 'expire', 'start_at' => $startAt],
            ];

            $procs = [];
            $pipes = [];
            foreach ($payloads as $i => $p) {
                $procs[$i] = proc_open([PHP_BINARY, $worker, json_encode($p, JSON_THROW_ON_ERROR)], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$i]);
            }

            foreach ($procs as $i => $proc) {
                stream_get_contents($pipes[$i][1]);
                fclose($pipes[$i][1]);
                fclose($pipes[$i][2]);
                proc_close($proc);
            }

            $order->refresh();
            $this->assertSame(OrderStatus::Expired, $order->status, "Round {$round}: overdue order must be expired.");
            $this->assertSame(0, $tt->refresh()->reserved_count);
            $this->assertSame(0, $tt->sold_count);
        }

        $this->artisan('stock:audit')->assertSuccessful();
    }
}
