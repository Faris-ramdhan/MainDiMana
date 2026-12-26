<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Event;
use App\Models\Order;
use App\Models\TicketType;
use App\Services\CreateOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PublicAndCheckoutValidationCTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_filters_ignore_arrays_and_non_one_weekend(): void
    {
        $event = Event::factory()->published()->create([
            'title' => 'Weekday Visible Event',
            'start_time' => now('UTC')->addDays(20),
            'end_time' => now('UTC')->addDays(20)->addHours(2),
        ]);

        // Array query params and weekend=true must be ignored without error.
        $this->get('/?weekend[]=1&price[]=free&genre[]=Indie')
            ->assertOk()
            ->assertSee($event->title);

        $this->get('/?weekend=true')
            ->assertOk()
            ->assertSee($event->title);
    }

    public function test_indonesian_error_pages_exist_and_render(): void
    {
        foreach (['403', '404', '419', '429', '500', '503'] as $code) {
            $html = view("errors.{$code}")->render();
            $this->assertStringContainsString($code, $html);
            $this->assertStringContainsString('Kembali ke Beranda', $html);
        }
    }

    public function test_checkout_accepts_plus62_ignores_client_totals_and_reports_remaining_stock(): void
    {
        $event = Event::factory()->published()->create([
            'start_time' => now('UTC')->addDays(2),
            'end_time' => now('UTC')->addDays(2)->addHours(2),
        ]);
        $tt = TicketType::factory()->for($event)->create(['name' => 'Festival', 'price' => 75000, 'quota' => 2]);

        $this->post("/events/{$event->slug}/orders", [
            'idempotency_key' => (string) Str::uuid(),
            'buyer_name' => '  Andi  ',
            'buyer_email' => '  ANDI@EXAMPLE.COM  ',
            'buyer_whatsapp' => '+62812-3456-7890',
            'total_amount' => 0,
            'status' => 'paid',
            'expires_at' => now()->addYear()->toIso8601String(),
            'items' => [['ticket_type_id' => $tt->id, 'quantity' => 2]],
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame('Andi', $order->buyer_name);
        $this->assertSame('andi@example.com', $order->buyer_email);
        $this->assertSame('6281234567890', $order->buyer_whatsapp);
        $this->assertSame(150000, $order->total_amount);
        $this->assertSame(OrderStatus::Pending, $order->status);

        // Requesting more than remaining stock reports remaining count.
        try {
            app(CreateOrder::class)->handle(
                $event->id,
                (string) Str::uuid(),
                [['ticket_type_id' => $tt->id, 'quantity' => 1]],
                'Budi',
                'budi@example.com',
                '081234567890',
            );
            $this->fail('Expected ValidationException for insufficient stock.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('sisa 0', implode(' ', $e->errors()['items'] ?? []));
        }
    }
}
