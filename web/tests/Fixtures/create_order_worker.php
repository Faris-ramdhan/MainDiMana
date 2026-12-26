<?php

declare(strict_types=1);

// Usage: php create_order_worker.php <json_payload>
// Uses the MySQL testing database directly (real commits).
putenv('APP_ENV=testing');
putenv('DB_CONNECTION=mysql');
putenv('DB_HOST=127.0.0.1');
putenv('DB_PORT=3306');
putenv('DB_DATABASE=maindimana_test');
putenv('DB_USERNAME=root');
putenv('DB_PASSWORD=');

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$payload = json_decode($argv[1] ?? '{}', true, 512, JSON_THROW_ON_ERROR);

// Optional barrier timestamp (microtime float) so all processes start simultaneously.
if (isset($payload['start_at'])) {
    while (microtime(true) < (float) $payload['start_at']) {
        usleep(1000);
    }
}

try {
    $result = $app->make(App\Services\CreateOrder::class)->handle(
        eventId: (int) $payload['event_id'],
        idempotencyKey: (string) $payload['idempotency_key'],
        items: $payload['items'],
        buyerName: (string) $payload['buyer_name'],
        buyerEmail: (string) $payload['buyer_email'],
        buyerWhatsapp: (string) $payload['buyer_whatsapp'],
    );
    echo json_encode(['ok' => true, 'order_id' => $result['order']->id, 'created' => $result['created']]);
    exit(0);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    exit(1);
}
