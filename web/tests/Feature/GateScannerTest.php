<?php

namespace Tests\Feature;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GateScannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_gate_scanner_page_loads_with_noindex_and_no_secrets(): void
    {
        $secretKey = 'internal-api-key-never-exposed';
        $hash = hash('sha256', 'secret-gate-token');
        config(['services.ticket_engine.internal_api_key' => $secretKey]);
        config(['services.ticket_engine.url' => 'http://127.0.0.1:8080']);

        $event = Event::factory()->published()->create([
            'title' => 'Konser Gate Test',
            'gate_token_hash' => $hash,
        ]);

        $this->get("/gate/{$event->id}")
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('name="robots" content="noindex, nofollow"', false)
            ->assertSee('Konser Gate Test')
            ->assertSee(json_encode('http://127.0.0.1:8080/api/gate/verify'), false)
            ->assertDontSee($secretKey)
            ->assertDontSee($hash);
    }

    public function test_gate_scanner_returns_404_for_missing_event(): void
    {
        $this->get('/gate/999999')->assertNotFound();
    }
}
