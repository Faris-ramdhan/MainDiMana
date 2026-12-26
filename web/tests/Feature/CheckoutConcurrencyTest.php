<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Order;
use App\Models\TicketType;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class CheckoutConcurrencyTest extends TestCase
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

    public function test_ten_concurrent_processes_racing_for_last_ticket_20_rounds(): void
    {
        $worker = base_path('tests/Fixtures/create_order_worker.php');
        $rounds = 20;

        for ($round = 1; $round <= $rounds; $round++) {
            $event = Event::factory()->published()->create([
                'start_time' => now('UTC')->addDays(2),
                'end_time' => now('UTC')->addDays(2)->addHours(3),
            ]);
            $tt = TicketType::factory()->for($event)->create(['quota' => 1, 'price' => 50000]);

            $startAt = microtime(true) + 0.5;
            $procs = [];
            $pipes = [];

            for ($i = 0; $i < 10; $i++) {
                $payload = json_encode([
                    'event_id' => $event->id,
                    'idempotency_key' => (string) Str::uuid(),
                    'items' => [['ticket_type_id' => $tt->id, 'quantity' => 1]],
                    'buyer_name' => "Buyer {$i}",
                    'buyer_email' => "buyer{$i}@example.com",
                    'buyer_whatsapp' => '081234567890',
                    'start_at' => $startAt,
                ], JSON_THROW_ON_ERROR);

                $cmd = [PHP_BINARY, $worker, $payload];
                $desc = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
                $procs[$i] = proc_open($cmd, $desc, $pipes[$i]);
            }

            $successes = 0;
            for ($i = 0; $i < 10; $i++) {
                $out = stream_get_contents($pipes[$i][1]);
                fclose($pipes[$i][1]);
                fclose($pipes[$i][2]);
                proc_close($procs[$i]);

                $decoded = json_decode((string) $out, true);
                if (($decoded['ok'] ?? false) === true) {
                    $successes++;
                }
            }

            $this->assertSame(1, $successes, "Round {$round}: expected exactly 1 winner.");
            $this->assertSame(1, $tt->refresh()->reserved_count, "Round {$round}: reserved_count must be 1.");
            $this->assertSame(1, Order::where('event_id', $event->id)->count(), "Round {$round}: exactly 1 order.");
        }

        $this->artisan('stock:audit')->assertSuccessful();
    }

    public function test_reversed_ticket_type_order_does_not_deadlock(): void
    {
        $worker = base_path('tests/Fixtures/create_order_worker.php');
        $event = Event::factory()->published()->create([
            'start_time' => now('UTC')->addDays(2),
            'end_time' => now('UTC')->addDays(2)->addHours(3),
        ]);
        $ttA = TicketType::factory()->for($event)->create(['quota' => 50, 'price' => 50000]);
        $ttB = TicketType::factory()->for($event)->create(['quota' => 50, 'price' => 75000]);

        $startAt = microtime(true) + 0.4;
        $payloads = [
            [
                'event_id' => $event->id,
                'idempotency_key' => (string) Str::uuid(),
                'items' => [
                    ['ticket_type_id' => $ttA->id, 'quantity' => 1],
                    ['ticket_type_id' => $ttB->id, 'quantity' => 1],
                ],
                'buyer_name' => 'Order AB',
                'buyer_email' => 'ab@example.com',
                'buyer_whatsapp' => '081234567890',
                'start_at' => $startAt,
            ],
            [
                'event_id' => $event->id,
                'idempotency_key' => (string) Str::uuid(),
                'items' => [
                    ['ticket_type_id' => $ttB->id, 'quantity' => 1],
                    ['ticket_type_id' => $ttA->id, 'quantity' => 1],
                ],
                'buyer_name' => 'Order BA',
                'buyer_email' => 'ba@example.com',
                'buyer_whatsapp' => '081234567890',
                'start_at' => $startAt,
            ],
        ];

        $procs = [];
        $pipes = [];
        foreach ($payloads as $i => $p) {
            $procs[$i] = proc_open([PHP_BINARY, $worker, json_encode($p, JSON_THROW_ON_ERROR)], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$i]);
        }

        $successes = 0;
        foreach ($procs as $i => $proc) {
            $out = stream_get_contents($pipes[$i][1]);
            fclose($pipes[$i][1]);
            fclose($pipes[$i][2]);
            proc_close($proc);

            $decoded = json_decode((string) $out, true);
            if (($decoded['ok'] ?? false) === true) {
                $successes++;
            }
        }

        $this->assertSame(2, $successes);
        $this->assertSame(2, $ttA->refresh()->reserved_count);
        $this->assertSame(2, $ttB->refresh()->reserved_count);
        $this->artisan('stock:audit')->assertSuccessful();
    }
}
