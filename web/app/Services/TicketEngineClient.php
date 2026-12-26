<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class TicketEngineClient
{
    /**
     * @return array<int, array{ticket_code: string, signature: string, ticket_type_name: string, qr_svg: string}>
     */
    public function generateTickets(int $orderId, int $timeoutSeconds = 5): array
    {
        $baseUrl = rtrim((string) config('services.ticket_engine.url'), '/');
        $apiKey = (string) config('services.ticket_engine.internal_api_key');

        $response = Http::timeout($timeoutSeconds)
            ->withHeaders(['X-Internal-Key' => $apiKey])
            ->acceptJson()
            ->post("{$baseUrl}/internal/tickets/generate", [
                'order_id' => $orderId,
            ]);

        $response->throw();

        $data = $response->json();
        if (! is_array($data)) {
            throw new \RuntimeException('Respons ticket-engine tidak valid.');
        }

        return $data;
    }
}
