<?php

namespace Tests\Feature;

use App\Jobs\IssueTickets;
use App\Mail\OrderTicketsReady;
use App\Models\Order;
use App\Services\TicketEngineClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TicketIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_issue_tickets_success_sends_single_email_even_when_run_twice(): void
    {
        Mail::fake();
        config(['services.ticket_engine.url' => 'http://127.0.0.1:8080']);
        config(['services.ticket_engine.internal_api_key' => 'super-secret-key-should-never-leak']);

        $order = Order::factory()->paid()->create(['ticket_sent_at' => null]);

        Http::fake([
            'http://127.0.0.1:8080/internal/tickets/generate' => Http::response([
                [
                    'ticket_code' => '11111111-1111-1111-1111-111111111111',
                    'signature' => str_repeat('a', 64),
                    'ticket_type_name' => 'VIP',
                    'qr_svg' => '<svg><rect/></svg>',
                ],
            ], 200),
        ]);

        $job = new IssueTickets($order->id);
        $job->handle(app(TicketEngineClient::class));
        $job->handle(app(TicketEngineClient::class));

        $this->assertNotNull($order->refresh()->ticket_sent_at);
        Mail::assertSent(OrderTicketsReady::class, 1);
        Mail::assertSent(OrderTicketsReady::class, fn (OrderTicketsReady $mail) => $mail->hasTo($order->buyer_email));
    }

    public function test_issue_tickets_throws_on_timeout_without_sending_email(): void
    {
        Mail::fake();
        config(['services.ticket_engine.url' => 'http://127.0.0.1:8080']);
        config(['services.ticket_engine.internal_api_key' => 'super-secret-key-should-never-leak']);

        $order = Order::factory()->paid()->create(['ticket_sent_at' => null]);

        Http::fake([
            'http://127.0.0.1:8080/internal/tickets/generate' => fn () => throw new ConnectionException('timed out'),
        ]);

        try {
            (new IssueTickets($order->id))->handle(app(TicketEngineClient::class));
            $this->fail('Expected ConnectionException on timeout.');
        } catch (ConnectionException) {
            $this->assertNull($order->refresh()->ticket_sent_at);
            Mail::assertNothingSent();
        }
    }

    public function test_issue_tickets_throws_on_http_500_without_sending_email(): void
    {
        Mail::fake();
        config(['services.ticket_engine.url' => 'http://127.0.0.1:8080']);
        config(['services.ticket_engine.internal_api_key' => 'super-secret-key-should-never-leak']);

        $order = Order::factory()->paid()->create(['ticket_sent_at' => null]);

        Http::fake([
            'http://127.0.0.1:8080/internal/tickets/generate' => Http::response(['error' => 'boom'], 500),
        ]);

        try {
            (new IssueTickets($order->id))->handle(app(TicketEngineClient::class));
            $this->fail('Expected RequestException on HTTP 500.');
        } catch (RequestException) {
            $this->assertNull($order->refresh()->ticket_sent_at);
            Mail::assertNothingSent();
        }
    }

    public function test_order_page_renders_qr_without_leaking_key(): void
    {
        $secret = 'super-secret-internal-key-never-in-html';
        config(['services.ticket_engine.url' => 'http://127.0.0.1:8080']);
        config(['services.ticket_engine.internal_api_key' => $secret]);

        $order = Order::factory()->paid()->create();

        Http::fake([
            'http://127.0.0.1:8080/internal/tickets/generate' => Http::response([
                [
                    'ticket_code' => '22222222-2222-2222-2222-222222222222',
                    'signature' => str_repeat('b', 64),
                    'ticket_type_name' => 'Regular',
                    'qr_svg' => '<svg data-test="qr"></svg>',
                ],
            ], 200),
        ]);

        $this->get("/orders/{$order->order_code}")
            ->assertOk()
            ->assertSee('22222222-2222-2222-2222-222222222222')
            ->assertSee('data-test="qr"', false)
            ->assertDontSee($secret);
    }

    public function test_order_page_shows_fallback_when_engine_is_down(): void
    {
        $secret = 'super-secret-internal-key-never-in-html';
        config(['services.ticket_engine.url' => 'http://127.0.0.1:8080']);
        config(['services.ticket_engine.internal_api_key' => $secret]);

        $order = Order::factory()->paid()->create();

        Http::fake([
            'http://127.0.0.1:8080/internal/tickets/generate' => Http::response(['error' => 'down'], 500),
        ]);

        $this->get("/orders/{$order->order_code}")
            ->assertOk()
            ->assertSee('Tiket sedang dibuat')
            ->assertDontSee($secret);
    }

    public function test_tickets_retry_dispatches_only_overdue_unsent_paid_orders(): void
    {
        Queue::fake();

        $overdue = Order::factory()->paid()->create([
            'paid_at' => now('UTC')->subMinutes(3),
            'ticket_sent_at' => null,
        ]);
        Order::factory()->paid()->create([
            'paid_at' => now('UTC')->subMinute(),
            'ticket_sent_at' => null,
        ]);
        Order::factory()->paid()->create([
            'paid_at' => now('UTC')->subMinutes(5),
            'ticket_sent_at' => now('UTC')->subMinutes(4),
        ]);
        Order::factory()->pending()->create();

        $this->artisan('tickets:retry')->assertSuccessful();

        Queue::assertPushed(IssueTickets::class, 1);
        Queue::assertPushed(IssueTickets::class, fn (IssueTickets $job) => $job->orderId === $overdue->id);
    }
}
