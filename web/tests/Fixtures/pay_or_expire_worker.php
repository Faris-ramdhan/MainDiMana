<?php

declare(strict_types=1);

// Usage: php pay_or_expire_worker.php <json_payload>
// action: 'pay' | 'expire'
putenv('APP_ENV=testing');
putenv('DB_CONNECTION=mysql');
putenv('DB_HOST=127.0.0.1');
putenv('DB_PORT=3306');
putenv('DB_DATABASE=maindimana_test');
putenv('DB_USERNAME=root');
putenv('DB_PASSWORD=');
putenv('QUEUE_CONNECTION=database');

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$app['config']->set('queue.default', 'database');

$payload = json_decode($argv[1] ?? '{}', true, 512, JSON_THROW_ON_ERROR);

if (isset($payload['start_at'])) {
    while (microtime(true) < (float) $payload['start_at']) {
        usleep(1000);
    }
}

try {
    if ($payload['action'] === 'pay') {
        $result = $app->make(App\Services\MarkOrderPaid::class)->handle((int) $payload['order_id']);
        echo json_encode(['ok' => true, 'changed' => $result['changed'], 'status' => $result['order']->status->value]);
        exit(0);
    }

    if ($payload['action'] === 'expire') {
        $kernel->call('orders:expire');
        echo json_encode(['ok' => true]);
        exit(0);
    }

    throw new InvalidArgumentException('Unknown action');
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    exit(1);
}
