<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : scripts/mongo_ping.php
| Type: script outside the website (run in a terminal, not in the browser).
| The web app lives in app/ and routes/. Camera and RFID hardware live in hardware/.
|
|
| How to follow this file
| Class: anonymous class in scripts/mongo_ping.php.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

declare(strict_types=1);

use App\Support\MongoConnection;

// Keep startup checks from blocking for the full Atlas timeout (often 30s+).
foreach ([
    'MONGODB_CONNECT_TIMEOUT_MS' => '15000',
    'MONGODB_SERVER_SELECTION_TIMEOUT_MS' => '15000',
    'MONGODB_SOCKET_TIMEOUT_MS' => '15000',
] as $key => $ms) {
    putenv($key . '=' . $ms);
    $_ENV[$key] = $ms;
}

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    MongoConnection::ping();
    fwrite(STDOUT, "OK\n");
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, get_class($e) . "\n" . $e->getMessage() . "\n");
    exit(1);
}
